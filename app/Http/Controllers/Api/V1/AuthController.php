<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\LoginSuccessful;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\RateLimiter;
use App\Notifications\SecurityCodeNotification;
use App\Models\SecurityCode;

class AuthController extends Controller
{
    /**
     * Register a new user (designer or customer) and return an API token.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'password' => Hash::make($request->validated('password')),
            'role' => $request->validated('role'),
            'business_name' => $request->validated('business_name'),
            'trial_ends_at' => $request->validated('role') === 'designer'
                ? now()->addDays(config('subscriptions.trial_days'))
                : null,
        ]);

        $code=(string) random_int(100000,999999);
        SecurityCode::create(['email'=>strtolower($user->email),'purpose'=>'verify_email','code_hash'=>Hash::make($code),'expires_at'=>now()->addMinutes(15)]);
        $user->notify(new SecurityCodeNotification($code,'verify_email'));
        $token = $user->createToken('stitchflow',['*'],now()->addDays(30))->plainTextToken;
        $user->notify(new LoginSuccessful());

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ], 201);
    }

    /**
     * Log a user in and return an API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $key='login:'.strtolower($request->validated('email')).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) throw ValidationException::withMessages(['email'=>['Too many sign-in attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']]);
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }
        RateLimiter::clear($key);

        $token = $user->createToken('stitchflow',['*'],now()->addDays(30))->plainTextToken;
        $user->notify(new LoginSuccessful());

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ]);
    }

    /**
     * Revoke the current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * Return the authenticated user.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
