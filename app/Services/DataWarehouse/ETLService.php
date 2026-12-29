<?php

namespace App\Services\DataWarehouse;

use Illuminate\Support\Facades\DB;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Models\Diagnosis;
use App\Models\StripeInvoice;
use Carbon\Carbon;

class ETLService
{
    private const CHUNK_SIZE = 500;

    public function runFullLoad()
    {
        $this->loadDimensions();
        $this->loadFacts();
        $this->validateAndCleanData();
        $this->calculateKPIs();
    }

    public function runIncrementalLoad()
    {
        // Load only new/changed data since last run
        $this->loadDimensionsIncremental();
        $this->loadFactsIncremental();
        $this->calculateKPIs();
    }

    private function loadDimensions()
    {
        $this->loadDateDimension();
        $this->loadTimeDimension();
        $this->loadDoctorDimension();
        $this->loadPatientDimension();
        $this->loadServiceDimension();
    }

    private function loadDimensionsIncremental()
    {
        // Similar but check for updates
        $this->loadDoctorDimensionIncremental();
        $this->loadPatientDimensionIncremental();
        $this->loadServiceDimensionIncremental();
    }

    private function loadDateDimension()
    {
        // Generate date dimension for next few years
        $startDate = Carbon::create(2024, 1, 1);
        $endDate = Carbon::create(2027, 12, 31);

        $dates = [];
        for ($date = $startDate; $date->lte($endDate); $date->addDay()) {
            $dates[] = [
                'date_key' => (int)$date->format('Ymd'),
                'date' => $date->toDateString(),
                'year' => $date->year,
                'quarter' => ceil($date->month / 3),
                'month' => $date->month,
                'month_name' => $date->format('F'),
                'week_of_year' => $date->weekOfYear,
                'day_of_week' => $date->dayOfWeek + 1, // 1 = Monday
                'day_name' => $date->format('l'),
                'is_weekend' => $date->isWeekend(),
                'is_holiday' => false, // Could be enhanced with holiday logic
                'fiscal_year' => $date->year, // Simplified
                'fiscal_quarter' => ceil($date->month / 3),
                'created_at' => now(),
            ];
        }

        DB::table('dim_date')->insertOrIgnore($dates);
    }

    private function loadTimeDimension()
    {
        $times = [];
        for ($hour = 0; $hour < 24; $hour++) {
            for ($minute = 0; $minute < 60; $minute += 15) { // Every 15 minutes
                $time = Carbon::createFromTime($hour, $minute);
                $timeKey = $hour * 100 + $minute;

                $times[] = [
                    'time_key' => $timeKey,
                    'time' => $time->format('H:i:s'),
                    'hour' => $hour,
                    'minute' => $minute,
                    'hour_of_day' => $hour,
                    'time_of_day' => $this->getTimeOfDay($hour),
                    'created_at' => now(),
                ];
            }
        }

        DB::table('time_dim')->insertOrIgnore($times);
    }

    private function getTimeOfDay($hour)
    {
        if ($hour >= 5 && $hour < 12) return 'Morning';
        if ($hour >= 12 && $hour < 17) return 'Afternoon';
        if ($hour >= 17 && $hour < 22) return 'Evening';
        return 'Night';
    }

