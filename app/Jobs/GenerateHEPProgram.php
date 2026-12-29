<?php

namespace App\Jobs;

use App\Models\Diagnosis;
use App\Models\User;
use App\Notifications\HEPProgramGenerated;
use App\Services\HEPGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateHEPProgram implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 300];
    public int $timeout = 180;
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public Diagnosis $diagnosis,
        public User $patient,
        public User $doctor,
        public array $additionalContext = []
    ) {
    }

    public function handle(HEPGenerator $hepGenerator): void
    {
        $program = $hepGenerator->generateProgram(
            $this->diagnosis,
            $this->patient,
            $this->doctor,
            $this->additionalContext
        );

        Log::info('HEP program generated in background', [
            'program_id' => $program->id,
            'diagnosis_id' => $this->diagnosis->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
        ]);

        if (class_exists(HEPProgramGenerated::class)) {
            try {
                $this->doctor->notify(new HEPProgramGenerated($program, 'completed'));
            } catch (\Throwable $e) {
                Log::warning('Failed to notify doctor of completed HEP program generation', [
                    'program_id' => $program->id,
                    'doctor_id' => $this->doctor->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Background HEP program generation failed', [
            'diagnosis_id' => $this->diagnosis->id ?? null,
            'patient_id' => $this->patient->id ?? null,
            'doctor_id' => $this->doctor->id ?? null,
            'error' => $exception->getMessage(),
        ]);

        if (class_exists(HEPProgramGenerated::class)) {
            try {
                $this->doctor->notify(new HEPProgramGenerated(null, 'failed', $exception->getMessage()));
            } catch (\Throwable $e) {
                Log::warning('Failed to notify doctor of failed HEP program generation', [
                    'doctor_id' => $this->doctor->id ?? null,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
