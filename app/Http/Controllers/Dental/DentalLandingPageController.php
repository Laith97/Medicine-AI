<?php

namespace App\Http\Controllers\Dental;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class DentalLandingPageController extends Controller
{
    public function index(Request $request)
    {
        $monthlyPrice = (float) SystemSetting::get('saas_professional_monthly', 30);
        if ($monthlyPrice <= 0) {
            $monthlyPrice = 30;
        }

        $whatsappNumber = preg_replace('/\D+/', '', (string) config('services.dental.support_whatsapp', ''));
        $whatsappUrl = $whatsappNumber !== ''
            ? 'https://wa.me/'.$whatsappNumber.'?text='.rawurlencode('Hi MedCura Dental, I would like a 15-minute live demo for my clinic.')
            : route('contact');

        return view('dental.landing', [
            'trialUrl' => url('/register?role=doctor'),
            'loginUrl' => Route::has('login') ? route('login') : url('/login'),
            'whatsappUrl' => $whatsappUrl,
            'contactUrl' => route('contact'),
            'monthlyPrice' => $monthlyPrice,
            'currency' => '$',
            'logoUrl' => asset('images/medcura-ai-logo-transparent.png'),
        ]);
    }
}
