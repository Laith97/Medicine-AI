<?php

namespace Tests\Feature;

use App\Events\AppointmentCompletedEvent;
use App\Events\ClinicalAlertTriggered;
use App\Jobs\ProcessClinicalDataJob;
use App\Jobs\ProcessRealtimeKPIUpdate;
use App\Jobs\WaitlistMonitoringJob;
use App\Models\Appointment;
use App\Models\ClinicalAlert;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\MonthlyInvoiceSetting;
use App\Models\Specialty;
use App\Models\User;
use App\Notifications\AccountRestricted;
use App\Services\EmailService;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Phase5AQueuesNotificationsChannelsEnvTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_retry_after_and_schedule_registration(): void
    {
        $this->assertGreaterThanOrEqual(360, (int) config('queue.connections.database.retry_after'));
        $this->assertGreaterThanOrEqual(360, (int) config('queue.connections.redis.retry_after'));

        Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertStringContainsString('CleanupExpiredKioskSessions', $output);
        $this->assertStringContainsString('ProcessWorkflowTasks', $output);
        $this->assertStringContainsString('ProcessSubscriptionLifecycle', $output);
        $this->assertStringContainsString('WaitlistCleanupJob', $output);
        $this->assertStringContainsString('WaitlistMonitoringJob', $output);
        $this->assertStringContainsString('models:train', $output);
        $this->assertStringContainsString('predictions:retrain', $output);
    }

    public function test_user_broadcast_channel_and_account_restricted_notification(): void
    {
        $user = User::factory()->create(['role' => 'doctor', 'is_active' => true]);
        $this->assertSame('App.User.' . $user->id, $user->receivesBroadcastNotificationsOn());

        $setting = MonthlyInvoiceSetting::create([
            'user_id' => $user->id,
            'billing_amount' => 99.00,
            'monthly_price' => 99.00,
            'yearly_price' => 990.00,
            'grace_period_days' => 7,
            'subscription_starts_at' => now()->subMonths(2),
            'subscription_ends_at' => now()->subDays(15),
            'is_active' => true,
        ]);

        $notification = new AccountRestricted($setting);
        $this->assertNotSame(
            AccountRestricted::class,
            (new \ReflectionMethod($notification, 'broadcastOn'))->getDeclaringClass()->getName()
        );

        $arr = $notification->toArray($user);
        $this->assertSame('account_restricted', $arr['type']);
        $this->assertArrayHasKey('message', $arr);

        $mail = $notification->toMail($user);
        $this->assertNotEmpty($mail->actionUrl);
        $this->assertStringContainsString('Pay & Restore Access', $mail->actionText);
    }

    public function test_events_use_private_channels_and_minimize_phi(): void
    {
        $hospital = Hospital::create(['name' => 'H5A ' . uniqid(), 'email' => 'h5a-' . uniqid() . '@test.local', 'is_active' => true]);
        $specialty = Specialty::firstOrCreate(['slug' => 'gen-5a'], ['name' => 'Gen 5A', 'is_active' => true]);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'hospital_id' => $hospital->id, 'is_active' => true]);
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'specialty_id' => $specialty->id,
            'license_number' => 'LIC-5A-' . uniqid(),
            'years_of_experience' => 4,
            'consultation_fee' => 100,
            'is_active' => true,
        ]);
        $patient = User::factory()->create(['role' => 'patient', 'email' => 'secret-phi@example.test']);
        $appointment = Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => now()->addDay(),
            'appointment_end' => now()->addDay()->addMinutes(30),
            'status' => 'completed',
            'appointment_type' => 'in_person',
            'reason' => 'Checkup',
            'fee' => 100,
        ]);

        $event = new AppointmentCompletedEvent($appointment);
        $channels = $event->broadcastOn();
        foreach ($channels as $channel) {
            $this->assertInstanceOf(PrivateChannel::class, $channel);
        }

        $alert = new ClinicalAlert([
            'patient_id' => $patient->id,
            'severity' => 'high',
            'status' => 'active',
            'message' => 'Alert threshold crossed',
        ]);
        $alert->id = 42;
        $alert->setRelation('patient', $patient);
        $alertEvent = new ClinicalAlertTriggered($alert);
        $payload = $alertEvent->broadcastWith();
        $this->assertSame(42, $payload['id']);
        $this->assertSame($patient->id, $payload['patient_id']);
        $this->assertArrayNotHasKey('patient', $payload);
        $this->assertStringNotContainsString('secret-phi@example.test', json_encode($payload));
    }

    public function test_broadcast_channel_authorization_rules(): void
    {
        $hospitalA = Hospital::create(['name' => 'HA5 ' . uniqid(), 'email' => 'ha5-' . uniqid() . '@test.local', 'is_active' => true]);
        $hospitalB = Hospital::create(['name' => 'HB5 ' . uniqid(), 'email' => 'hb5-' . uniqid() . '@test.local', 'is_active' => true]);
        $patient = User::factory()->create(['role' => 'patient', 'is_active' => true]);
        $doctorA = User::factory()->create(['role' => 'doctor', 'hospital_id' => $hospitalA->id, 'is_active' => true]);
        $hAdminA = User::factory()->create(['role' => 'hospital_admin', 'hospital_id' => $hospitalA->id, 'is_active' => true]);
        $hAdminB = User::factory()->create(['role' => 'hospital_admin', 'hospital_id' => $hospitalB->id, 'is_active' => true]);

        Config::set('broadcasting.default', 'log');
        $mgr = app(\Illuminate\Contracts\Broadcasting\Factory::class);
        $mgr->purge();
        require base_path('routes/channels.php');
        $rawChannels = $mgr->driver('log')->getChannels();
        $channels = $rawChannels instanceof \Illuminate\Support\Collection ? $rawChannels->all() : (array) $rawChannels;
        $this->assertArrayHasKey('appointments.today', $channels);
        $this->assertArrayHasKey('appointments', $channels);
        $this->assertArrayHasKey('kpi.{hospitalKey}', $channels);
        $this->assertArrayHasKey('alerts.{hospitalKey}', $channels);

        // Patients must be blocked from clinic-wide channels
        $this->assertFalse($channels['appointments.today']($patient));
        $this->assertFalse($channels['appointments']($patient));
        $this->assertTrue($channels['appointments.today']($doctorA));
        $this->assertTrue($channels['appointments']($hAdminA));

        // Hospital KPI and alerts channels enforce tenant isolation
        $this->assertTrue($channels['kpi.{hospitalKey}']($hAdminA, $hospitalA->id));
        $this->assertFalse($channels['kpi.{hospitalKey}']($hAdminB, $hospitalA->id));
        $this->assertTrue($channels['alerts.{hospitalKey}']($doctorA, $hospitalA->id));
        $this->assertFalse($channels['alerts.{hospitalKey}']($hAdminB, $hospitalA->id));

        // doctor-room.{id} blocks cross-hospital admin
        $this->assertTrue((bool) $channels['doctor-room.{id}']($hAdminA, $doctorA->id));
        $this->assertFalse((bool) $channels['doctor-room.{id}']($hAdminB, $doctorA->id));
    }

    public function test_email_service_respects_array_mailer_without_hardcoded_smtp(): void
    {
        $source = file_get_contents(app_path('Services/EmailService.php'));
        $this->assertStringNotContainsString('smtp.hostinger.com', $source);
        $this->assertStringNotContainsString('env(', $source);

        Config::set('mail.default', 'array');
        Mail::fake();

        $start = microtime(true);
        $result = app(EmailService::class)->sendEmail(
            'doctor@example.test',
            'Test Subject',
            'emails.appointment-confirmation',
            [
                'appointment' => new Appointment(['appointment_date' => now()->addDay()]),
                'doctor' => new Doctor(['bio' => 'test']),
                'patient' => new User(['name' => 'Patient Test']),
            ]
        );
        $elapsed = microtime(true) - $start;

        $this->assertLessThan(2.0, $elapsed);
        $this->assertIsBool($result);
    }

    public function test_hardened_jobs_properties_and_no_phi_dump(): void
    {
        $waitlistJob = new WaitlistMonitoringJob(null);
        $this->assertSame('waitlist-monitoring-all', $waitlistJob->uniqueId());
        $this->assertTrue($waitlistJob->deleteWhenMissingModels);

        $kpiJob = new ProcessRealtimeKPIUpdate('revenue', 1);
        $this->assertNull($kpiJob->queue);
        $this->assertTrue($kpiJob->deleteWhenMissingModels);

        $patient = User::factory()->create(['role' => 'patient', 'name' => 'Sensitive Secret Name']);
        Log::spy();
        (new ProcessClinicalDataJob($patient))->failed(new \RuntimeException('boom'));
        Log::shouldHaveReceived('error')->withArgs(function ($message, $context) {
            return !isset($context['patient']) && !str_contains(json_encode($context), 'Sensitive Secret Name');
        });
    }
}
