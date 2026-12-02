<?php

namespace App\Http\Controllers;

use App\Services\FinancialReportService;
use App\Services\ReportingPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, FinancialReportService $reports, ReportingPeriod $period): View
    {
        $filters = $period->resolveDashboard($request);

        return view('dashboard', [
            'filters' => $filters,
            'summary' => $reports->dashboard($request->user(), $filters),
        ]);
    }
}
