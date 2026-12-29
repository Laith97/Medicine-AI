<?php

namespace Tests\Feature;

use App\Models\ClearinghouseAccount;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorKioskConfig;
use App\Models\EligibilityCheck;
use App\Models\GoogleAccount;
use App\Models\Hospital;
use App\Models\InsuranceProvider;
use App\Models\OnDeckAppointment;
use App\Models\PatientData;
use App\Models\PatientInsurance;
use App\Models\Specialty;
use App\Models\User;
use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Phase2DatabaseIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_role_accepts_sub_user_and_hardening_columns_exist(): void
    {
        $user = User::factory()->create(['role' => 'sub_user']);
        $this->assertSame('sub_user', $user->fresh()->role);

        $this->assertTrue(Schema::hasColumn('users', 'deleted_at'));
        $this->assertTrue(Schema::hasColumn('users', 'analytics_role_id'));
        $this->assertTrue(Schema::hasColumn('eligibility_checks', 'deleted_at'));
        $this->assertTrue(Schema::hasColumn('patient_insurances', 'policy_number_hash'));
        $this->assertTrue(Schema::hasColumn('doctors', 'verification_notes'));
    }

    public function test_eligibility_check_encrypts_response_data_and_soft_deletes(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $patientData = PatientData::create([
            'name' => $patient->name,
            'age' => 30,
            'gender' => 'male',
            'symptoms' => json_encode(['headache']),
            'user_id' => $patient->id,
            'assigned_patient_id' => $patient->id,
        ]);
        $provider = InsuranceProvider::create([
            'name' => 'Test Payer',
            'api_endpoint' => 'https://payer.example.test/api',
            'api_key' => str_repeat('k', 120),
        ]);
        $insurance = PatientInsurance::create([
            'patient_id' => $patientData->id,
            'insurance_provider_id' => $provider->id,
            'policy_number' => 'POL-' . str_repeat('A', 100),
            'subscriber_id' => 'SUB-' . str_repeat('B', 100),
            'relationship_to_subscriber' => 'self',
            'effective_date' => now()->toDateString(),
            'copay_info' => ['office_visit' => 25, 'specialist' => 50],
            'deductible_info' => ['annual' => 1500, 'remaining' => 900],
        ]);

        // Verify encrypted values round-trip cleanly and policy_number_hash is populated
        $freshInsurance = $insurance->fresh();
        $this->assertSame('POL-' . str_repeat('A', 100), $freshInsurance->policy_number);
        $this->assertSame('SUB-' . str_repeat('B', 100), $freshInsurance->subscriber_id);
        $this->assertSame(['office_visit' => 25, 'specialist' => 50], $freshInsurance->copay_info);
        $this->assertSame(['annual' => 1500, 'remaining' => 900], $freshInsurance->deductible_info);
        $this->assertNotEmpty($freshInsurance->policy_number_hash);
        $this->assertSame(str_repeat('k', 120), $provider->fresh()->api_key);

        // Verify EligibilityCheck stores encrypted response_data & soft-deletes
        $check = EligibilityCheck::create([
            'patient_insurance_id' => $insurance->id,
            'check_date' => now(),
            'service_type' => 'office_visit',
            'eligibility_status' => 'eligible',
            'response_data' => ['covered' => true, 'notes' => str_repeat('x', 500)],
            'checked_by' => $patient->id,
        ]);

        $this->assertTrue($check->fresh()->response_data['covered']);

        $check->delete();
        $this->assertNull(EligibilityCheck::find($check->id));
        $this->assertNotNull(EligibilityCheck::withTrashed()->find($check->id));
    }

    public function test_google_account_encrypts_tokens_and_does_not_mutate_expiry(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor']);
        $specialty = Specialty::create(['name' => 'Cardiology Test ' . uniqid(), 'is_active' => true]);
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'specialty_id' => $specialty->id,
            'license_number' => 'LIC-' . uniqid(),
            'years_of_experience' => 5,
            'consultation_fee' => 100,
        ]);

        $expiry = now()->addMinutes(30);
        $account = GoogleAccount::create([
            'doctor_id' => $doctor->id,
            'google_account_id' => 'g-123',
            'access_token' => 'secret-access-token',
            'refresh_token' => 'secret-refresh-token',
            'token_expires_at' => $expiry,
            'is_active' => true,
        ]);

        $rawRow = DB::table('google_accounts')->where('id', $account->id)->first();
        $this->assertNotSame('secret-access-token', $rawRow->access_token);
        $this->assertNotSame('secret-refresh-token', $rawRow->refresh_token);

        $fresh = $account->fresh();
        $this->assertSame('secret-access-token', $fresh->access_token);
        $this->assertSame('secret-refresh-token', $fresh->refresh_token);

        $before = $fresh->token_expires_at->copy();
        $fresh->needsTokenRefresh();
        $this->assertTrue($before->equalTo($fresh->token_expires_at));
    }

    public function test_audit_loggable_sets_timestamps_redacts_secrets_and_handles_missing_user_fk(): void
    {
        $provider = new InsuranceProvider([
            'name' => 'Audit Test Payer',
            'api_endpoint' => 'https://audit.example.test/api',
            'api_key' => 'super-secret-api-key',
        ]);
        $provider->save();

        // Simulate an Admin ID that does not exist in users table
        $provider->logAuditEvent('custom_admin_action', [
            'api_key' => 'super-secret-api-key',
            'name' => 'Audit Test Payer',
        ], 99999999);

        $log = DB::table('audit_logs')
            ->where('model_type', InsuranceProvider::class)
            ->where('model_id', $provider->id)
            ->where('action', 'custom_admin_action')
            ->first();

        $this->assertNotNull($log);
        $this->assertNull($log->user_id);
        $this->assertNotNull($log->created_at);
        $this->assertNotNull($log->updated_at);

        $metadata = json_decode($log->metadata, true);
        $this->assertSame('[REDACTED]', $metadata['api_key']);
        $this->assertTrue($metadata['user_id_fk_skipped']);
    }

    public function test_on_deck_appointment_uses_soft_deletes(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor']);
        $patient = User::factory()->create(['role' => 'patient']);
        $specialty = Specialty::create(['name' => 'Deck Test ' . uniqid(), 'is_active' => true]);
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'specialty_id' => $specialty->id,
            'license_number' => 'LIC-' . uniqid(),
            'years_of_experience' => 3,
            'consultation_fee' => 80,
        ]);
        $appointment = Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => now()->addDay(),
            'appointment_end' => now()->addDay()->addMinutes(30),
            'appointment_type' => 'in_person',
            'status' => 'confirmed',
        ]);

        $deck = OnDeckAppointment::create([
            'appointment_id' => $appointment->id,
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'status' => 'waiting',
            'position' => 1,
        ]);

        $deck->delete();
        $this->assertNull(OnDeckAppointment::find($deck->id));
        $this->assertNotNull(OnDeckAppointment::withTrashed()->find($deck->id));
    }

    public function test_sensitive_fields_are_hidden_or_not_mass_assignable(): void
    {
        $department = new Department();
        $this->assertNotContains('hospital_id', $department->getFillable());

        $clearinghouse = new ClearinghouseAccount();
        $this->assertNotContains('credentials', $clearinghouse->getFillable());
        $this->assertContains('credentials', $clearinghouse->getHidden());

        $kioskConfig = new DoctorKioskConfig();
        $this->assertContains('kiosk_token', $kioskConfig->getHidden());

        $hospital = Hospital::create(['name' => 'Test Hosp ' . uniqid(), 'slug' => 'test-hosp-' . uniqid()]);
        $created = $hospital->departments()->create(['name' => 'ER', 'hospital_id' => 999999]);
        $this->assertSame($hospital->id, $created->hospital_id);
    }

    public function test_cascade_fks_converted_to_restrict_on_mysql(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('MySQL FK rule check only runs on MySQL');
        }

        $dbName = DB::getDatabaseName();
        $rules = DB::select(
            "SELECT kcu.TABLE_NAME, kcu.COLUMN_NAME, rc.DELETE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE kcu
             JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS rc
               ON rc.CONSTRAINT_SCHEMA = kcu.TABLE_SCHEMA
              AND rc.TABLE_NAME = kcu.TABLE_NAME
              AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             WHERE kcu.TABLE_SCHEMA = ?
               AND ((kcu.TABLE_NAME = 'doctors' AND kcu.COLUMN_NAME = 'specialty_id')
                 OR (kcu.TABLE_NAME = 'prescriptions' AND kcu.COLUMN_NAME = 'appointment_id')
                 OR (kcu.TABLE_NAME = 'stripe_invoices' AND kcu.COLUMN_NAME = 'user_id')
                 OR (kcu.TABLE_NAME = 'subscriptions' AND kcu.COLUMN_NAME = 'user_id'))",
            [$dbName]
        );

        $this->assertNotEmpty($rules);
        foreach ($rules as $rule) {
            $this->assertSame(
                'RESTRICT',
                strtoupper($rule->DELETE_RULE),
                "Expected RESTRICT on {$rule->TABLE_NAME}.{$rule->COLUMN_NAME}, got {$rule->DELETE_RULE}"
            );
        }
    }
}
