<?php

namespace App\Services\Dental;

use App\Models\Dental\DentalMedicalHistory;
use App\Models\PatientData;
use App\Models\User;
use App\Support\DentalClinicContext;

class DentalIntakeService
{
    public const AUTO_ALLERGY_LABELS = [
        'penicillin_allergy' => 'Penicillin',
        'latex_allergy' => 'Latex',
        'local_anesthesia_reaction' => 'Local Anesthesia',
    ];

    /**
     * Sync structured medical red-flag allergies and medications into legacy PatientData
     * so chart alerts and DrugInteractionService safety checks stay accurate.
     */
    public function syncPatientData(
        User $patient,
        array $conditions,
        ?string $allergiesText,
        ?string $currentMedications,
        ?int $authorId = null
    ): PatientData {
        $allergies = DentalClinicContext::parseAllergies($allergiesText);
        foreach (self::AUTO_ALLERGY_LABELS as $flagKey => $label) {
            if (in_array($flagKey, $conditions, true)) {
                $allergies[] = $label;
            }
        }
        $allergies = array_values(array_unique(array_filter($allergies)));

        $patientData = PatientData::where('assigned_patient_id', $patient->id)->latest('id')->first();
        if (! $patientData) {
            $patientData = new PatientData([
                'user_id' => $authorId,
                'assigned_patient_id' => $patient->id,
            ]);
        }

        $patientData->fill([
            'name' => $patient->name,
            'age' => $patient->age ?? 0,
            'gender' => $patient->gender ?? 'other',
            'allergies' => $allergies,
            'medication_history' => $currentMedications ?? $patientData->medication_history,
        ])->save();

        return $patientData;
    }

    public function saveHistory(
        DentalMedicalHistory $history,
        array $validated,
        ?User $reviewer = null,
        bool $markReviewed = true,
        ?string $submittedIp = null
    ): DentalMedicalHistory {
        $conditions = array_values(array_unique($validated['conditions'] ?? []));

        $history->fill([
            'conditions' => $conditions,
            'allergies_text' => $validated['allergies_text'] ?? null,
            'current_medications' => $validated['current_medications'] ?? null,
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
            'physician_name' => $validated['physician_name'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($markReviewed) {
            $history->reviewed_at = now();
            $history->reviewed_by = $reviewer?->id;
        } else {
            $history->intake_submitted_at = now();
            $history->intake_submitted_ip = $submittedIp;
        }

        $history->save();

        if ($history->patient) {
            $this->syncPatientData(
                $history->patient,
                $conditions,
                $validated['allergies_text'] ?? null,
                $validated['current_medications'] ?? null,
                $reviewer?->id
            );
        }

        return $history->fresh();
    }
}
