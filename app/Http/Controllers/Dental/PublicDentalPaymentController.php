<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\Dental\DentalInstallment;
use App\Models\Hospital;
use App\Support\WhatsAppLink;
use Illuminate\Http\Request;

class PublicDentalPaymentController extends Controller
{
    public function show(Request $request, string $token)
    {
        $installment = DentalInstallment::with(['patient', 'treatmentPlan'])
            ->where('payment_token', $token)
            ->firstOrFail();

        $clinic = Hospital::findOrFail($installment->hospital_id);
        abort_unless($clinic->isDental() && $clinic->is_active, 404);

        $locale = (string) session('dental_locale', 'en');
        $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'en';
        $waClinicUrl = WhatsAppLink::paymentLink($installment, $clinic, $locale);

        return view('dental.public.pay', compact('installment', 'clinic', 'locale', 'waClinicUrl'));
    }
}
