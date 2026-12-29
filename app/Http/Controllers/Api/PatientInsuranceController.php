<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\PatientData;
use App\Models\PatientInsurance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PatientInsuranceController extends Controller
{
    /**
     * Display a listing of the accessible patients' insurance records.
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $query = PatientInsurance::with('insuranceProvider');

            if ($request->filled('patient_id')) {
                $patientData = PatientData::with(['user', 'assignedPatient.primaryDoctor'])
                    ->find($request->patient_id);

                if (!$patientData) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Patient record not found',
                    ], 404);
                }

                if (!$this->canAccessPatientData($user, $patientData)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized access to patient insurance records',
                    ], 403);
                }

                $query->where('patient_id', $patientData->id);
            } elseif (!$user->isAdmin()) {
                $query->whereIn('patient_id', $this->accessiblePatientDataIds($user));
            }

            $insurances = $query->get();

            return response()->json([
                'success' => true,
                'data' => $insurances
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load insurance records'
            ], 500);
        }
    }

    /**
     * Store a newly created insurance record.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'patient_id' => 'required|integer|exists:patient_data,id',
            'insurance_provider_id' => 'required|exists:insurance_providers,id',
            'policy_number' => 'required|string|max:255',
            'group_number' => 'nullable|string|max:255',
            'member_id' => 'required|string|max:255',
            'subscriber_id' => 'nullable|string|max:255',
            'relationship_to_subscriber' => 'nullable|in:self,spouse,child,parent,other',
            'effective_date' => 'required|date',
            'expiration_date' => 'required|date|after:effective_date',
            'insurance_card' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120', // 5MB max
            'notes' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $patientData = PatientData::with(['user', 'assignedPatient.primaryDoctor'])
            ->findOrFail($request->patient_id);

        if (!$this->canAccessPatientData($request->user(), $patientData)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to patient record',
            ], 403);
        }

        try {
            $data = $request->only([
                'insurance_provider_id',
                'policy_number',
                'group_number',
                'member_id',
                'effective_date',
                'expiration_date',
                'notes'
            ]);

            $data['patient_id'] = $patientData->id;
            $data['subscriber_id'] = $request->input('subscriber_id', $request->input('member_id'));
            $data['relationship_to_subscriber'] = $request->input('relationship_to_subscriber', 'self');

            // Store insurance cards on private local disk with UUID filename
            if ($request->hasFile('insurance_card')) {
                $file = $request->file('insurance_card');
                $filename = Str::uuid()->toString() . '.' . $file->extension();
                $path = $file->storeAs('insurance_cards', $filename, 'local');
                $data['card_path'] = $path;
            }

            $insurance = PatientInsurance::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Insurance record created successfully',
                'insurance' => $insurance->load('insuranceProvider')
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create insurance record'
            ], 500);
        }
    }

    /**
     * Display the specified insurance record.
     */
    public function show(Request $request, PatientInsurance $insurance)
    {
        $insurance->load(['patient.user', 'patient.assignedPatient.primaryDoctor']);
        if (!$insurance->patient || !$this->canAccessPatientData($request->user(), $insurance->patient)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to insurance record',
            ], 403);
        }

        try {
            return response()->json([
                'success' => true,
                'insurance' => $insurance->load('insuranceProvider')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load insurance record'
            ], 500);
        }
    }

    /**
     * Update the specified insurance record.
     */
    public function update(Request $request, PatientInsurance $insurance)
    {
        $insurance->load(['patient.user', 'patient.assignedPatient.primaryDoctor']);
        if (!$insurance->patient || !$this->canAccessPatientData($request->user(), $insurance->patient)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to insurance record',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'insurance_provider_id' => 'required|exists:insurance_providers,id',
            'policy_number' => 'required|string|max:255',
            'group_number' => 'nullable|string|max:255',
            'member_id' => 'required|string|max:255',
            'effective_date' => 'required|date',
            'expiration_date' => 'required|date|after:effective_date',
            'insurance_card' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120', // 5MB max
            'notes' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->only([
                'insurance_provider_id',
                'policy_number',
                'group_number',
                'member_id',
                'effective_date',
                'expiration_date',
                'notes'
            ]);

            if ($request->hasFile('insurance_card')) {
                if ($insurance->card_path) {
                    if (Storage::disk('local')->exists($insurance->card_path)) {
                        Storage::disk('local')->delete($insurance->card_path);
                    }
                    if (Storage::disk('public')->exists($insurance->card_path)) {
                        Storage::disk('public')->delete($insurance->card_path);
                    }
                }

                $file = $request->file('insurance_card');
                $filename = Str::uuid()->toString() . '.' . $file->extension();
                $path = $file->storeAs('insurance_cards', $filename, 'local');
                $data['card_path'] = $path;
            }

            $insurance->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Insurance record updated successfully',
                'insurance' => $insurance->load('insuranceProvider')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update insurance record'
            ], 500);
        }
    }

    /**
     * Remove the specified insurance record.
     */
    public function destroy(Request $request, PatientInsurance $insurance)
    {
        $insurance->load(['patient.user', 'patient.assignedPatient.primaryDoctor']);
        if (!$insurance->patient || !$this->canAccessPatientData($request->user(), $insurance->patient)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to insurance record',
            ], 403);
        }

        try {
            if ($insurance->card_path) {
                if (Storage::disk('local')->exists($insurance->card_path)) {
                    Storage::disk('local')->delete($insurance->card_path);
                }
                if (Storage::disk('public')->exists($insurance->card_path)) {
                    Storage::disk('public')->delete($insurance->card_path);
                }
            }

            $insurance->delete();

            return response()->json([
                'success' => true,
                'message' => 'Insurance record deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete insurance record'
            ], 500);
        }
    }

    private function canAccessPatientData(User $user, PatientData $patientData): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id ?? $user->id;
        $effectiveDoctor = $user->getEffectiveDoctor();

        if ($user->isHospitalAdmin() && $user->hospital_id) {
            return (int) $patientData->user?->hospital_id === (int) $user->hospital_id
                || (int) $patientData->assignedPatient?->hospital_id === (int) $user->hospital_id
                || (int) $patientData->assignedPatient?->primaryDoctor?->hospital_id === (int) $user->hospital_id;
        }

        if ($effectiveDoctor || $user->isDoctor()) {
            if ((int) $patientData->user_id === (int) $effectiveDoctorUserId) {
                return true;
            }
            if ($patientData->assigned_patient_id) {
                if ((int) $patientData->assignedPatient?->primary_doctor_id === (int) $effectiveDoctorUserId) {
                    return true;
                }
                if ($effectiveDoctor && Appointment::where('patient_id', $patientData->assigned_patient_id)->where('doctor_id', $effectiveDoctor->id)->exists()) {
                    return true;
                }
            }
        }

        return false;
    }

    private function accessiblePatientDataIds(User $user)
    {
        $effectiveDoctorUserId = $user->getEffectiveDoctorUser()?->id ?? $user->id;
        $effectiveDoctor = $user->getEffectiveDoctor();

        if ($user->isHospitalAdmin() && $user->hospital_id) {
            $hospitalId = (int) $user->hospital_id;
            return PatientData::where(function ($q) use ($hospitalId) {
                $q->whereHas('user', fn ($uq) => $uq->where('hospital_id', $hospitalId))
                  ->orWhereHas('assignedPatient', fn ($pq) => $pq->where('hospital_id', $hospitalId))
                  ->orWhereHas('assignedPatient.primaryDoctor', fn ($dq) => $dq->where('hospital_id', $hospitalId));
            })->pluck('id');
        }

        if ($effectiveDoctor || $user->isDoctor()) {
            return PatientData::where(function ($q) use ($effectiveDoctorUserId, $effectiveDoctor) {
                $q->where('user_id', $effectiveDoctorUserId)
                  ->orWhereHas('assignedPatient', fn ($pq) => $pq->where('primary_doctor_id', $effectiveDoctorUserId));
                if ($effectiveDoctor) {
                    $patientIds = Appointment::where('doctor_id', $effectiveDoctor->id)->pluck('patient_id');
                    if ($patientIds->isNotEmpty()) {
                        $q->orWhereIn('assigned_patient_id', $patientIds);
                    }
                }
            })->pluck('id');
        }

        return collect();
    }
}
