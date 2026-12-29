<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalInstallment;
use App\Support\DentalClinicContext;
use Barryvdh\DomPDF\Facade\Pdf;

class DentalReceiptController extends Controller
{
    public function show(DentalInstallment $installment, DentalClinicContext $context)
    {
        $this->authorize('view', $installment);

        $installment->load(['patient', 'treatmentPlan', 'collector']);
        $clinic = $context->clinic;

        $pdf = Pdf::loadView('dental.pdf.receipt', [
            'installment' => $installment,
            'clinic' => $clinic,
            'locale' => app()->getLocale(),
        ])->setPaper('a5', 'portrait');

        $filename = ($installment->receipt_number ?: 'receipt-'.$installment->id).'.pdf';

        return $pdf->stream($filename);
    }
}
