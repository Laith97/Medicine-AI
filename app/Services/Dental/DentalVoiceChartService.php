<?php

namespace App\Services\Dental;

use App\Enums\Dental\DentalLabOrderStatus;
use App\Enums\Dental\DentalToothStatus;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\User;
use App\Services\OpenAIClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use OpenAI\Laravel\Facades\OpenAI;

class DentalVoiceChartService
{
    public function __construct(
        protected DentalTreatmentPlanService $planService,
        protected OpenAIClient $openAIClient,
        protected DentalVoiceFallbackParser $fallbackParser
    ) {}

    /**
     * Transcribe audio (optional) and parse dental findings into a strict JSON schema.
     *
     * @return array{transcript:string, teeth_actions:array, allergies:array, lab_order_draft:?array, used_fallback:bool}
     */
    public function transcribeAndExtract(
        Hospital $clinic,
        ?UploadedFile $audioFile,
        ?string $transcriptText,
        string $language = 'auto'
    ): array {
        $transcript = trim((string) $transcriptText);

        if ($audioFile !== null) {
            $transcribed = $this->transcribeAudioFile($audioFile, $language);
            if ($transcribed !== '') {
                $transcript = $transcript !== '' ? ($transcript."\n".$transcribed) : $transcribed;
            }
        }

        if ($transcript === '') {
            return [
                'transcript' => '',
                'teeth_actions' => [],
                'allergies' => [],
                'lab_order_draft' => null,
                'used_fallback' => true,
            ];
        }

        $procedures = DentalProcedure::forClinic($clinic)->active()->orderBy('sort_order')->get();
        $usedFallback = false;
        $parsed = null;

        if (! empty(config('services.openai.key')) || ! empty(config('openai.api_key'))) {
            $parsed = $this->extractWithOpenAI($transcript, $procedures);
        }

        if ($parsed === null) {
            $usedFallback = true;
            $parsed = $this->fallbackParser->parse($transcript, $procedures);
        }

        $normalized = $this->normalizeExtraction($parsed, $procedures);

        return [
            'transcript' => $transcript,
            'teeth_actions' => $normalized['teeth_actions'],
            'allergies' => $normalized['allergies'],
            'lab_order_draft' => $normalized['lab_order_draft'],
            'used_fallback' => $usedFallback,
        ];
    }

