<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Services\Dental\DentalAnalyticsService;
use App\Support\DentalClinicContext;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DentalAnalyticsController extends Controller
{
    public function index(Request $request, DentalClinicContext $context)
    {
        $requestedRange = (int) $request->query('range');
        $range = in_array($requestedRange, [7, 30, 90], true) ? $requestedRange : 30;

        $customFrom = trim((string) $request->query('from', ''));
        $customTo = trim((string) $request->query('to', ''));
        $isCustom = false;
        $from = null;
        $to = null;

        if ($customFrom !== '' || $customTo !== '') {
            try {
                $fromDate = $customFrom !== ''
                    ? Carbon::parse($customFrom)->startOfDay()
                    : Carbon::parse($customTo)->startOfDay()->subDays(29);
                $toDate = $customTo !== ''
                    ? Carbon::parse($customTo)->startOfDay()
                    : $fromDate->copy()->addDays(29);

                if ($toDate->lt($fromDate)) {
                    [$fromDate, $toDate] = [$toDate, $fromDate];
                }

                $from = $fromDate;
                $to = $toDate->copy()->addDay();
                $isCustom = true;
            } catch (\Throwable) {
                $from = null;
                $to = null;
            }
        }

        if (! $from || ! $to) {
            $to = now()->startOfDay()->addDay();
            $from = $to->copy()->subDays($range);
            $customFrom = $from->toDateString();
            $customTo = $to->copy()->subDay()->toDateString();
        }

        $summary = app(DentalAnalyticsService::class)->summary($context->clinic, $from, $to);

        return view('dental.analytics.index', compact(
            'summary',
            'range',
            'from',
            'to',
            'isCustom',
            'customFrom',
            'customTo'
        ));
    }
}
