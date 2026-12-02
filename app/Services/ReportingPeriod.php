<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportingPeriod
{
    /** @return array{date_from: string, date_to: string} */
    public function resolve(Request $request): array
    {
        $key = 'financial_reporting_period.user_'.$request->user()->id;
        if ($request->boolean('reset_period')) {
            $request->session()->forget($key);
        }

        $remembered = $request->session()->get($key, []);
        $defaults = [
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to' => now()->toDateString(),
        ];
        $input = [
            'date_from' => $request->query('date_from', $remembered['date_from'] ?? $defaults['date_from']),
            'date_to' => $request->query('date_to', $remembered['date_to'] ?? $defaults['date_to']),
        ];
        $period = Validator::make($input, [
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ])->validate();

        $request->session()->put($key, $period);

        return $period;
    }

    /** @return array{date_from: ?string, date_to: string, period?: 'all'} */
    public function resolveDashboard(Request $request): array
    {
        $key = 'dashboard_reporting_period.user_'.$request->user()->id;

        if ($request->boolean('reset_period')) {
            $request->session()->forget($key);
        }

        $remembered = $request->session()->get($key, []);
        $hasDateInput = filled($request->query('date_from')) || filled($request->query('date_to'));
        $allPeriodRequested = $request->query('period') === 'all' && ! $hasDateInput;
        $allPeriodRemembered = ! $hasDateInput && ($remembered['period'] ?? null) === 'all';

        if ($allPeriodRequested || $allPeriodRemembered) {
            $period = ['date_from' => null, 'date_to' => now()->toDateString(), 'period' => 'all'];
            $request->session()->put($key, $period);

            return $period;
        }

        $defaults = [
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to' => now()->toDateString(),
        ];
        $input = [
            'date_from' => $request->query('date_from', $remembered['date_from'] ?? $defaults['date_from']),
            'date_to' => $request->query('date_to', $remembered['date_to'] ?? $defaults['date_to']),
        ];
        $period = Validator::make($input, [
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ])->validate();

        $request->session()->put($key, $period);

        return $period;
    }
}