    /**
     * Atomically apply reviewed AI findings to chart, treatment plan, allergies, and optional lab order.
     */
    public function applyExtraction(
        Hospital $clinic,
        User $patient,
        ?Doctor $doctor,
        ?User $actingUser,
        array $teethActions,
        array $allergies = [],
        ?array $labOrderDraft = null
    ): array {
        return DB::transaction(function () use ($clinic, $patient, $doctor, $actingUser, $teethActions, $allergies, $labOrderDraft) {
            $chart = $this->planService->getOrCreateChart($clinic, $patient, $actingUser?->id);
            $plan = $this->planService->getOrCreateActivePlan($clinic, $patient, $doctor);

            $createdRecords = [];
            foreach ($teethActions as $action) {
                $tooth = (int) ($action['tooth_number'] ?? 0);
                if (! DentalToothRecord::isValidFdiTooth($tooth)) {
                    continue;
                }

                $procedure = null;
                if (! empty($action['procedure_id'])) {
                    $procedure = DentalProcedure::forClinic($clinic)->find((int) $action['procedure_id']);
                }

                $status = in_array($action['status'] ?? DentalToothStatus::Planned->value, DentalToothStatus::values(), true)
                    ? $action['status']
                    : DentalToothStatus::Planned->value;

                $price = isset($action['price']) && is_numeric($action['price'])
                    ? max(0, round((float) $action['price'], 2))
                    : (float) ($procedure?->default_price ?? 0);

                $createdRecords[] = DentalToothRecord::create([
                    'hospital_id' => $clinic->id,
                    'dental_chart_id' => $chart->id,
                    'treatment_plan_id' => $plan->id,
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor?->id,
                    'tooth_number' => $tooth,
                    'surface' => ! empty($action['surface']) ? strtoupper(substr((string) $action['surface'], 0, 12)) : null,
                    'procedure_id' => $procedure?->id,
                    'procedure_name_snapshot' => $procedure?->localizedName() ?? (string) ($action['procedure_name'] ?? 'Procedure'),
                    'status' => $status,
                    'price' => $price,
                    'shade' => ! empty($action['shade']) ? strtoupper(substr((string) $action['shade'], 0, 10)) : null,
                    'notes' => ! empty($action['notes']) ? trim((string) $action['notes']) : null,
                    'completed_at' => $status === DentalToothStatus::Completed->value ? now() : null,
                ]);
            }

            $plan = $this->planService->reconcileLedgerForPlan($plan);

            $addedAllergies = [];
            $cleanAllergies = array_values(array_filter(array_map(fn ($a) => trim((string) $a), $allergies)));
            if (! empty($cleanAllergies)) {
                $patientData = PatientData::where('assigned_patient_id', $patient->id)->latest('id')->first();
                if (! $patientData) {
                    $patientData = PatientData::create([
                        'name' => $patient->name,
                        'age' => $patient->age ?? 0,
                        'gender' => $patient->gender ?? 'other',
                        'user_id' => $actingUser?->id ?? $patient->id,
                        'assigned_patient_id' => $patient->id,
                        'allergies' => [],
                    ]);
                }

                $existing = is_array($patientData->allergies) ? $patientData->allergies : [];
                $existingLower = array_map(fn ($x) => mb_strtolower(trim((string) $x)), $existing);

                foreach ($cleanAllergies as $allergy) {
                    if (! in_array(mb_strtolower($allergy), $existingLower, true)) {
                        $existing[] = $allergy;
                        $existingLower[] = mb_strtolower($allergy);
                        $addedAllergies[] = $allergy;
                    }
                }

                $patientData->allergies = array_values($existing);
                $patientData->save();
            }

            $createdLabOrder = null;
            if (! empty($labOrderDraft) && ! empty($labOrderDraft['material'])) {
                $toothNum = isset($labOrderDraft['tooth_number']) && DentalToothRecord::isValidFdiTooth((int) $labOrderDraft['tooth_number'])
                    ? (int) $labOrderDraft['tooth_number']
                    : null;

                $matchingRecord = $toothNum !== null
                    ? collect($createdRecords)->first(fn (DentalToothRecord $r) => (int) $r->tooth_number === $toothNum)
                    : null;

                $createdLabOrder = DentalLabOrder::create([
                    'hospital_id' => $clinic->id,
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor?->id,
                    'tooth_record_id' => $matchingRecord?->id,
                    'tooth_number' => $toothNum,
                    'material' => trim((string) $labOrderDraft['material']),
                    'shade' => ! empty($labOrderDraft['shade']) ? strtoupper(trim((string) $labOrderDraft['shade'])) : null,
                    'lab_name' => trim((string) ($labOrderDraft['lab_name'] ?? 'Partner Dental Lab')),
                    'lab_whatsapp' => ! empty($labOrderDraft['lab_whatsapp']) ? trim((string) $labOrderDraft['lab_whatsapp']) : null,
                    'due_date' => ! empty($labOrderDraft['due_date']) ? $labOrderDraft['due_date'] : now()->addDays(5)->toDateString(),
                    'status' => DentalLabOrderStatus::Sent->value,
                    'notes' => ! empty($labOrderDraft['notes']) ? trim((string) $labOrderDraft['notes']) : null,
                ]);
            }

            return [
                'created_records_count' => count($createdRecords),
                'plan' => $plan,
                'added_allergies' => $addedAllergies,
                'lab_order' => $createdLabOrder,
            ];
        });
    }

    private function transcribeAudioFile(UploadedFile $audioFile, string $language): string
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

