<?php

namespace App\Http\Controllers;

use App\Models\ServiceTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ServiceMonitorController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        $fromUtc = $from->setTimezone('UTC');
        $untilUtc = $to->addDay()->setTimezone('UTC');
        $result = $request->string('result')->toString();
        $method = strtoupper($request->string('method')->toString());
        $search = trim($request->string('q')->toString());

        $periodQuery = ServiceTransaction::query()
            ->where('created_at', '>=', $fromUtc)
            ->where('created_at', '<', $untilUtc);

        $query = (clone $periodQuery)->with('user');
        if (in_array($result, ['success', 'client_error', 'server_error', 'redirect'], true)) {
            $query->where('result', $result);
        }
        if (in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $query->where('http_method', $method);
        }
        if ($search !== '') {
            $query->where(function ($matches) use ($search) {
                $matches->where('endpoint', 'like', "%{$search}%")
                    ->orWhere('route_name', 'like', "%{$search}%")
                    ->orWhere('trace_id', 'like', "%{$search}%");
            });
        }

        $transactions = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(30)->withQueryString();
        $aggregate = (clone $periodQuery)
            ->selectRaw('COUNT(*) AS calls, SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) AS failures, AVG(duration_ms) AS average_ms, MAX(duration_ms) AS slowest_ms')
            ->first();
        $topEndpoints = (clone $periodQuery)
            ->selectRaw('endpoint, COUNT(*) AS calls, SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) AS failures, ROUND(AVG(duration_ms)) AS average_ms')
            ->groupBy('endpoint')
            ->orderByDesc('calls')
            ->limit(6)
            ->get();

        $calls = (int) ($aggregate->calls ?? 0);
        $failures = (int) ($aggregate->failures ?? 0);

        return view('services.index', [
            'transactions' => $transactions,
            'dateFrom' => $from->toDateString(),
            'dateTo' => $to->toDateString(),
            'result' => $result,
            'method' => $method,
            'search' => $search,
            'topEndpoints' => $topEndpoints,
            'summary' => [
                'calls' => $calls,
                'failures' => $failures,
                'error_rate' => $calls > 0 ? round(($failures / $calls) * 100, 1) : 0,
                'average_ms' => (int) round((float) ($aggregate->average_ms ?? 0)),
                'slowest_ms' => (int) ($aggregate->slowest_ms ?? 0),
            ],
        ]);
    }

    public function show(ServiceTransaction $serviceTransaction)
    {
        $serviceTransaction->load('user');

        return view('services.show', ['transaction' => $serviceTransaction]);
    }

    private function dateRange(Request $request): array
    {
        $timezone = config('app.business_timezone', 'America/Tegucigalpa');
        $today = CarbonImmutable::now($timezone);
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'result' => ['nullable', 'in:all,success,client_error,server_error,redirect'],
            'method' => ['nullable', 'in:all,GET,POST,PUT,PATCH,DELETE'],
            'q' => ['nullable', 'string', 'max:180'],
        ]);

        $from = isset($validated['from'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['from'], $timezone)
            : $today;
        $to = isset($validated['to'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['to'], $timezone)
            : $today;

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages([
                'from' => 'La fecha inicial no puede ser posterior a la fecha final.',
            ]);
        }

        return [$from->startOfDay(), $to->startOfDay()];
    }
}
