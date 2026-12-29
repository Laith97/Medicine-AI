<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class CodeSuggestionService
{
    protected PythonProcessRunner $pythonRunner;

    public function __construct(?PythonProcessRunner $pythonRunner = null)
    {
        $this->pythonRunner = $pythonRunner ?? new PythonProcessRunner();
    }

    public function suggestCodes(string $clinicalText): array
    {
        // Validate input
        if (empty(trim($clinicalText))) {
            return ['error' => 'Clinical text cannot be empty'];
        }

        if (strlen($clinicalText) > 10000) {
            return ['error' => 'Clinical text too long (max 10000 characters)'];
        }

        $sanitizedText = $this->sanitizeInput($clinicalText);

        if ($sanitizedText === '') {
            return ['error' => 'Clinical text cannot be empty'];
        }

        try {
            return $this->executePythonScript($sanitizedText);
        } catch (\Throwable $e) {
            Log::error('Code suggestion service error', [
                'error' => $e->getMessage(),
                'clinical_text_length' => strlen($clinicalText),
            ]);
            return ['error' => 'Code suggestion service unavailable'];
        }
    }

    private function sanitizeInput(string $input): string
    {
        // Replace control characters (including null bytes and newlines) with spaces
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $input) ?? '';
        $cleaned = preg_replace('/\s+/', ' ', $cleaned) ?? '';

        return trim(substr($cleaned, 0, 5000));
    }

    private function executePythonScript(string $clinicalText): array
    {
        $result = $this->pythonRunner->runJsonScript(
            'code_suggester.py',
            ['clinical_text' => $clinicalText]
        );

        $suggestedIcd10 = is_array($result['suggested_icd10'] ?? null) ? $result['suggested_icd10'] : [];
        $suggestedCpt = is_array($result['suggested_cpt'] ?? null) ? $result['suggested_cpt'] : [];

        return [
            'suggested_icd10' => $suggestedIcd10,
            'suggested_cpt' => $suggestedCpt,
        ];
    }
}
