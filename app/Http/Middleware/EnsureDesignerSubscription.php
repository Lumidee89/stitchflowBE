<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDesignerSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasDesignerAccess()) return $next($request);

        return response()->json([
            'message' => 'Your StitchFlow subscription is inactive.',
            'code' => 'subscription_required',
        ], 402);
    }
}
