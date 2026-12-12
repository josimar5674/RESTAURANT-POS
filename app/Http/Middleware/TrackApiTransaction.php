<?php

namespace App\Http\Middleware;

use App\Models\ServiceTransaction;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class TrackApiTransaction
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $traceId = (string) Str::uuid();
        $request->attributes->set('service_trace_id', $traceId);

        try {
            /** @var Response $response */
            $response = $next($request);
        } catch (Throwable $exception) {
            $this->record($request, $traceId, $startedAt, $this->exceptionStatus($exception), $exception);
            throw $exception;
        }

        $response->headers->set('X-Trace-Id', $traceId);
        $this->record($request, $traceId, $startedAt, $response->getStatusCode(), null, $response);

        return $response;
    }

    private function record(
        Request $request,
        string $traceId,
        float $startedAt,
        int $statusCode,
        ?Throwable $exception = null,
        ?Response $response = null,
    ): void {
        try {
            $route = $request->route();
            $result = match (true) {
                $statusCode >= 500 => 'server_error',
                $statusCode >= 400 => 'client_error',
                $statusCode >= 300 => 'redirect',
                default => 'success',
            };

            $responseDetails = $this->responseDetails($response);
            $message = $exception
                ? $this->sanitize($exception->getMessage())
                : $responseDetails['message'];

            ServiceTransaction::query()->create([
                'trace_id' => $traceId,
                'user_id' => $request->user()?->getAuthIdentifier(),
                'route_name' => $route?->getName(),
                'action' => $route?->getActionName(),
                'endpoint' => '/'.ltrim((string) ($route?->uri() ?: $request->path()), '/'),
                'http_method' => strtoupper($request->method()),
                'status_code' => $statusCode,
                'result' => $result,
                'duration_ms' => max(0, (int) round((microtime(true) - $startedAt) * 1000)),
                'route_params' => $this->safeRouteParams($route?->parameters() ?? []),
                'request_fields' => $this->fieldNames($request->all()),
                'response_fields' => $responseDetails['fields'],
                'summary' => $message,
                'exception_class' => $exception ? $exception::class : null,
            ]);
        } catch (Throwable $loggingException) {
            // A diagnostics write must never change the result of the API request.
            report($loggingException);
        }
    }

    private function responseDetails(?Response $response): array
    {
        if (!$response || !str_contains((string) $response->headers->get('Content-Type'), 'json')) {
            return ['fields' => [], 'message' => null];
        }

        $decoded = json_decode((string) $response->getContent(), true);
        if (!is_array($decoded)) {
            return ['fields' => [], 'message' => null];
        }

        $fields = array_slice(array_map('strval', array_keys($decoded)), 0, 40);
        $message = isset($decoded['message']) && is_scalar($decoded['message'])
            ? $this->sanitize((string) $decoded['message'])
            : null;

        if (is_array($decoded['errors'] ?? null)) {
            $fields = array_values(array_unique(array_merge($fields, ['validation_fields:'.implode(',', array_slice(array_keys($decoded['errors']), 0, 20))])));
        }

        return ['fields' => $fields, 'message' => $message];
    }

    private function fieldNames(array $data, string $prefix = ''): array
    {
        $fields = [];
        foreach ($data as $key => $value) {
            $name = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            $fields[] = $name;
            if (is_array($value)) {
                $fields = array_merge($fields, $this->fieldNames($value, $name));
            }
            if (count($fields) >= 80) {
                break;
            }
        }

        return array_values(array_unique(array_slice($fields, 0, 80)));
    }

    private function safeRouteParams(array $params): array
    {
        $safe = [];
        foreach ($params as $key => $value) {
            if (preg_match('/id$/i', (string) $key) && (is_int($value) || (is_string($value) && ctype_digit($value))) && strlen((string) $value) <= 20) {
                $safe[$key] = (int) $value;
            }
        }

        return $safe;
    }

    private function sanitize(string $message): string
    {
        $message = preg_replace('/[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}/', '[correo]', $message) ?? $message;
        $message = preg_replace('/\bBearer\s+[^\s,;]+/i', 'Bearer [oculto]', $message) ?? $message;
        $message = preg_replace('/((?:password|passwd|token|pin|secret|authorization|api[_-]?key)\s*[=:]\s*)[^\s,;]+/i', '$1[oculto]', $message) ?? $message;
        $message = preg_replace("/'[^']*'/", "'[dato]'", $message) ?? $message;
        $message = preg_replace('/\b\d{7,}\b/', '[número]', $message) ?? $message;

        return Str::limit(trim($message), 500, '…');
    }

    private function exceptionStatus(Throwable $exception): int
    {
        if ($exception instanceof \Illuminate\Validation\ValidationException) {
            return $exception->status;
        }
        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }
        if ($exception instanceof \Illuminate\Auth\AuthenticationException) {
            return 401;
        }
        if ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
            return 403;
        }
        if ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
            return 404;
        }

        return 500;
    }
}
