<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Customer;
use App\Models\CustomerInvitation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use App\Services\DesignerRewardService;

class CustomerInvitationController extends Controller
{
    public function show(string $token): JsonResponse
    {
        $invitation = CustomerInvitation::fromToken($token)?->load(['designer:id,name,business_name,avatar_url', 'customer:id,name,email,customer_user_id']);
        abort_unless($invitation?->isUsable(), 410, 'This invitation has expired or is no longer available.');
        return response()->json(['data' => $this->payload($invitation)]);
    }

    public function store(Request $request, Customer $customer): JsonResponse
    {
        $this->authorize('update', $customer);
        abort_if($customer->customer_user_id, 422, 'This client already has a linked StitchFlow account.');
        $data = $request->validate(['email' => ['nullable', 'email:rfc', 'max:255']]);
        $email = strtolower($data['email'] ?? $customer->email ?? '');
        if (! $email) throw ValidationException::withMessages(['email' => ['Add the client’s email before sending an invitation.']]);

        $customer->update(['email' => $email]);
        $customer->invitations()->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $token = Str::random(64);
        $invitation = $customer->invitations()->create([
            'designer_id' => $request->user()->id, 'email' => $email,
            'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(7),
        ])->load(['designer:id,name,business_name,avatar_url', 'customer:id,name,email,customer_user_id']);
        $base = $request->getSchemeAndHttpHost();

        return response()->json(['data' => [...$this->payload($invitation),
            'token' => $token, 'invite_url' => $base.'/invite/'.$token,
            'deep_link' => 'stitchflow://invite/'.$token,
        ]], 201);
    }

    public function revoke(Request $request, Customer $customer): JsonResponse
    {
        $this->authorize('update', $customer);
        $customer->invitations()->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
        return response()->json(['message' => 'Invitation revoked.']);
    }

    public function accept(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $invitation = CustomerInvitation::fromToken($token);
        abort_unless($invitation?->isUsable(), 410, 'This invitation has expired or is no longer available.');
        if (strtolower($data['email']) !== strtolower($invitation->email)) {
            throw ValidationException::withMessages(['email' => ['Use the email address this invitation was sent to.']]);
        }

        [$user, $plainToken, $customer, $designer] = DB::transaction(function () use ($invitation, $data) {
            $invitation = CustomerInvitation::lockForUpdate()->findOrFail($invitation->id);
            abort_unless($invitation->isUsable(), 410, 'This invitation has already been used.');
            $user = User::where('email', strtolower($data['email']))->first();
            if ($user) {
                if ($user->role !== UserRole::Customer || ! Hash::check($data['password'], $user->password)) {
                    throw ValidationException::withMessages(['password' => ['The existing account password is incorrect.']]);
                }
            } else {
                $user = User::create(['name'=>$data['name'],'email'=>strtolower($data['email']),'password'=>$data['password'],'role'=>UserRole::Customer]);
            }
            $customer = $invitation->customer()->lockForUpdate()->first();
            abort_if($customer->customer_user_id && $customer->customer_user_id !== $user->id, 409, 'This client is already linked to another account.');
            $customer->update(['customer_user_id'=>$user->id, 'name'=>$customer->name ?: $data['name']]);
            $invitation->update(['accepted_at'=>now()]);
            if (!$user->email_verified_at) $user->forceFill(['email_verified_at'=>now()])->save();
            return [$user, $user->createToken('stitchflow',['*'],now()->addDays(30))->plainTextToken, $customer, $invitation->designer];
        });
        app(DesignerRewardService::class)->awardOnboarding($designer, $user, $customer);

        return response()->json(['user'=>new UserResource($user->fresh()),'token'=>$plainToken]);
    }

    private function payload(CustomerInvitation $invitation): array
    {
        return ['email'=>$invitation->email,'expires_at'=>$invitation->expires_at,'designer'=>$invitation->designer,'customer_name'=>$invitation->customer->name];
    }
}
