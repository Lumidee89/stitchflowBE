<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\SubscriptionPayment;

class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subscriptions) {}

    public function plans(): JsonResponse { return response()->json(['data' => $this->subscriptions->plans()]); }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user()->load('subscription');
        return response()->json(['data' => [
            'required' => $user->isDesigner(),
            'has_access' => $user->hasDesignerAccess(),
            'on_trial' => $user->isDesigner() && $user->trial_ends_at?->isFuture() && ! $user->subscription?->ends_at?->isFuture(),
            'trial_ends_at' => $user->trial_ends_at,
            'subscription' => $user->subscription,
        ]]);
    }

    public function initialize(Request $request): JsonResponse
    {
        abort_unless($request->user()->isDesigner(), 403, 'Subscriptions are only required for designer accounts.');
        $validated = $request->validate([
            'plan' => ['required', 'in:monthly,annual'],
            'billing_email' => ['required', 'email:rfc', 'max:255'],
        ]);
        try {
            $data = $this->subscriptions->initialize($request->user(), $validated['plan'], route('subscription.callback'), $validated['billing_email']);
        } catch (\RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
        return response()->json(['data' => $data]);
    }

    public function verify(Request $request, string $reference): JsonResponse
    {
        abort_unless(SubscriptionPayment::where('reference', $reference)->where('user_id', $request->user()->id)->exists(), 404);
        $payment = $this->subscriptions->verify($reference);
        return response()->json(['data' => ['payment' => $payment, 'user' => $request->user()->fresh()]]);
    }
}
