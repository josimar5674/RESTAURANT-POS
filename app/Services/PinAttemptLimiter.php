<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PinAttemptLimiter
{
    public function attempt(string $deviceId, Closure $authenticate): Response
    {
        $key = 'pos-pin-attempts:'.hash('sha256', strtolower($deviceId));

        try {
            return Cache::lock($key.':lock', 60)->block(10, function () use ($key, $authenticate) {
                $state = Cache::get($key, ['failures' => 0, 'blocked_until' => 0]);
                $remaining = $state['blocked_until'] - now()->timestamp;

                if ($remaining > 0) {
                    return $this->blocked($remaining);
                }

                $response = $authenticate();
                if ($response->isSuccessful()) {
                    Cache::forget($key);
                } elseif ($response->getStatusCode() === 401) {
                    $state['failures']++;
                    $seconds = $state['failures'] === 10 ? 60
                        : ($state['failures'] >= 20 && $state['failures'] % 10 === 0 ? 120 : 0);
                    $state['blocked_until'] = $seconds ? now()->timestamp + $seconds : 0;
                    Cache::put($key, $state, now()->addDay());
                    if ($seconds) {
                        return $this->blocked($seconds);
                    }
                }

                return $response;
            });
        } catch (LockTimeoutException) {
            return response()->json(['message' => 'Intenta nuevamente en unos segundos.'], 503);
        }
    }

    private function blocked(int $seconds): Response
    {
        return response()->json([
            'message' => 'Demasiados PIN incorrectos. Espera antes de volver a intentar.',
            'retry_after' => $seconds,
        ], 429)->header('Retry-After', (string) $seconds);
    }
}
