<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Services\RiskCalculationEngine;

class ProcessClinicalDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 300];
    public int $timeout = 300; // 5 minutes timeout
    public bool $deleteWhenMissingModels = true;

    protected $patient;

    /**
     * Create a new job instance.
     *
     * @param User $patient
     */
    public function __construct(User $patient)
    {
        $this->patient = $patient;
    }

    /**
     * Execute the job.
     *
     * @param RiskCalculationEngine $engine
     * @return void
     */
    public function handle(RiskCalculationEngine $engine)
    {
        \Log::info('Processing clinical data for patient', [
            'patient_id' => $this->patient->id,
        ]);
        $engine->processPatientData($this->patient);
    }

    /**
     * Handle a job failure.
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception)
    {
        \Log::error('ProcessClinicalDataJob failed', [
            'patient_id' => $this->patient->id ?? null,
            'exception' => $exception->getMessage(),
        ]);
    }
}