<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalStaffRole;
use App\Http\Controllers\Controller;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Diagnosis;
use App\Models\DoctorNote;
use App\Models\PatientData;
use App\Models\Prescription;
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
        $staff = $this->staffQuery($context)->orderBy('name')->get();

        return view('dental.staff.index', compact('staff'));
    }

    public function store(Request $request, DentalClinicContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        $parentUserId = $this->ownerDoctorUserId($context, $request->user());
        abort_if(! $parentUserId, 403, 'No clinic doctor profile available.');

        $staff = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => 'doctor',
            'parent_user_id' => $parentUserId,
            'sub_user_role' => DentalStaffRole::Receptionist->value,
            'is_sub_user' => true,
            'hospital_id' => $context->clinicId(),
            'email_verified_at' => now(),
        ]);

        // is_active is intentionally not mass-assignable on User.
        $staff->is_active = true;
        $staff->save();

        return back()->with('dental_success', __('dental.staff.created'));
    }

    public function update(Request $request, User $staff, DentalClinicContext $context): RedirectResponse
    {
        $this->authorizeStaff($staff, $context);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        $staff->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        $passwordChanged = ! empty($validated['password']);

        if ($passwordChanged) {
            $staff->password = $validated['password'];
        }

        $staff->save();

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
            || Prescription::where('doctor_id', $staff->id)->exists();

        if ($hasCollectionHistory || $hasClinicalAuthorship) {
            $staff->is_active = false;
            $staff->save();
            $this->revokeAccess($staff);

            return back()->with('dental_success', __('dental.staff.deactivated_instead'));
        }

        $this->revokeAccess($staff);
        $staff->delete();

        return back()->with('dental_success', __('dental.staff.deleted'));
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
