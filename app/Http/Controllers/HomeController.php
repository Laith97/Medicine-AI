<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Review;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        // Redirect authenticated users to dashboard
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        // Show homepage for guests only
        // Billing is disabled - hide pricing section
        $showPricingSection = false;

        // Get dynamic pricing from system settings
        $professionalMonthly = SystemSetting::get('saas_professional_monthly', 30);
        $professionalYearly = SystemSetting::get('saas_professional_yearly', 300);

        // Get real statistics from database
        $avgRatingRaw = Review::avg('rating');
        $stats = [
            'doctors' => User::where('role', 'doctor')->count(),
            'appointments' => Appointment::count(),
            'patients' => Appointment::distinct('patient_id')->count('patient_id'),
            'avg_rating' => $avgRatingRaw ? number_format((float) $avgRatingRaw, 1) : null,
        ];

        // Featured approved patient reviews (if available)
        $featuredReviews = collect();
        try {
            $featuredReviews = Review::where('is_approved', true)
                ->where('rating', '>=', 4)
                ->whereNotNull('comment')
                ->where('comment', '!=', '')
                ->with(['patient', 'doctor.user'])
                ->latest()
                ->take(3)
                ->get();
        } catch (\Throwable $e) {
            $featuredReviews = collect();
        }

        // Define SaaS pricing plans (no free plan)
        $pricingPlans = [
            'professional' => [
                'name' => 'Professional',
                'price_monthly' => $professionalMonthly,
                'price_yearly' => $professionalYearly,
                'description' => 'Most popular for growing practices',
                'features' => [
                    'Unlimited AI consultations',
                    'Advanced patient management',
                    'Voice assistant & transcription',
                    'Professional landing page',
                    'Priority email support',
                    'Export capabilities',
                    'Practice analytics',
                    'Electronic Medical Records (EMR)',
                    'Telehealth & video consultations',
                    'Digital prescriptions',
                    'Automated billing & invoicing',
                    'HIPAA-compliant security',
                    'Real-time appointment scheduling',
                    'Patient testimonials & reviews',
                    'Blog management system',
                    'Sub-user management',
                    'Practice performance analytics',
                    'Kiosk check-in system',
                    'Predictive analytics & risk assessment'
                ],
                'is_featured' => true,
                'button_text' => 'Start Free Trial',
                'button_url' => '/register?plan=professional',
                'plan_id' => 'professional'
            ]
        ];

        return view('main', compact('showPricingSection', 'pricingPlans', 'stats', 'featuredReviews'));
    }
}
