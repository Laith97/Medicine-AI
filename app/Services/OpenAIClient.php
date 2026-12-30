<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OpenAIClient
{
    protected $client;

    public function __construct()
    {
        $this->client = Http::timeout(60) // Increase timeout for audio processing
            ->connectTimeout(30) // Separate connection timeout
            ->withOptions([
                'curl' => [
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4, // Force IPv4 to avoid DNS issues
                    CURLOPT_DNS_CACHE_TIMEOUT => 120 // Cache DNS for 2 minutes
                ]
            ])
            ->withHeaders([
                'Authorization' => 'Bearer ' . config('services.openai.key'),
                'OpenAI-Beta' => 'assistants=v2',
                'Content-Type' => 'application/json',
            ])
            ->baseUrl('https://api.openai.com/v1');
    }

    /**
     * Ask a simple prompt (Chat Completions).
     */

     public function postToOpenAI(string $endpoint, array $payload)
{
    return $this->client->post($endpoint, $payload);
}
    public function ask(string $prompt)
    {
        $response = $this->client->post('/chat/completions', [
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a helpful assistant.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.7,
        ]);

        return $response->json('choices.0.message.content');
    }

    /**
     * Transcribe and diarize audio using GPT-4o Audio.
     * Returns structured JSON with speaker segments.
     */
    public function transcribeAndDiarizeWithGPT4o(string $audioPath, ?string $language = 'ar')
    {
        $wavPath = null;
        $activeAudioPath = $audioPath;

        try {
            $extension = strtolower((string) pathinfo($audioPath, PATHINFO_EXTENSION));

            // gpt-4o-audio-preview is very specific about formats. webm is often problematic.
            // Convert to wav if it's not already wav or mp3
            if (!in_array($extension, ['wav', 'mp3'], true)) {
                Log::info('GPT-4o Audio: Converting audio to wav for compatibility', ['extension' => $extension]);
                $wavPath = dirname($audioPath) . DIRECTORY_SEPARATOR . pathinfo($audioPath, PATHINFO_FILENAME) . '_converted.wav';

                try {
                    $ffmpeg = (string) config('services.ffmpeg.binary', 'ffmpeg');
                    $timeout = max(5, (int) config('services.ffmpeg.timeout', 60));

                    $process = new \Symfony\Component\Process\Process(
                        [$ffmpeg, '-y', '-i', $audioPath, '-ar', '16000', '-ac', '1', '-c:a', 'pcm_s16le', $wavPath],
                        null,
                        null,
                        null,
                        $timeout
                    );
                    $process->run();

                    if ($process->isSuccessful() && file_exists($wavPath) && filesize($wavPath) > 0) {
                        $activeAudioPath = $wavPath;
                        $extension = 'wav';
                        Log::info('GPT-4o Audio: Conversion successful');
                    } else {
                        Log::error('GPT-4o Audio: Conversion failed', [
                            'return_code' => $process->getExitCode(),
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::error('GPT-4o Audio: Conversion exception', ['error' => $e->getMessage()]);
                }
            }

            if (!in_array($extension, ['wav', 'mp3'], true)) {
                Log::error('GPT-4o Audio: Unsupported audio format for GPT-4o audio input');
                return null;
            }

            $audioContents = @file_get_contents($activeAudioPath);
            if ($audioContents === false) {
                Log::error('GPT-4o Audio: Failed to read audio file');
                return null;
            }

            $audioData = base64_encode($audioContents);
            $format = $extension;

            $response = $this->client->post('/chat/completions', [
                'model' => 'gpt-4o-audio-preview',
                'modalities' => ['text'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a medical transcription assistant. Listen to the audio and:
1. Transcribe accurately in ' . ($language === 'ar' ? 'Arabic' : 'the detected language') . '
2. Identify different speakers (Speaker 1, Speaker 2, etc.)
3. Return ONLY a JSON array with this EXACT format:
[{"speaker_tag": 1, "text": "first sentence", "start_time": 0.0}, {"speaker_tag": 2, "text": "second sentence", "start_time": 2.5}]

IMPORTANT: Return ONLY the JSON array, no other text.'
                    ],
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'input_audio',
                                'input_audio' => [
                                    'data' => $audioData,
                                    'format' => $format
                                ]
                            ],
                            [
                                'type' => 'text',
                                'text' => 'Transcribe this audio with speaker diarization. Return JSON array only.'
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');

                // Try to parse as JSON array
                $decoded = json_decode($content, true);

                if (is_array($decoded) && count($decoded) > 0) {
                    // Check if it's already formatted segments
                    if (isset($decoded[0]['speaker_tag']) || isset($decoded[0]['text'])) {
                        Log::info('GPT-4o Audio: Transcription successful', ['segment_count' => count($decoded)]);
                        return $decoded;
                    }
                }

                // If not JSON or wrong format, treat as plain text and create a single segment
                Log::info('GPT-4o Audio: Plain text transcription, creating single segment', ['length' => strlen((string) $content)]);
                return [[
                    'speaker_tag' => 1,
                    'text' => $content,
                    'start_time' => 0.0
                ]];
            }

            Log::error('OpenAI GPT-4o Audio API error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return null;
        } catch (\Throwable $e) {
            Log::error('OpenAI GPT-4o Audio exception', ['error' => $e->getMessage()]);
            return null;
        } finally {
            if ($wavPath !== null && file_exists($wavPath)) {
                @unlink($wavPath);
            }
        }
    }

    /**
     * Transcribe audio using Whisper-1.
     */
    public function transcribeAudio(string $audioPath, string $language = null)
    {
        try {
            $params = [
                'model' => 'whisper-1',
                'response_format' => 'text'
            ];
            
            if ($language) {
                $params['language'] = $language;
            }

            $response = Http::timeout(60)
                ->connectTimeout(15)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . config('services.openai.key')
                ])
                ->attach('file', file_get_contents($audioPath), basename($audioPath))
                ->post('https://api.openai.com/v1/audio/transcriptions', $params);

            if ($response->successful()) {
                return trim($response->body());
            }

            Log::error('OpenAI Whisper API error', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error('OpenAI Whisper exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Upload file to OpenAI using /v1/uploads (newer method).
     */
    public function uploadFile(UploadedFile $file)
    {
        $jsonlFilePath = null;
        $handle = null;

        try {
            // Step 1: Get the file path
            $filePath = $file->getRealPath();
            
            // Step 2: Read the file and prepare the data in prompt-completion format
            $names = file($filePath, FILE_IGNORE_NEW_LINES);  // Read file lines into an array
            
            // Step 3: Convert names into prompt-completion format
            $jsonlData = [];
            foreach ($names as $name) {
                $jsonlData[] = json_encode([
                    'prompt' => "Who is $name?", 
                    'completion' => $name
                ]);
            }
            
            // Step 4: Create a unique temporary .jsonl file to avoid race conditions
            $jsonlFilePath = storage_path('app/temp_file_' . Str::uuid()->toString() . '.jsonl');
            file_put_contents($jsonlFilePath, implode("\n", $jsonlData));
    
            // Step 5: Upload the .jsonl file to OpenAI for fine-tuning
            $handle = fopen($jsonlFilePath, 'r');
            $response = Http::timeout(60)
                ->connectTimeout(15)
                ->withToken(config('services.openai.key'))
                ->attach('file', $handle, 'fine_tuning_data.jsonl')
                ->post('https://api.openai.com/v1/files', [
                    'purpose' => 'fine-tune',
                ]);
    
            // Step 6: Handle the API response
            if ($response->successful()) {
                return $response->json('id');
            } else {
                Log::error('OpenAI Upload Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'error' => 'Upload failed',
                    'status' => $response->status(),
                ], $response->status());
            }
    
        } catch (\Exception $e) {
            Log::error('Upload Exception', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'File upload failed.'], 500);
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if ($jsonlFilePath && file_exists($jsonlFilePath)) {
                @unlink($jsonlFilePath);
            }
        }
    }
    
    
    
    
    

    /**
     * Create a new assistant thread with the prompt message.
     */
    public function createThreadWithMessage(string $prompt, array $fileIds = [])
    {
        try {
            $message = [
                'role' => 'user',
                'content' => $prompt,
            ];

            // Assistants v2 requires `attachments` instead of deprecated v1 `file_ids`
            if (!empty($fileIds)) {
                $message['attachments'] = array_map(
                    fn ($id) => ['file_id' => $id, 'tools' => [['type' => 'file_search']]],
                    array_values($fileIds)
                );
            }

            $response = $this->client->post('/threads', [
                'messages' => [$message],
            ]);
    
            if ($response->successful()) {
                return $response->json('id');
            } else {
                Log::error('OpenAI create thread error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                
                return response()->json([
                    'error' => 'Upload failed',
                    'status' => $response->status(),
                ], $response->status());
            }
            
        } catch (\Exception $e) {
            Log::error('Create thread exception', ['error' => $e->getMessage()]);
            return null;
        }
    }
    

    /**
     * Start a run with assistant and thread (Assistants v2).
     */
    public function startRun(string $threadId, array $fileIds = [])
    {
        try {
            $assistantId = config('services.openai.assistant_id');
            if (empty($assistantId)) {
                Log::error('OpenAI assistant_id is not configured');
                return null;
            }

            $data = [
                'assistant_id' => $assistantId,
                'instructions' => 'Analyze the uploaded file and the prompt.',
            ];
    
            $response = $this->client->post("/threads/{$threadId}/runs", $data);
    
            if ($response->successful()) {
                return $response->json();
            } else {
                Log::error('Start run failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Start run exception', ['error' => $e->getMessage()]);
            return null;
        }
    }
    
    
}