    private function extractWithOpenAI(string $transcript, $procedures): ?array
    {
        try {
            $catalog = $procedures->map(fn (DentalProcedure $p) => [
                'id' => $p->id,
                'name_en' => $p->name_en,
                'name_ar' => $p->name_ar,
                'default_price' => (float) $p->default_price,
            ])->values()->all();

            $systemPrompt = "You are a bilingual (Arabic & English) dental charting AI assistant.\n".
                "Extract structured dental actions from the dentist's dictation.\n".
                "Available clinic procedures (match procedure_id when possible):\n".
                json_encode($catalog, JSON_UNESCAPED_UNICODE)."\n\n".
                "Return ONLY valid JSON with this exact schema:\n".
                "{\n".
                "  \"teeth_actions\": [{\"tooth_number\": 21, \"procedure_id\": 4, \"procedure_name\": \"Zirconia Crown\", \"price\": 350, \"shade\": \"A2\", \"surface\": null, \"status\": \"planned\", \"notes\": \"\"}],\n".
                "  \"allergies\": [\"Penicillin\"],\n".
                "  \"lab_order_draft\": {\"tooth_number\": 21, \"material\": \"Zirconia\", \"shade\": \"A2\", \"notes\": \"\"}\n".
                "}\n".
                'Use FDI notation (11-48 adult, 51-85 deciduous). Set lab_order_draft to null if no lab restoration (crown, veneer, bridge, implant, denture) is mentioned.';

            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o',
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $transcript],
                ],
                'max_tokens' => 900,
            ]);

            $content = (string) ($response['choices'][0]['message']['content'] ?? '');
            $decoded = json_decode($content, true);

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable $e) {
            Log::warning('Dental voice OpenAI extraction failed, using fallback parser', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function normalizeExtraction(array $raw, $procedures): array
    {
        $validProcedureIds = $procedures->keyBy('id');
        $actions = [];

        foreach (($raw['teeth_actions'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $tooth = (int) ($item['tooth_number'] ?? 0);
            if (! DentalToothRecord::isValidFdiTooth($tooth)) {
                continue;
            }

            $procId = isset($item['procedure_id']) && $validProcedureIds->has((int) $item['procedure_id'])
                ? (int) $item['procedure_id']
                : null;
            $proc = $procId ? $validProcedureIds->get($procId) : null;

            $actions[] = [
                'tooth_number' => $tooth,
                'procedure_id' => $procId,
                'procedure_name' => $proc ? $proc->localizedName() : (string) ($item['procedure_name'] ?? 'Procedure'),
                'price' => isset($item['price']) && is_numeric($item['price'])
                    ? round(max(0, (float) $item['price']), 2)
                    : (float) ($proc?->default_price ?? 0),
                'shade' => ! empty($item['shade']) ? strtoupper((string) $item['shade']) : null,
                'surface' => ! empty($item['surface']) ? strtoupper((string) $item['surface']) : null,
                'status' => in_array($item['status'] ?? DentalToothStatus::Planned->value, DentalToothStatus::values(), true)
                    ? $item['status']
                    : DentalToothStatus::Planned->value,
                'notes' => (string) ($item['notes'] ?? ''),
            ];
        }

        $allergies = array_values(array_unique(array_filter(array_map(
            fn ($a) => trim((string) $a),
            is_array($raw['allergies'] ?? null) ? $raw['allergies'] : []
        ))));

        $labDraft = null;
        if (is_array($raw['lab_order_draft'] ?? null) && ! empty($raw['lab_order_draft']['material'])) {
            $draft = $raw['lab_order_draft'];
            $draftTooth = isset($draft['tooth_number']) && DentalToothRecord::isValidFdiTooth((int) $draft['tooth_number'])
                ? (int) $draft['tooth_number']
                : null;
            $labDraft = [
                'tooth_number' => $draftTooth,
                'material' => trim((string) $draft['material']),
                'shade' => ! empty($draft['shade']) ? strtoupper(trim((string) $draft['shade'])) : null,
                'notes' => (string) ($draft['notes'] ?? ''),
            ];
        }

        return [
            'teeth_actions' => $actions,
            'allergies' => $allergies,
            'lab_order_draft' => $labDraft,
        ];
    }
}
