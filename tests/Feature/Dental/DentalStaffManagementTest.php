<?php

use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Staff Dental']);
    $this->owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->owner->id, 'is_active' => true]);
    $this->patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->owner->id,
    ]);
});

it('lets an owner create a receptionist who can log in to the dental workspace', function () {
    $this->actingAs($this->owner)->post(route('dental.staff.store'), [
        'name' => 'Lina Frontdesk',
        'email' => 'lina.frontdesk@medcura.test',
        'phone' => '+15550008888',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $staff = User::where('email', 'lina.frontdesk@medcura.test')->firstOrFail();
    expect($staff->role)->toBe('doctor')
        ->and($staff->is_sub_user)->toBeTrue()
        ->and($staff->sub_user_role)->toBe('receptionist')
        ->and((int) $staff->parent_user_id)->toBe($this->owner->id)
        ->and((int) $staff->hospital_id)->toBe($this->clinic->id)
        ->and($staff->is_active)->toBeTrue();

    Auth::guard('web')->logout();
    Auth::shouldUse('web');

    $this->post('/login', [
        'email' => 'lina.frontdesk@medcura.test',
        'password' => 'Password123!',
    ])->assertRedirect('/dental/today');
});

it('lets an owner deactivate, reactivate and update receptionist accounts', function () {
    $this->actingAs($this->owner)->post(route('dental.staff.store'), [
        'name' => 'Omar Desk',
        'email' => 'omar.desk@medcura.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $staff = User::where('email', 'omar.desk@medcura.test')->firstOrFail();

    $this->actingAs($this->owner)
        ->patch(route('dental.staff.toggle', $staff))
        ->assertRedirect();
    expect($staff->fresh()->is_active)->toBeFalse();

    $this->actingAs($staff->fresh())
        ->get(route('dental.today'))
        ->assertForbidden();

    $this->actingAs($this->owner)
        ->patch(route('dental.staff.toggle', $staff->fresh()))
        ->assertRedirect();
    $this->actingAs($staff->fresh())
        ->get(route('dental.today'))
        ->assertOk();

    $this->actingAs($this->owner)->put(route('dental.staff.update', $staff), [
        'name' => 'Omar Updated',
        'email' => 'omar.updated@medcura.test',
        'phone' => '+15550009999',
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $staff->refresh();
    expect($staff->name)->toBe('Omar Updated')
        ->and($staff->email)->toBe('omar.updated@medcura.test')
        ->and(Hash::check('NewPassword123!', $staff->password))->toBeTrue();
});

it('removes staff without collection history and deactivates staff who collected payments', function () {
    foreach (['free@medcura.test', 'paid@medcura.test'] as $email) {
        $this->actingAs($this->owner)->post(route('dental.staff.store'), [
            'name' => 'Staff '.$email,
            'email' => $email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    $free = User::where('email', 'free@medcura.test')->firstOrFail();
    $paid = User::where('email', 'paid@medcura.test')->firstOrFail();

    $installment = DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 200,
        'due_date' => now()->toDateString(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $this->clinic->id,
        'dental_installment_id' => $installment->id,
        'patient_id' => $this->patient->id,
        'amount' => 100,
        'payment_method' => 'cash',
        'collected_by' => $paid->id,
        'paid_at' => now(),
    ]);

    $this->actingAs($this->owner)->delete(route('dental.staff.destroy', $free))->assertRedirect();
    $this->assertDatabaseMissing('users', ['id' => $free->id]);

    $this->actingAs($this->owner)->delete(route('dental.staff.destroy', $paid))->assertRedirect();
    $this->assertDatabaseHas('users', ['id' => $paid->id, 'is_active' => 0]);
});

it('denies staff management to receptionists and rejects cross-clinic staff ids', function () {
    $receptionist = User::create([
        'name' => 'Reception A',
        'email' => 'reception.a@medcura.test',
        'password' => Hash::make('Password123!'),
        'role' => 'doctor',
        'parent_user_id' => $this->owner->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $this->clinic->id,
        'is_active' => true,
    ]);

    $otherClinic = Hospital::factory()->dental()->create(['name' => 'Other Staff Dental']);
    $otherOwner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $otherClinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $otherStaff = User::create([
        'name' => 'Other Clinic Receptionist',
        'email' => 'other.reception@medcura.test',
        'password' => Hash::make('Password123!'),
        'role' => 'doctor',
        'parent_user_id' => $otherOwner->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $otherClinic->id,
        'is_active' => true,
    ]);

    $this->actingAs($receptionist)->get(route('dental.staff.index'))->assertForbidden();
    $this->actingAs($receptionist)->post(route('dental.staff.store'), [
        'name' => 'Nope',
        'email' => 'nope@medcura.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertForbidden();

    $this->actingAs($this->owner)
        ->get(route('dental.staff.index'))
        ->assertOk()
        ->assertSee('Reception A')
        ->assertDontSee('Other Clinic Receptionist');

    $this->actingAs($this->owner)
        ->patch(route('dental.staff.toggle', $otherStaff))
        ->assertForbidden();
    $this->actingAs($this->owner)
        ->delete(route('dental.staff.destroy', $otherStaff))
        ->assertForbidden();
});

it('deactivates staff with authored clinical data and preserves patient_data', function () {
    $this->actingAs($this->owner)->post(route('dental.staff.store'), [
        'name' => 'Clinical Author',
        'email' => 'clinical.author@medcura.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $receptionist = User::where('email', 'clinical.author@medcura.test')->firstOrFail();

    $this->actingAs($receptionist)->post(route('dental.patients.store'), [
        'name' => 'Clinical Author Patient',
        'phone' => '+15550001111',
        'allergies' => 'Penicillin',
    ])->assertRedirect();

    $patientData = PatientData::where('user_id', $receptionist->id)->firstOrFail();
    expect($patientData->allergies)->toBe(['Penicillin']);

    $this->actingAs($this->owner)
        ->delete(route('dental.staff.destroy', $receptionist))
        ->assertRedirect();

    $surviving = PatientData::find($patientData->id);
    expect($receptionist->fresh()->is_active)->toBeFalse()
        ->and($surviving)->not->toBeNull()
        ->and($surviving->allergies)->toBe(['Penicillin']);
});

it('parents receptionist accounts to a clinic doctor when created by a hospital admin and blocks legacy API roles', function () {
    $clinicAdmin = User::factory()->create([
        'role' => 'hospital_admin',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($clinicAdmin)->post(route('dental.staff.store'), [
        'name' => 'Admin Created Desk',
        'email' => 'admin.desk@medcura.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $staff = User::where('email', 'admin.desk@medcura.test')->firstOrFail();
    expect((int) $staff->parent_user_id)->toBe($this->owner->id);

    $this->actingAs($staff)->postJson('/api/kiosks/register', [
        'serial_number' => 'KIOSK-TEST-001',
        'name' => 'Reception Kiosk',
    ])->assertForbidden();
});

it('revokes tokens and remember_token when deactivating staff', function () {
    $this->actingAs($this->owner)->post(route('dental.staff.store'), [
        'name' => 'Token Desk',
        'email' => 'token.desk@medcura.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $staff = User::where('email', 'token.desk@medcura.test')->firstOrFail();
    $token = $staff->createToken('desktop');
    $staff->forceFill(['remember_token' => 'old-remember-token'])->save();

    $this->actingAs($this->owner)
        ->patch(route('dental.staff.toggle', $staff))
        ->assertRedirect();

    $staff->refresh();
    expect($staff->is_active)->toBeFalse()
        ->and($staff->remember_token)->not->toBe('old-remember-token');

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $token->accessToken->id,
    ]);
});
