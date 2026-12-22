<?php

namespace App\Http\Middleware;

use App\Models\TrustedDevice;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureTrustedDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        $deviceId = $request->header('X-Device-ID');
        if (! $token instanceof PersonalAccessToken || ! $token->trusted_device_id || ! is_string($deviceId) ||
            ! TrustedDevice::whereKey($token->trusted_device_id)->where('device_id', $deviceId)->where('active', true)->exists()) {
            return response()->json(['message' => 'Dispositivo no autorizado. Inicia sesión nuevamente.'], 403);
        }

        return $next($request);
    }
}
