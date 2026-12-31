<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalSpecialtySlug;
use App\Enums\Dental\DentalStaffRole;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Dental\DentalConsentForm;
use App\Models\Dental\DentalExpense;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalInsuranceClaim;
use App\Models\Dental\DentalInventoryItem;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalMedicalHistory;
use App\Models\Dental\DentalPatientMedia;
use App\Models\Dental\DentalPerioChart;
use App\Models\Dental\DentalSpecialtySheet;
use App\Models\Dental\DentalSterilizationLog;
use App\Models\Dental\DentalToothRecord;
use App\Models\Dental\DentalTreatmentPlan;
use App\Models\Diagnosis;
use App\Models\Doctor;
use App\Models\DoctorNote;
use App\Models\PatientData;
use App\Models\Prescription;
use App\Models\Specialty;
use App\Models\User;
use App\Support\DentalClinicContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DentalStaffController extends Controller
{
    public function index(Request $request, DentalClinicContext $context)
    {
        $staff = $this->staffQuery($context)
            ->with(['doctor.specialty'])
            ->orderBy('name')
            ->get();

        $roles = DentalStaffRole::staffCreatableValues();

        return view('dental.staff.index', compact('staff', 'roles'));
    }

    public function store(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
            'sub_user_role' => ['nullable', Rule::in(DentalStaffRole::staffCreatableValues())],
            'license_number' => ['nullable', 'string', 'max:100', 'unique:doctors,license_number'],
            'specialty_id' => ['nullable', 'integer', 'exists:specialties,id'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $parentUserId = $this->ownerDoctorUserId($context, $request->user());
        abort_if(! $parentUserId, 403, 'No clinic doctor profile available.');

        $role = $validated['sub_user_role'] ?? DentalStaffRole::Receptionist->value;

        DB::transaction(function () use ($validated, $parentUserId, $role, $context) {
            $staff = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'role' => 'doctor',
                'parent_user_id' => $parentUserId,
                'sub_user_role' => $role,
                'is_sub_user' => true,
                'hospital_id' => $context->clinicId(),
                'email_verified_at' => now(),
            ]);

            // is_active is intentionally not mass-assignable on User.
            $staff->is_active = true;
            $staff->save();

            if (DentalStaffRole::isProvider($role)) {
                $this->ensureDoctorProfile(
                    $staff,
                    $context,
                    $validated['license_number'] ?? null,
                    isset($validated['specialty_id']) ? (int) $validated['specialty_id'] : null,
                    isset($validated['commission_rate']) ? round((float) $validated['commission_rate'], 2) : 0.0
                );
            }
        });

        return back()->with('dental_success', __('dental.staff.created'));
    }

    public function update(Request $request, User $staff, DentalClinicContext $context): RedirectResponse
    {
        $this->authorizeStaff($staff, $context);
        $existingDoctor = $staff->doctor;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
            'sub_user_role' => ['nullable', Rule::in(DentalStaffRole::staffCreatableValues())],
            'license_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('doctors', 'license_number')->ignore($existingDoctor?->id),
            ],
            'specialty_id' => ['nullable', 'integer', 'exists:specialties,id'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $role = $validated['sub_user_role'] ?? ($staff->sub_user_role ?: DentalStaffRole::Receptionist->value);

        $staff->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'sub_user_role' => $role,
        ]);

        $passwordChanged = ! empty($validated['password']);

        if ($passwordChanged) {
            $staff->password = $validated['password'];
        }

        DB::transaction(function () use ($staff, $role, $context, $validated, $existingDoctor) {
            $staff->save();

            if (DentalStaffRole::isProvider($role)) {
                if ($existingDoctor) {
                    $updateData = [
                        'phone' => $staff->phone,
                        'is_active' => (bool) $staff->is_active,
                    ];
                    if (array_key_exists('license_number', $validated) && trim((string) $validated['license_number']) !== '') {
                        $updateData['license_number'] = trim((string) $validated['license_number']);
                    }
                    if (! empty($validated['specialty_id'])) {
                        $updateData['specialty_id'] = (int) $validated['specialty_id'];
                    }
                    if (array_key_exists('commission_rate', $validated)) {
                        $updateData['dental_commission_rate'] = round((float) ($validated['commission_rate'] ?? 0), 2);
                    }
                    $existingDoctor->update($updateData);
                } else {
                    $this->ensureDoctorProfile(
                        $staff,
                        $context,
                        $validated['license_number'] ?? null,
                        isset($validated['specialty_id']) ? (int) $validated['specialty_id'] : null,
                        isset($validated['commission_rate']) ? round((float) $validated['commission_rate'], 2) : 0.0
                    );
                }
            } elseif ($existingDoctor) {
                $existingDoctor->update(['is_active' => false]);
            }
        });

        if ($passwordChanged) {
            $this->revokeAccess($staff);
        }

        return back()->with('dental_success', __('dental.staff.updated'));
    }

    public function toggle(User $staff, DentalClinicContext $context): RedirectResponse
    {
        $this->authorizeStaff($staff, $context);

        $staff->is_active = ! $staff->is_active;
        $staff->save();

        if ($staff->doctor) {
            $staff->doctor->update(['is_active' => (bool) $staff->is_active]);
        }

        if (! $staff->is_active) {
            $this->revokeAccess($staff);
        }

        return back()->with('dental_success', __('dental.staff.updated'));
    }

    public function destroy(User $staff, DentalClinicContext $context): RedirectResponse
    {
        $this->authorizeStaff($staff, $context);

        $hasCollectionHistory = DentalInstallmentPayment::where('collected_by', $staff->id)->exists()
            || DentalInstallment::where('collected_by', $staff->id)->exists();

        $hasClinicalAuthorship = PatientData::where('user_id', $staff->id)->exists()
            || DoctorNote::where('doctor_id', $staff->id)->exists()
            || Diagnosis::where('doctor_id', $staff->id)->exists()
            || Prescription::where('doctor_id', $staff->id)->exists()
            || DentalMedicalHistory::where('reviewed_by', $staff->id)->exists()
            || DentalExpense::where('recorded_by', $staff->id)->exists()
            || DentalSterilizationLog::where('operator_id', $staff->id)->exists()
            || DentalPatientMedia::where('uploaded_by', $staff->id)->exists()
            || DentalInventoryItem::where('updated_by', $staff->id)->exists()
            || DentalInsuranceClaim::where('created_by', $staff->id)->exists();

        $doctor = $staff->doctor;
        $hasDoctorRecords = $doctor && (
            Appointment::where('doctor_id', $doctor->id)->exists()
            || DentalToothRecord::where('doctor_id', $doctor->id)->exists()
            || DentalTreatmentPlan::where('doctor_id', $doctor->id)->exists()
            || DentalLabOrder::where('doctor_id', $doctor->id)->exists()
            || DentalConsentForm::where('doctor_id', $doctor->id)->exists()
            || DentalPerioChart::where('doctor_id', $doctor->id)->exists()
            || DentalSpecialtySheet::where('doctor_id', $doctor->id)->exists()
            || DentalInsuranceClaim::where('doctor_id', $doctor->id)->exists()
        );

        if ($hasCollectionHistory || $hasClinicalAuthorship || $hasDoctorRecords) {
            $staff->is_active = false;
            $staff->save();
            if ($doctor) {
                $doctor->update(['is_active' => false]);
            }
            $this->revokeAccess($staff);

            return back()->with('dental_success', __('dental.staff.deactivated_instead'));
        }

        $this->revokeAccess($staff);
        $staff->delete();

        return back()->with('dental_success', __('dental.staff.deleted'));
    }

    private function ensureDoctorProfile(
        User $staff,
        DentalClinicContext $context,
        ?string $licenseNumber = null,
        ?int $specialtyId = null,
        float $commissionRate = 0.0
    ): Doctor {
        $resolvedSpecialtyId = $specialtyId
            ?? $context->clinicDoctors()->first()?->specialty_id
            ?? Specialty::whereIn('slug', DentalSpecialtySlug::values())->value('id')
            ?? Specialty::firstOrCreate(
                ['slug' => 'general-dentistry'],
                ['name' => 'General Dentistry', 'is_active' => true]
            )->id;

        $license = trim((string) $licenseNumber);
        if ($license === '') {
            $license = 'DENT-'.$context->clinicId().'-'.strtoupper(Str::random(6));
        }

        return Doctor::create([
            'user_id' => $staff->id,
            'specialty_id' => $resolvedSpecialtyId,
            'license_number' => $license,
            'phone' => $staff->phone,
            'consultation_fee' => 0,
            'appointment_duration' => 30,
            'dental_commission_rate' => max(0.0, min(100.0, $commissionRate)),
            'is_active' => (bool) $staff->is_active,
            'is_verified' => true,
            'verified_at' => now(),
        ]);
    }

    private function ownerDoctorUserId(DentalClinicContext $context, ?User $user): ?int
    {
        if ($user && ! $user->isSubUser()) {
            $doctor = $user->getEffectiveDoctor();
            if ($doctor && in_array((int) $doctor->id, $context->clinicDoctorIds(), true)) {
                return (int) $doctor->user_id;
            }
        }

        return $context->clinicDoctorUserIds()[0] ?? null;
    }

    private function revokeAccess(User $staff): void
    {
        $staff->forceFill(['remember_token' => Str::random(60)])->save();

        try {
            $staff->tokens()->delete();
        } catch (\Throwable $e) {
            report($e);
        }

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $staff->id)->delete();
        }
    }

    private function authorizeStaff(User $staff, DentalClinicContext $context): void
    {
        abort_unless($staff->isSubUser(), 404);

        $sameClinic = (int) $staff->hospital_id === $context->clinicId();
        $parentInClinic = in_array((int) $staff->parent_user_id, $context->clinicDoctorUserIds(), true);
        $parentIsActor = (int) $staff->parent_user_id === (int) auth()->id();

        abort_unless($sameClinic || $parentInClinic || $parentIsActor, 403);
    }

    private function staffQuery(DentalClinicContext $context): Builder
    {
        return User::query()
            ->where('is_sub_user', true)
            ->where(function (Builder $query) use ($context) {
                $query->where('hospital_id', $context->clinicId())
                    ->orWhereIn('parent_user_id', $context->clinicDoctorUserIds());
            });
    }
}
