<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalCreditNote;
use App\Models\Dental\DentalInstallment;
use App\Services\Dental\DentalAnalyticsService;
use App\Support\DentalClinicContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DentalReceiptController extends Controller
{
    public function show(DentalInstallment $installment, DentalClinicContext $context)
    {
        $this->authorize('view', $installment);

        $installment->load(['patient', 'treatmentPlan', 'collector', 'payments']);
        $clinic = $context->clinic;

        $pdf = Pdf::loadView('dental.pdf.receipt', [
            'installment' => $installment,
            'clinic' => $clinic,
            'locale' => app()->getLocale(),
        ])->setPaper('a5', 'portrait');

        $filename = ($installment->receipt_number ?: 'receipt-'.$installment->id).'.pdf';

        return $pdf->stream($filename);
    }

    public function dailyCloseout(Request $request, DentalClinicContext $context, DentalAnalyticsService $analytics)
    {
        $dateInput = (string) $request->query('date', today()->toDateString());
        try {
            $date = Carbon::parse($dateInput);
        } catch (\Throwable) {
            $date = today();
        }

        $report = $analytics->dailyCloseout($context->clinic, $date);

        $pdf = Pdf::loadView('dental.pdf.daily-closeout', [
            'clinic' => $context->clinic,
            'report' => $report,
            'locale' => app()->getLocale(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('closeout-'.$report['date'].'.pdf');
    }

    public function creditNote(DentalCreditNote $creditNote, DentalClinicContext $context)
    {
        $this->authorize('view', $creditNote);
        $creditNote->load(['patient', 'installment', 'payment', 'issuer']);

        $pdf = Pdf::loadView('dental.pdf.credit-note', [
            'creditNote' => $creditNote,
            'clinic' => $context->clinic,
            'locale' => app()->getLocale(),
        ])->setPaper('a5', 'portrait');

        return $pdf->stream(($creditNote->credit_note_number ?: 'credit-note-'.$creditNote->id).'.pdf');
    }
}
