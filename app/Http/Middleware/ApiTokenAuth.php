<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        if (! $plain) return response()->json(['message' => 'Unauthenticated.'], 401);
        $token = ApiToken::with('admin')->where('token_hash', hash('sha256', $plain))->whereNull('revoked_at')->first();
        if (! $token) return response()->json(['message' => 'Unauthenticated.'], 401);
        $token->forceFill(['last_used_at' => now('UTC')])->save();
        $request->attributes->set('apiAdmin', $token->admin);
        return $next($request);
    }
}
