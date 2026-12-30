<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Services\Dental\DentalAnalyticsService;
use App\Support\DentalClinicContext;
use Illuminate\Http\Request;

class DentalAnalyticsController extends Controller
{
    public function index(Request $request, DentalClinicContext $context)
    {
        $requestedRange = (int) $request->query('range');
        $range = in_array($requestedRange, [7, 30, 90], true) ? $requestedRange : 30;

        $to = now()->startOfDay()->addDay();
        $from = $to->copy()->subDays($range);

        $summary = app(DentalAnalyticsService::class)->summary($context->clinic, $from, $to);

        return view('dental.analytics.index', compact('summary', 'range', 'from', 'to'));
    }
}
