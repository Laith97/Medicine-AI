<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use App\Models\StripeInvoice;
use App\Models\DoctorBlogPost;
use App\Models\Appointment;
use App\Policies\BlogPostPolicy;
use App\Channels\SmsChannel;
use App\Http\Middleware\RoleRedirectMiddleware;
use App\Observers\AppointmentObserver;
use App\Observers\DoctorObserver;
use App\Observers\HospitalObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register model observers
        Appointment::observe(AppointmentObserver::class);
        \App\Models\Doctor::observe(DoctorObserver::class);
        \App\Models\Hospital::observe(HospitalObserver::class);

        // Use custom pagination view for admin pages
        Paginator::defaultView('custom.pagination');
        Paginator::defaultSimpleView('custom.pagination');

        // Custom route model binding for StripeInvoice to ensure URLs are strings
        Route::bind('invoice', function ($value) {
            $invoice = StripeInvoice::findOrFail($value);

            // Force access to URL attributes to trigger accessors
            $invoice->invoice_url;
            $invoice->invoice_pdf;

            return $invoice;
        });

        // Route model binding for DoctorBlogPost
        Route::bind('post', function ($value) {
            return DoctorBlogPost::where('slug', $value)->orWhere('id', $value)->firstOrFail();
        });

        // Register role.redirect middleware
        Route::aliasMiddleware('role.redirect', RoleRedirectMiddleware::class);

        // Register BlogPost policy
        Gate::policy(DoctorBlogPost::class, BlogPostPolicy::class);

        // Register Dental Mode tenant-isolation policies
        foreach ([
            \App\Models\Dental\DentalProcedure::class,
            \App\Models\Dental\DentalChart::class,
            \App\Models\Dental\DentalTreatmentPlan::class,
            \App\Models\Dental\DentalToothRecord::class,
            \App\Models\Dental\DentalToothFinding::class,
            \App\Models\Dental\DentalInstallment::class,
            \App\Models\Dental\DentalInstallmentPayment::class,
            \App\Models\Dental\DentalLabOrder::class,
            \App\Models\Dental\DentalPatientMedia::class,
            \App\Models\Dental\DentalScheduleBlock::class,
            \App\Models\Dental\DentalExpense::class,
            \App\Models\Dental\DentalConsentForm::class,
            \App\Models\Dental\DentalMedicalHistory::class,
            \App\Models\Dental\DentalRecallLog::class,
            \App\Models\Dental\DentalPerioChart::class,
            \App\Models\Dental\DentalSpecialtySheet::class,
            \App\Models\Dental\DentalInventoryItem::class,
            \App\Models\Dental\DentalSterilizationLog::class,
            \App\Models\Dental\DentalInsuranceClaim::class,
            \App\Models\Dental\DentalChair::class,
            \App\Models\Dental\DentalCreditNote::class,
            \App\Models\Dental\DentalPayerPlan::class,
            \App\Models\Dental\DentalRxTemplate::class,
        ] as $dentalModel) {
            Gate::policy($dentalModel, \App\Policies\Dental\DentalClinicResourcePolicy::class);
        }

        // Register custom SMS notification channel
        Notification::extend('sms', function ($app) {
            return new SmsChannel($app->make(\App\Services\SmsService::class));
        });
    }
}
