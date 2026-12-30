<?php

namespace App\Http\Controllers\Dental;

use App\Enums\Dental\DentalStaffRole;
use App\Http\Controllers\Controller;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\User;
use App\Support\DentalClinicContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $staff = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => 'doctor',
            'parent_user_id' => $request->user()->id,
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

        if (! empty($validated['password'])) {
            $staff->password = $validated['password'];
        }

        $staff->save();

        return back()->with('dental_success', __('dental.staff.updated'));
    }

    public function toggle(User $staff, DentalClinicContext $context): RedirectResponse
    {
        $this->authorizeStaff($staff, $context);

        $staff->is_active = ! $staff->is_active;
        $staff->save();

        return back()->with('dental_success', __('dental.staff.updated'));
    }

    public function destroy(User $staff, DentalClinicContext $context): RedirectResponse
    {
        $this->authorizeStaff($staff, $context);

        $hasCollectionHistory = DentalInstallmentPayment::where('collected_by', $staff->id)->exists()
            || DentalInstallment::where('collected_by', $staff->id)->exists();

        if ($hasCollectionHistory) {
            $staff->is_active = false;
            $staff->save();

            return back()->with('dental_success', __('dental.staff.deactivated_instead'));
        }

        $staff->delete();

        return back()->with('dental_success', __('dental.staff.deleted'));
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
