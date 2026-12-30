<?php

namespace App\Services\Dental;

use App\Services\OpenAIClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DentalTranscriptionService
{
    public function __construct(protected OpenAIClient $openAIClient) {}

    public function available(): bool
    {
        return ! empty(config('services.openai.key')) || ! empty(config('openai.api_key'));
    }

    public function transcribe(UploadedFile $audioFile, string $language = 'auto'): string
    {
        $dir = storage_path('app/dental-voice');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $ext = strtolower($audioFile->getClientOriginalExtension() ?: 'webm');
        $tempPath = $dir.DIRECTORY_SEPARATOR.Str::uuid().'.'.$ext;
        $audioFile->move($dir, basename($tempPath));

        try {
            $langParam = in_array($language, ['ar', 'en'], true) ? $language : null;
            $text = $this->openAIClient->transcribeAudio($tempPath, $langParam);

            if (is_string($text) && trim($text) !== '') {
                return trim($text);
            }

            $segments = $this->openAIClient->transcribeAndDiarizeWithGPT4o($tempPath, $langParam ?? 'ar');
            if (is_array($segments)) {
                return trim(implode(' ', array_map(fn ($s) => (string) ($s['text'] ?? ''), $segments)));
            }
        } catch (\Throwable $e) {
            Log::warning('Dental voice audio transcription failed', ['error' => $e->getMessage()]);
        } finally {
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }
        }

        return '';
    }
}