    /**
     * Upsert rows in chunks using a single query per chunk instead of per-row updateOrInsert.
     */
    private function upsertChunk(string $table, array $rows, array $uniqueBy): void
    {
        if (empty($rows)) {
            return;
        }

        foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
            $updateColumns = array_values(array_diff(array_keys($chunk[0]), $uniqueBy));
            DB::table($table)->upsert($chunk, $uniqueBy, $updateColumns);
        }
    }

    private function loadDoctorDimension()
    {
        $rows = [];

        Doctor::withCount('reviews')->chunkById(self::CHUNK_SIZE, function ($doctors) use (&$rows) {
            foreach ($doctors as $doctor) {
                $rows[] = [
                    'doctor_id' => $doctor->id,
                    'doctor_key' => $doctor->id, // Simplified, should be surrogate key
                    'name' => $doctor->name,
                    'specialty' => $doctor->specialty,
                    'license_number' => $doctor->license_number,
                    'years_experience' => $doctor->years_experience,
                    'hospital_id' => $doctor->hospital_id,
                    'department_id' => $doctor->department_id,
                    'consultation_fee' => $doctor->consultation_fee,
                    'rating' => $doctor->rating,
                    'total_reviews' => $doctor->reviews_count ?? 0,
                    'availability_score' => 0.8, // Placeholder
                    'is_active' => $doctor->is_active ?? true,
                    'effective_start_date' => optional($doctor->created_at)->toDateString() ?? now()->toDateString(),
                    'effective_end_date' => null,
                    'version' => 1,
                    'created_at' => now(),
                ];
            }

            $this->upsertChunk('doctor_dim', $rows, ['doctor_id']);
            $rows = [];
        });
    }

    private function loadPatientDimension()
    {
        $rows = [];

        User::where('role', 'patient')->chunkById(self::CHUNK_SIZE, function ($patients) use (&$rows) {
            foreach ($patients as $patient) {
                $rows[] = [
                    'patient_id' => $patient->id,
                    'patient_key' => $patient->patient_key ?? null,
                    'patient_key_external' => $patient->patient_key_external ?? null,
                    'date_of_birth' => $patient->date_of_birth ?? null,
                    'gender' => $patient->gender ?? null,
                    'ethnicity' => $patient->ethnicity ?? null,
                    'primary_language' => $patient->primary_language ?? null,
                    'insurance_provider' => $patient->insurance_provider ?? null,
                    'insurance_plan_type' => $patient->insurance_plan_type ?? null,
                    'risk_score' => $patient->risk_score ?? null,
                    'chronic_conditions' => $patient->chronic_conditions ?? null,
                    'allergies' => $patient->allergies ?? null,
                    'primary_doctor_id' => $patient->primary_doctor_id ?? null,
                    'hospital_id' => $patient->hospital_id ?? null,
                    'first_visit_date' => $patient->first_visit_date ?? null,
                    'last_visit_date' => $patient->last_visit_date ?? null,
                    'total_visits' => $patient->total_visits ?? 0,
                    'is_active' => $patient->is_active ?? true,
                    'effective_start_date' => $patient->created_at?->toDateString() ?? now()->toDateString(),
                    'effective_end_date' => null,
                    'version' => 1,
                    'created_at' => now(),
                ];
            }

            $this->upsertChunk('patient_dim', $rows, ['patient_id']);
            $rows = [];
        });
    }

    private function loadServiceDimension()
    {
        // This would need a services table, for now placeholder
        // Assuming services are derived from appointments or diagnoses
    }

    private function loadFacts()
    {
        $this->loadAppointmentsFact();
        $this->loadRevenueFact();
        $this->loadPatientSatisfactionFact();
    }

    private function loadAppointmentsFact()
    {
        $rows = [];

        Appointment::chunkById(self::CHUNK_SIZE, function ($appointments) use (&$rows) {
            foreach ($appointments as $appointment) {
                $scheduledDate = Carbon::parse($appointment->scheduled_date);
                $dateKey = (int)$scheduledDate->format('Ymd');
                $timeKey = (int)Carbon::parse($appointment->scheduled_time)->format('Hi');

                $rows[] = [
                    'appointment_id' => $appointment->id,
                    'date_key' => $dateKey,
                    'time_key' => $timeKey,
                    'patient_key' => $appointment->patient_id,
                    'doctor_key' => $appointment->doctor_id,
                    'hospital_key' => $appointment->hospital_id,
                    'service_key' => null, // To be determined
                    'scheduled_date' => $appointment->scheduled_date,
                    'scheduled_time' => $appointment->scheduled_time,
                    'actual_start_time' => $appointment->actual_start_time,
                    'actual_end_time' => $appointment->actual_end_time,
                    'status' => $appointment->status,
                    'appointment_type' => $appointment->appointment_type,
                    'booking_method' => $appointment->booking_method,
                    'wait_time_minutes' => $appointment->wait_time_minutes,
                    'consultation_duration_minutes' => $appointment->consultation_duration_minutes,
                    'follow_up_required' => $appointment->follow_up_required,
                    'follow_up_scheduled' => $appointment->follow_up_scheduled,
                    'patient_satisfaction_score' => $appointment->patient_satisfaction_score,
                    'doctor_notes' => $appointment->doctor_notes,
                    'total_cost' => $appointment->total_cost,
                    'insurance_covered_amount' => $appointment->insurance_covered_amount,
                    'patient_paid_amount' => $appointment->patient_paid_amount,
                    'created_at' => now(),
                ];
            }

            $this->upsertChunk('appointments_fact', $rows, ['appointment_id']);
            $rows = [];
        });
    }

    private function loadRevenueFact()
    {
        $rows = [];

        StripeInvoice::chunkById(self::CHUNK_SIZE, function ($invoices) use (&$rows) {
            foreach ($invoices as $invoice) {
                if (! $invoice->created_at) {
                    continue;
                }

                $dateKey = (int)Carbon::parse($invoice->created_at)->format('Ymd');

                $rows[] = [
                    'transaction_id' => $invoice->id,
                    'date_key' => $dateKey,
                    'patient_key' => $invoice->patient_id,
                    'doctor_key' => $invoice->doctor_id,
                    'transaction_date' => $invoice->created_at->toDateString(),
                    'transaction_type' => 'Payment',
                    'amount' => $invoice->amount,
                    'net_amount' => $invoice->amount - ($invoice->tax_amount ?? 0) - ($invoice->discount_amount ?? 0),
                    'status' => $invoice->status,
                    'processed_at' => $invoice->processed_at,
                    'created_at' => now(),
                ];
            }

            $this->upsertChunk('revenue_fact', $rows, ['transaction_id']);
            $rows = [];
        });
    }

    private function loadPatientSatisfactionFact()
    {
        $rows = [];

        Diagnosis::chunkById(self::CHUNK_SIZE, function ($diagnoses) use (&$rows) {
            foreach ($diagnoses as $diagnosis) {
                if (! $diagnosis->created_at) {
                    continue;
                }

                $dateKey = (int)Carbon::parse($diagnosis->created_at)->format('Ymd');

                $rows[] = [
                    'diagnosis_id' => $diagnosis->id,
                    'date_key' => $dateKey,
                    'patient_key' => $diagnosis->patient_id,
                    'doctor_key' => $diagnosis->doctor_id,
                    'outcome_date' => $diagnosis->created_at->toDateString(),
                    'diagnosis_code' => $diagnosis->diagnosis_code,
                    'outcome_category' => 'Completed', // Placeholder
                    'patient_satisfaction' => $diagnosis->patient_satisfaction,
                    'treatment_cost' => $diagnosis->treatment_cost,
                    'notes' => $diagnosis->notes,
                    'created_at' => now(),
                ];
            }

            $this->upsertChunk('patient_satisfaction_fact', $rows, ['diagnosis_id']);
            $rows = [];
        });
    }

    private function validateAndCleanData()
    {
        $qualityService = app(DataQualityService::class);
        $qualityService->validateAndCleanData();
    }

    private function calculateKPIs()
    {
        $kpiService = app(KPICalculationService::class);
        $kpiService->calculateDailyKPIs();
        $kpiService->calculateMonthlyKPIs();
    }

    // Incremental methods would check timestamps and only load changed records
    private function loadDoctorDimensionIncremental() { /* ... */ }
    private function loadPatientDimensionIncremental() { /* ... */ }
    private function loadServiceDimensionIncremental() { /* ... */ }
    private function loadFactsIncremental() { /* ... */ }
}
