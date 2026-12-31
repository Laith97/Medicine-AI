<?php

use App\Http\Controllers\Dental\DentalAnalyticsController;
use App\Http\Controllers\Dental\DentalChartController;
use App\Http\Controllers\Dental\DentalLabPortalController;
use App\Http\Controllers\Dental\DentalMessageController;
use App\Http\Controllers\Dental\DentalNoteController;
use App\Http\Controllers\Dental\DentalNotificationController;
use App\Http\Controllers\Dental\DentalPatientController;
use App\Http\Controllers\Dental\DentalPrescriptionController;
use App\Http\Controllers\Dental\DentalProfileController;
use App\Http\Controllers\Dental\DentalReceiptController;
use App\Http\Controllers\Dental\DentalScheduleController;
use App\Http\Controllers\Dental\DentalSettingsController;
use App\Http\Controllers\Dental\DentalStaffController;
use App\Http\Controllers\Dental\DentalVoiceChartController;
use App\Http\Controllers\Dental\PublicDentalBookingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Zero-Login Dental Lab Tracking Portal
Route::middleware(['web', 'dental.locale', 'throttle:30,1'])
    ->prefix('lab-track')
    ->name('dental.lab-track.')
    ->group(function () {
        Route::get('/{public_token}', [DentalLabPortalController::class, 'show'])->name('show');
        Route::post('/{public_token}/status', [DentalLabPortalController::class, 'updateStatus'])->name('update');
    });

// Public 24/7 Self-Booking Link for Dental Clinics
Route::middleware(['web', 'dental.locale', 'throttle:20,1'])
    ->prefix('book')
    ->name('dental.book.')
    ->group(function () {
        Route::get('/{clinic_slug}', [PublicDentalBookingController::class, 'show'])->name('show');
        Route::get('/{clinic_slug}/slots', [PublicDentalBookingController::class, 'slots'])->name('slots');
        Route::post('/{clinic_slug}', [PublicDentalBookingController::class, 'store'])->name('store');
    });

// Public locale switch (works on both public lab/booking pages and inside workspace)
Route::middleware(['web'])->post('/dental/locale', function (Request $request) {
    $locale = $request->input('locale', 'en');
    if (in_array($locale, ['en', 'ar'], true)) {
        $request->session()->put('dental_locale', $locale);
    }

    return $request->expectsJson()
        ? response()->json(['locale' => $request->session()->get('dental_locale', 'en')])
        : back();
})->name('dental.locale');

// Explicit activation page for standalone dental doctors (avoids DB mutation on GET)
Route::middleware(['web', 'auth', 'dental.locale'])
    ->prefix('dental')
    ->name('dental.')
    ->group(function () {
        Route::get('/activate', function (Request $request) {
            $user = $request->user();
            if ($user->resolveDentalClinic()) {
                return redirect()->route('dental.today');
            }
            abort_unless($user->isDentalClinicUser(), 403);

            return view('dental.activate');
        })->name('activate.show');

        Route::post('/activate', function (Request $request) {
            $user = $request->user();
            abort_unless($user->isDentalClinicUser(), 403);
            $clinic = $user->provisionDentalClinicIfNeeded();
            abort_unless($clinic && $clinic->isDental(), 403);

            return redirect()->route('dental.today');
        })->name('activate.store');
    });

