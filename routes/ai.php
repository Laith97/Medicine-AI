<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\OpenAIController;
use App\Http\Controllers\VoiceAssistantController;
use Illuminate\Support\Facades\Route;

// AI Prescription Suggestion Routes (doctors and their authorized sub-users only)
Route::middleware(['auth', 'role:doctor', 'sub.user.permissions'])->prefix('ai')->name('ai.')->group(function () {

    // Ambient Listening routes for AI-powered consultation recording
    Route::prefix('ambient-listening')->name('ambient-listening.')->group(function () {
        Route::get('/', [VoiceAssistantController::class, 'index'])->name('index');
        Route::get('/training', [VoiceAssistantController::class, 'training'])->name('training');
        Route::get('/performance', [VoiceAssistantController::class, 'performance'])->name('performance');
        Route::get('/history', [VoiceAssistantController::class, 'history'])->name('history');
        Route::get('/recorded-voices', [VoiceAssistantController::class, 'recordedVoices'])->name('recorded-voices');
        Route::get('/{transcription}', [VoiceAssistantController::class, 'show'])->name('show');

        // AJAX routes for jQuery implementation
        Route::post('/start-session', [VoiceAssistantController::class, 'startSession'])->name('start-session');
        Route::post('/stop-session', [VoiceAssistantController::class, 'stopSession'])->name('stop-session');
        Route::post('/handle-transcription', [VoiceAssistantController::class, 'handleTranscription'])->name('handle-transcription');
        Route::post('/process-with-ai', [VoiceAssistantController::class, 'processWithAI'])->name('process-with-ai');
        Route::post('/generate-ai-analysis', [VoiceAssistantController::class, 'generateAIAnalysis'])->name('generate-ai-analysis');
        Route::post('/generate-clinical-doc', [VoiceAssistantController::class, 'generateClinicalDoc'])->name('generate-clinical-doc');
        Route::post('/create-ai-result', [VoiceAssistantController::class, 'createAiAssistantResult'])->name('create-ai-result');
        Route::post('/create-manual-diagnosis', [VoiceAssistantController::class, 'createManualDiagnosis'])->name('create-manual-diagnosis');
        Route::post('/complete-appointment-with-diagnosis', [VoiceAssistantController::class, 'completeAppointmentWithDiagnosis'])->name('complete-appointment-with-diagnosis');
        Route::post('/save-diagnosis-only', [VoiceAssistantController::class, 'saveDiagnosisOnly'])->name('save-diagnosis-only');
        Route::post('/create-new-patient', [VoiceAssistantController::class, 'createNewPatient'])->name('create-new-patient');
        Route::post('/reset-session', [VoiceAssistantController::class, 'resetSession'])->name('reset-session');
        Route::post('/save-diagnosis-and-complete', [VoiceAssistantController::class, 'saveDiagnosisAndComplete'])->name('save-diagnosis-and-complete');
        Route::post('/complete-consultation', [VoiceAssistantController::class, 'completeConsultation'])->name('complete-consultation');
        Route::post('/process-audio-server', [VoiceAssistantController::class, 'processAudioServer'])->name('process-audio-server');
        Route::post('/correct-diarization', [VoiceAssistantController::class, 'correctDiarization'])->name('correct-diarization');
    });

    // AI suggestion route for appointments (prescription suggestions)
    Route::post('/appointments/{appointment}/suggest', [AppointmentController::class, 'aiSuggest'])->name('appointments.suggest');
    if (app()->environment('local')) {
        Route::post('/appointments/test-openai', [AppointmentController::class, 'testOpenAI'])->name('appointments.test-openai');
    }

    // AI Medical Copilot route for comprehensive clinical decision support
    Route::post('/appointments/{appointment}/medical-copilot', [AppointmentController::class, 'aiMedicalCopilot'])->name('appointments.medical-copilot');

    // AI Medical Copilot analysis management
    Route::get('/patients/{patientId}/ai-analyses', [AppointmentController::class, 'getPatientAIAnalyses'])->name('patients.ai-analyses');
    Route::get('/ai-analyses/{analysisId}', [AppointmentController::class, 'showAIAnalysis'])->name('ai-analyses.show');
    Route::post('/appointments/{appointment}/ai-analyses/save', [AppointmentController::class, 'saveAICopilotAnalysis'])->name('appointments.ai-analyses.save');

    // General AI routes that may be used for prescription suggestions
    Route::view('/progress', 'openai-progress')->name('progress');
    Route::post('/create-manual-diagnosis', [VoiceAssistantController::class, 'createManualDiagnosis'])->name('create-manual-diagnosis');
    Route::post('/patient-summary', [OpenAIController::class, 'generatePatientSummary'])->name('patient-summary');

    // AI Documentation Intelligence routes
    Route::prefix('documentation')->name('documentation.')->group(function () {
        Route::post('/generate-from-transcription', [\App\Http\Controllers\AIDocumentationController::class, 'generateFromTranscription'])
            ->name('generate.from.transcription');
        Route::get('/appointment/{appointmentId}', [\App\Http\Controllers\AIDocumentationController::class, 'getDocumentation'])
            ->name('for.appointment');
        Route::post('/{docId}/validate', [\App\Http\Controllers\AIDocumentationController::class, 'validateDocumentation'])
            ->name('validate');
        Route::post('/codes/{codeId}/validate', [\App\Http\Controllers\AIDocumentationController::class, 'validateCode'])->name('code.validate');
        Route::get('/pending-validation', [\App\Http\Controllers\AIDocumentationController::class, 'getPendingValidation'])
            ->name('pending.validation');
        Route::get('/{docId}/export', [\App\Http\Controllers\AIDocumentationController::class, 'export'])->name('export');
    });
});

// Preserve exact route name doctor.appointments.save-quick-data
Route::middleware(['auth', 'role:doctor', 'sub.user.permissions'])
    ->post('/ai/appointments/{appointment}/save-quick-data', [AppointmentController::class, 'saveQuickData'])
    ->name('doctor.appointments.save-quick-data');