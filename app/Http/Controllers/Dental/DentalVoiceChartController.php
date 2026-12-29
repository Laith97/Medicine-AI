<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalToothStatus;
use App\Http\Controllers\Controller;
use App\Models\Dental\DentalToothRecord;
use App\Models\User;
use App\Services\Dental\DentalChartPayloadService;
use App\Services\Dental\DentalVoiceChartService;
use App\Support\DentalClinicContext;
use App\Support\WhatsAppLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DentalVoiceChartController extends Controller
{
    public function __construct(
        protected DentalVoiceChartService $voiceService,
        protected DentalChartPayloadService $payloadService
    ) {}

    public function parse(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'audio' => ['nullable', 'file', 'max:25600'],
            'transcript' => ['nullable', 'string', 'max:4000'],
            'language' => ['nullable', 'in:auto,ar,en'],
        ]);

        if (! $request->hasFile('audio') && empty(trim((string) ($validated['transcript'] ?? '')))) {
            return response()->json([
                'success' => false,
                'message' => __('dental.voice.missing_input'),
            ], 422);
        }

        $result = $this->voiceService->transcribeAndExtract(
            $context->clinic,
            $request->file('audio'),
            $validated['transcript'] ?? null,
            $validated['language'] ?? 'auto'
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    public function apply(Request $request, User $patient, DentalClinicContext $context): JsonResponse
    {
        abort_unless($context->canAccessPatient($patient), 403);

        $validated = $request->validate([
            'teeth_actions' => ['nullable', 'array'],
            'teeth_actions.*.tooth_number' => ['required', 'integer', DentalToothRecord::fdiRule()],
            'teeth_actions.*.procedure_id' => ['nullable', 'integer'],
            'teeth_actions.*.procedure_name' => ['nullable', 'string', 'max:160'],
            'teeth_actions.*.price' => ['nullable', 'numeric', 'min:0'],
            'teeth_actions.*.shade' => ['nullable', 'string', 'max:16'],
            'teeth_actions.*.surface' => ['nullable', 'string', 'max:32'],
            'teeth_actions.*.status' => ['nullable', Rule::in(DentalToothStatus::values())],
            'teeth_actions.*.notes' => ['nullable', 'string', 'max:500'],
            'allergies' => ['nullable', 'array'],
            'allergies.*' => ['string', 'max:100'],
            'lab_order_draft' => ['nullable', 'array'],
            'lab_order_draft.tooth_number' => ['nullable', 'integer', DentalToothRecord::fdiRule()],
            'lab_order_draft.material' => ['required_with:lab_order_draft', 'string', 'max:120'],
            'lab_order_draft.shade' => ['nullable', 'string', 'max:32'],
            'lab_order_draft.lab_name' => ['nullable', 'string', 'max:160'],
            'lab_order_draft.lab_whatsapp' => ['nullable', 'string', 'max:40'],
            'lab_order_draft.due_date' => ['nullable', 'date'],
            'lab_order_draft.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $doctor = $context->resolveDoctorForUser(Auth::user());

        $applied = $this->voiceService->applyExtraction(
            $context->clinic,
            $patient,
            $doctor,
            Auth::user(),
            $validated['teeth_actions'] ?? [],
            $validated['allergies'] ?? [],
            $validated['lab_order_draft'] ?? null
        );

        $labOrder = $applied['lab_order'];
        $labPayload = null;
        if ($labOrder) {
            $trackingUrl = $labOrder->tracking_url;
            $labPayload = [
                'id' => $labOrder->id,
                'public_token' => $labOrder->public_token,
                'tracking_url' => $trackingUrl,
                'whatsapp_url' => WhatsAppLink::labOrderShareUrl($labOrder, $context->clinic, $trackingUrl, app()->getLocale()),
                'status' => $labOrder->status,
            ];
        }

        return response()->json([
            'success' => true,
            'applied' => [
                'created_records_count' => $applied['created_records_count'],
                'added_allergies' => $applied['added_allergies'],
                'lab_order' => $labPayload,
            ],
            'state' => $this->payloadService->buildChartPayload(
                $context->clinic,
                $patient->fresh('patientData'),
                $context,
                Auth::user()
            ),
        ]);
    }
}