// Authenticated Dental Clinic Mode Workspace (5 core sections)
Route::middleware(['web', 'auth', 'dental.mode', 'dental.locale'])
    ->prefix('dental')
    ->name('dental.')
    ->group(function () {
        Route::get('/', fn () => redirect()->route('dental.today'))
            ->middleware('dental.permission:dashboard')
            ->name('home');

        // 1. Today / Overview
        Route::view('/today', 'dental.today')
            ->middleware('dental.permission:dashboard')
            ->name('today');

        // 2. Patients (Single-Page Profile, Media, Before/After, CSV/XLSX Import)
        Route::middleware('dental.permission:patients')->group(function () {
            Route::get('/patients', [DentalPatientController::class, 'index'])->name('patients.index');
            Route::post('/patients', [DentalPatientController::class, 'store'])->name('patients.store');
            Route::post('/patients/import/preview', [DentalPatientController::class, 'previewImport'])->name('patients.import.preview');
            Route::post('/patients/import/commit', [DentalPatientController::class, 'commitImport'])->name('patients.import.commit');
            Route::get('/patients/{patient}', [DentalPatientController::class, 'show'])->name('patients.show');
            Route::put('/patients/{patient}', [DentalPatientController::class, 'update'])->name('patients.update');
        });
        Route::post('/patients/{patient}/media', [DentalPatientController::class, 'storeMedia'])->middleware('dental.permission:clinical')->name('patients.media.store');
        Route::get('/patients/{patient}/media/{media}', [DentalPatientController::class, 'showMedia'])->middleware('dental.permission:clinical')->name('patients.media.show');
        Route::delete('/patients/{patient}/media/{media}', [DentalPatientController::class, 'destroyMedia'])->middleware('dental.permission:clinical')->name('patients.media.destroy');

        // 3. Appointments (Per-Doctor Calendar + Live Reception Sync)
        Route::view('/appointments', 'dental.appointments')
            ->middleware('dental.permission:appointments')
            ->name('appointments.index');

        // 4. Dental Chart & Treatment Plans (Interactive React 18 3D/2D FDI Chart + Voice-to-Chart AI)
        Route::get('/chart', [DentalChartController::class, 'index'])->middleware('dental.permission:clinical')->name('chart.index');
        Route::get('/patients/{patient}/chart', [DentalChartController::class, 'show'])->middleware('dental.permission:clinical')->name('chart.show');
        Route::get('/patients/{patient}/treatment-plan/print', [DentalChartController::class, 'printTreatmentPlan'])
            ->middleware('dental.permission:clinical')
            ->name('chart.print-plan');

        // 5. Payments, Installments & Lab Orders
        Route::middleware('dental.permission:finance')->group(function () {
            Route::view('/finance', 'dental.finance')->name('finance.index');
            Route::get('/installments/{installment}/receipt', [DentalReceiptController::class, 'show'])->name('installments.receipt');
        });

        // Clinic Price List & Settings
        Route::middleware('dental.permission:settings')->group(function () {
            Route::get('/settings/procedures', [DentalSettingsController::class, 'index'])->name('procedures.index');
            Route::post('/settings/procedures', [DentalSettingsController::class, 'storeProcedure'])->name('procedures.store');
            Route::put('/settings/procedures/{procedure}', [DentalSettingsController::class, 'updateProcedure'])->name('procedures.update');
            Route::delete('/settings/procedures/{procedure}', [DentalSettingsController::class, 'destroyProcedure'])->name('procedures.destroy');
            Route::put('/settings/clinic', [DentalSettingsController::class, 'updateClinic'])->name('settings.clinic.update');
        });

        // 6. Schedule & Availability (working hours + auto-approve)
        Route::get('/availability', [DentalScheduleController::class, 'index'])
            ->middleware('dental.permission:schedule')
            ->name('availability.index');
        Route::middleware('dental.permission:schedule.manage')->group(function () {
            Route::post('/availability', [DentalScheduleController::class, 'store'])->name('availability.store');
            Route::put('/availability/{slot}', [DentalScheduleController::class, 'update'])->name('availability.update');
            Route::post('/availability/{slot}/toggle', [DentalScheduleController::class, 'toggle'])->name('availability.toggle');
            Route::delete('/availability/{slot}', [DentalScheduleController::class, 'destroy'])->name('availability.destroy');
            Route::put('/appointment-settings', [DentalScheduleController::class, 'updateAppointmentSettings'])->name('appointment-settings.update');
        });

        // 7. Clinical Notes
        Route::middleware('dental.permission:clinical')->group(function () {
            Route::get('/notes', [DentalNoteController::class, 'index'])->name('notes.index');
            Route::post('/notes', [DentalNoteController::class, 'store'])->name('notes.store');
            Route::post('/notes/transcribe', [DentalNoteController::class, 'transcribe'])->name('notes.transcribe');
            Route::put('/notes/{note}', [DentalNoteController::class, 'update'])->name('notes.update');
            Route::delete('/notes/{note}', [DentalNoteController::class, 'destroy'])->name('notes.destroy');

            // 8. Prescriptions & Diagnoses
            Route::get('/prescriptions', [DentalPrescriptionController::class, 'index'])->name('prescriptions.index');
            Route::post('/prescriptions', [DentalPrescriptionController::class, 'store'])->name('prescriptions.store');
            Route::delete('/prescriptions/{prescription}', [DentalPrescriptionController::class, 'destroy'])->name('prescriptions.destroy');
            Route::post('/diagnoses', [DentalPrescriptionController::class, 'storeDiagnosis'])->name('diagnoses.store');
            Route::delete('/diagnoses/{diagnosis}', [DentalPrescriptionController::class, 'destroyDiagnosis'])->name('diagnoses.destroy');
        });

        // 9. Patient Messaging (SMS + WhatsApp reminders)
        Route::middleware('dental.permission:messages')->group(function () {
            Route::get('/messages', [DentalMessageController::class, 'index'])->name('messages.index');
            Route::post('/messages/sms', [DentalMessageController::class, 'sendSms'])->name('messages.sms');
        });

        // Practice Analytics (owner only)
        Route::get('/analytics', [DentalAnalyticsController::class, 'index'])
            ->middleware('dental.permission:analytics')
            ->name('analytics.index');

        // 10. Notifications & Preferences
        Route::get('/notifications', [DentalNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [DentalNotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [DentalNotificationController::class, 'markRead'])->name('notifications.read');
        Route::get('/notifications/preferences', [DentalNotificationController::class, 'preferences'])->name('notifications.preferences');
        Route::put('/notifications/preferences', [DentalNotificationController::class, 'updatePreferences'])->name('notifications.preferences.update');

        // 11. Account Profile & Password
        Route::get('/profile', [DentalProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [DentalProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [DentalProfileController::class, 'updatePassword'])->name('profile.password');

        // 12. Receptionist Staff Management (owner only)
        Route::middleware('dental.permission:staff')->prefix('staff')->name('staff.')->group(function () {
            Route::get('/', [DentalStaffController::class, 'index'])->name('index');
            Route::post('/', [DentalStaffController::class, 'store'])->name('store');
            Route::put('/{staff}', [DentalStaffController::class, 'update'])->name('update');
            Route::patch('/{staff}/toggle', [DentalStaffController::class, 'toggle'])->name('toggle');
            Route::delete('/{staff}', [DentalStaffController::class, 'destroy'])->name('destroy');
        });

        // JSON API endpoints for React 18 Dental Chart & Voice AI
        Route::prefix('api')->name('api.')->middleware('dental.permission:clinical')->group(function () {
            Route::get('/patients/{patient}/chart-state', [DentalChartController::class, 'chartState'])->name('chart.state');
            Route::post('/patients/{patient}/tooth-records', [DentalChartController::class, 'storeToothRecord'])->name('tooth-records.store');
            Route::put('/tooth-records/{record}', [DentalChartController::class, 'updateToothRecord'])->name('tooth-records.update');
            Route::delete('/tooth-records/{record}', [DentalChartController::class, 'destroyToothRecord'])->name('tooth-records.destroy');
            Route::post('/patients/{patient}/tooth-findings', [DentalChartController::class, 'storeToothFinding'])->name('tooth-findings.store');
            Route::delete('/tooth-findings/{finding}', [DentalChartController::class, 'destroyToothFinding'])->name('tooth-findings.destroy');
            Route::patch('/patients/{patient}/chart-settings', [DentalChartController::class, 'updateChartSettings'])->name('chart.settings');
            Route::post('/patients/{patient}/treatment-plan/sync-installments', [DentalChartController::class, 'syncInstallments'])->name('treatment-plan.sync-installments');

            Route::post('/patients/{patient}/voice-chart', [DentalVoiceChartController::class, 'parse'])->name('voice-chart.parse');
            Route::post('/patients/{patient}/voice-chart/apply', [DentalVoiceChartController::class, 'apply'])->name('voice-chart.apply');

            Route::post('/patients/{patient}/lab-orders', [DentalChartController::class, 'storeLabOrder'])->name('lab-orders.store');
        });
    });
