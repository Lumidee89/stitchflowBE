<?php
namespace App\Http\Middleware; use Closure; use Illuminate\Http\Request; use Symfony\Component\HttpFoundation\Response;
class EnsureEmailVerified { public function handle(Request $r,Closure $next):Response{if(!$r->user()?->email_verified_at)return response()->json(['message'=>'Verify your email address to continue.','code'=>'email_unverified'],403);return $next($r);} }
