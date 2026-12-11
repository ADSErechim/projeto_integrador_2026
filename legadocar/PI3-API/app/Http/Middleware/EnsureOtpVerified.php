<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOtpVerified
{
    public function handle(Request $request, Closure $next, string $requiredPurpose): Response
    {
        $token = $request->header('X-Action-Token') ?? $request->input('action_token');

        if (!$token) {
            return response()->json(['message' => 'Token de confirmação OTP obrigatório.'], 403);
        }

        $cachedData = cache()->pull("action_token:{$token}");

        if (!$cachedData ||
            $cachedData['user_id'] !== $request->user()->id ||
            $cachedData['purpose'] !== $requiredPurpose
        ) {
            return response()->json(['message' => 'Autorização expirada ou inválida. Repita o processo de OTP.'], 403);
        }

        return $next($request);
    }
}
