<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\Specialty;
use App\Models\User;
use App\Services\ClaimDenialPredictionService;
use App\Services\CodeSuggestionService;
use App\Services\PythonProcessRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase5BPythonMlSecurityTest extends TestCase
{
    use RefreshDatabase;

    private array $tempScripts = [];

    protected function tearDown(): void
    {
        foreach ($this->tempScripts as $path) {
            if (file_exists($path)) {
                @unlink($path);
            }
        }
        $this->tempScripts = [];

        parent::tearDown();
    }

    private function createProbeScript(string $code): string
    {
        $name = '_tmp_phase5b_probe_' . bin2hex(random_bytes(6)) . '.py';
        $path = base_path('python/' . $name);
        file_put_contents($path, $code);
        $this->tempScripts[] = $path;

        return $name;
    }

    public function test_no_shell_exec_or_proc_open_remains_in_application_and_python_services_removed(): void
    {
        $phpFiles = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(app_path(), \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $phpFiles[] = $file->getPathname();
            }
        }
        foreach (glob(base_path('routes/*.php')) as $routeFile) {
            $phpFiles[] = $routeFile;
        }

        $forbiddenRegex = "/(?<!->)(?<!::)\\b(shell_exec|proc_open|popen|passthru|exec)\\s*\\(/i";

        foreach ($phpFiles as $file) {
            $contents = file_get_contents($file);
            $this->assertSame(
                0,
                preg_match($forbiddenRegex, $contents),
                "Forbidden shell execution primitive found in {$file}"
            );
        }

        $this->assertFileDoesNotExist(base_path('python_services/whisper_diarization.py'));
        $this->assertFileExists(base_path('python/predict_appeal_success.py'));
        $this->assertFileExists(base_path('python/predict_denial.py'));
        $this->assertFileExists(base_path('python/train_denial_predictor.py'));
        $this->assertFileExists(base_path('python/code_suggester.py'));
        $this->assertFileExists(base_path('python/requirements.txt'));
        $this->assertFileExists(base_path('python/README.md'));
    }

    public function test_python_process_runner_rejects_traversal_and_invalid_script_paths(): void
    {
        $runner = new PythonProcessRunner();

        $valid = $runner->resolveScriptPath('predict_appeal_success.py');
        $this->assertStringEndsWith('predict_appeal_success.py', $valid);

        foreach (['../artisan', '../.env', 'sub/../../composer.json', '/etc/passwd', '', "predict_denial.py\0.png", 'missing_file.py'] as $bad) {
            try {
                $runner->resolveScriptPath($bad);
                $this->fail("Expected path rejection for: {$bad}");
            } catch (\RuntimeException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_python_process_runner_runs_script_with_stdin_without_shell_injection_or_env_leakage(): void
    {
        $probe = $this->createProbeScript(<<<'PY'
import json, os, sys
payload = json.loads(sys.stdin.read())
print(json.dumps({
    "echo": payload,
    "env_db_password": os.environ.get("DB_PASSWORD"),
    "env_stripe_secret": os.environ.get("STRIPE_SECRET"),
    "cwd_name": os.path.basename(os.getcwd()),
    "argv": sys.argv[1:],
}))
PY);

        putenv('DB_PASSWORD=phase5b-super-secret-db');
        putenv('STRIPE_SECRET=phase5b-super-secret-stripe');

        try {
            $runner = new PythonProcessRunner();
            $malicious = '"; echo PWNED; $(whoami); `id` && | cat /etc/passwd';

            $result = $runner->runJsonScript($probe, [
                'clinical_text' => $malicious,
                'patient_age' => 42,
            ]);

            $this->assertSame($malicious, $result['echo']['clinical_text']);
            $this->assertSame(42, $result['echo']['patient_age']);
            $this->assertNull($result['env_db_password']);
            $this->assertNull($result['env_stripe_secret']);
            $this->assertSame('python', $result['cwd_name']);
            $this->assertContains('--stdin', $result['argv']);
        } finally {
            putenv('DB_PASSWORD');
            putenv('STRIPE_SECRET');
        }
    }

    public function test_python_process_runner_handles_errors_stderr_and_timeout(): void
    {
        $runner = new PythonProcessRunner();

        $errorProbe = $this->createProbeScript(<<<'PY'
import json, sys
print(json.dumps({"error": "Custom python failure"}))
sys.exit(1)
PY);
        try {
            $runner->runJsonScript($errorProbe, []);
            $this->fail('Expected RuntimeException for non-zero exit');
        } catch (\RuntimeException $e) {
            $this->assertSame('Custom python failure', $e->getMessage());
        }

        $invalidJsonProbe = $this->createProbeScript(<<<'PY'
print("not-json-output")
PY);
        try {
            $runner->runJsonScript($invalidJsonProbe, []);
            $this->fail('Expected RuntimeException for invalid JSON');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Invalid JSON', $e->getMessage());
        }

        $stderrProbe = $this->createProbeScript(<<<'PY'
import json, sys
print("warning on stderr", file=sys.stderr)
print(json.dumps({"ok": True}))
PY);
        $stderrResult = $runner->runJsonScript($stderrProbe, []);
        $this->assertTrue($stderrResult['ok']);

        $sleepProbe = $this->createProbeScript(<<<'PY'
import time
time.sleep(5)
print('{"ok": true}')
PY);
        $start = microtime(true);
        try {
            $runner->runJsonScript($sleepProbe, [], 1);
            $this->fail('Expected timeout exception');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('failed', strtolower($e->getMessage()));
        }
        $this->assertLessThan(4.0, microtime(true) - $start);
    }

    public function test_claim_denial_prediction_service_uses_runner_and_scrubs_errors_without_temp_files(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor', 'is_active' => true]);
        $patient = User::factory()->create([
            'role' => 'patient',
            'gender' => 'female',
            'date_of_birth' => now()->subYears(40)->toDateString(),
        ]);

        $claim = Claim::create([
            'claim_id' => 'CLM-PHASE5B-001',
            'doctor_id' => $doctorUser->id,
            'patient_id' => $patient->id,
            'diagnosis_text' => 'Hypertension',
            'procedure_text' => 'Office visit',
            'icd10_codes' => ['I10'],
            'cpt_codes' => ['99213'],
            'payer' => 'Medicare',
            'claim_status' => 'pending',
            'expected_amount' => 250.00,
            'paid_amount' => 0,
            'service_date' => now()->subDays(5)->toDateString(),
            'submission_date' => now()->subDays(3)->toDateString(),
        ]);

        $fakeRunner = new class extends PythonProcessRunner {
            public array $calls = [];

            public function __construct()
            {
                parent::__construct('python');
            }

            public function runJsonScript(string $scriptRelativePath, array $payload, ?int $timeoutSeconds = null): array
            {
                $this->calls[] = ['script' => $scriptRelativePath, 'payload' => $payload];

                if ($scriptRelativePath === 'predict_denial.py') {
                    return [
                        'claim_id' => $payload['claim_id'] ?? null,
                        'denial_risk' => 0.73,
                        'top_factors' => [
                            ['factor' => 'Payer type', 'importance' => 0.4, 'value' => 1],
                        ],
                    ];
                }

                if ($scriptRelativePath === 'train_denial_predictor.py') {
                    return ['status' => 'success', 'samples' => count($payload['claims'] ?? [])];
                }

                throw new \RuntimeException('Unexpected script: ' . $scriptRelativePath);
            }
        };

        $service = new ClaimDenialPredictionService($fakeRunner);

        $result = $service->predictDenialRisk($claim);
        $this->assertSame(0.73, $result['denial_risk']);
        $this->assertNotEmpty($result['top_factors']);
        $this->assertArrayNotHasKey('error', $result);
        $this->assertCount(1, $fakeRunner->calls);
        $this->assertSame('predict_denial.py', $fakeRunner->calls[0]['script']);
        $this->assertSame('CLM-PHASE5B-001', $fakeRunner->calls[0]['payload']['claim_id']);
        $this->assertSame('female', $fakeRunner->calls[0]['payload']['patient_gender']);

        // No PHI temp files created in storage/app/temp
        $tempDir = storage_path('app/temp');
        if (is_dir($tempDir)) {
            $matching = glob($tempDir . '/claim_CLM-PHASE5B-001_*') ?: [];
            $this->assertEmpty($matching);
        }

        // Array-based prediction helper
        $simple = $service->predictDenial(['patient_age' => 50, 'icd10_codes' => ['I10'], 'amount' => 120]);
        $this->assertSame(0.73, $simple['probability']);
        $this->assertCount(1, $simple['explanations']);

        // Training payload includes enriched patient demographics
        $this->assertTrue($service->trainModel());
        $trainCall = $fakeRunner->calls[2] ?? null;
        $this->assertNotNull($trainCall);
        $this->assertSame('train_denial_predictor.py', $trainCall['script']);
        $this->assertSame('female', $trainCall['payload']['claims'][0]['patient_gender']);
        $this->assertSame(40, $trainCall['payload']['claims'][0]['patient_age']);

        // Error path scrubs internal paths from client-facing error
        $failingRunner = new class extends PythonProcessRunner {
            public function __construct()
            {
                parent::__construct('python');
            }

            public function runJsonScript(string $scriptRelativePath, array $payload, ?int $timeoutSeconds = null): array
            {
                throw new \RuntimeException('Model file not found: C:\\secret\\models\\denial_predictor_v1.joblib');
            }
        };

        $errorResult = (new ClaimDenialPredictionService($failingRunner))->predictDenialRisk($claim);
        $this->assertNull($errorResult['denial_risk']);
        $this->assertSame('Prediction model not available', $errorResult['error']);
        $this->assertStringNotContainsString('C:\\', $errorResult['error']);
        $this->assertStringNotContainsString('secret', $errorResult['error']);
    }

    public function test_claim_denial_prediction_service_runs_real_appeal_prediction_script(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor', 'is_active' => true]);
        $patient = User::factory()->create([
            'role' => 'patient',
            'gender' => null,
            'date_of_birth' => now()->subYears(55)->toDateString(),
        ]);

        $claim = Claim::create([
            'claim_id' => 'CLM-APPEAL-001',
            'doctor_id' => $doctorUser->id,
            'patient_id' => $patient->id,
            'diagnosis_text' => 'Type 2 diabetes mellitus without complications',
            'procedure_text' => 'Established patient office visit 20 minutes',
            'icd10_codes' => ['E11.9'],
            'cpt_codes' => ['99214'],
            'payer' => 'Medicare',
            'claim_status' => 'denied',
            'raw_denial_code' => '4',
            'normalized_denial_category' => 'coding_error',
            'expected_amount' => 180.00,
            'paid_amount' => 0,
            'service_date' => now()->subDays(10)->toDateString(),
            'submission_date' => now()->subDays(8)->toDateString(),
        ]);

        $service = new ClaimDenialPredictionService();

        $codingResult = $service->predictAppealSuccess($claim, 'coding_error');
        $this->assertGreaterThanOrEqual(0.7, $codingResult['probability']);
        $this->assertGreaterThan(0.0, $codingResult['confidence']);
        $this->assertStringContainsString('coding_error', $codingResult['reason']);

        $coverageResult = $service->predictAppealSuccess($claim, 'coverage_issue');
        $this->assertLessThan($codingResult['probability'], $coverageResult['probability']);
        $this->assertGreaterThanOrEqual(0.05, $coverageResult['probability']);
        $this->assertLessThanOrEqual(0.95, $coverageResult['probability']);
    }

    public function test_code_suggestion_service_validation_and_python_execution(): void
    {
        $service = new CodeSuggestionService();

        $empty = $service->suggestCodes('   ');
        $this->assertSame('Clinical text cannot be empty', $empty['error']);

        $tooLong = $service->suggestCodes(str_repeat('a', 10001));
        $this->assertStringContainsString('too long', $tooLong['error']);

        // Real Python call when ML models are not installed returns safe structured error
        $missingModels = $service->suggestCodes("Patient presents with hypertension.\nFollow-up in 2 weeks.");
        $this->assertSame('Code suggestion service unavailable', $missingModels['error']);

        // Mocked runner verifies sanitized input replaces newlines with spaces and normalizes output
        $capturingRunner = new class extends PythonProcessRunner {
            public ?string $capturedText = null;

            public function __construct()
            {
                parent::__construct('python');
            }

            public function runJsonScript(string $scriptRelativePath, array $payload, ?int $timeoutSeconds = null): array
            {
                $this->capturedText = $payload['clinical_text'] ?? null;
                return [
                    'suggested_icd10' => [['code' => 'I10', 'description' => 'Hypertension']],
                    'suggested_cpt' => [['code' => '99213', 'description' => 'Office visit']],
                ];
            }
        };

        $mocked = new CodeSuggestionService($capturingRunner);
        $result = $mocked->suggestCodes("Line one\r\nLine two\x00");
        $this->assertSame('Line one Line two', $capturingRunner->capturedText);
        $this->assertSame('I10', $result['suggested_icd10'][0]['code']);
        $this->assertSame('99213', $result['suggested_cpt'][0]['code']);
    }

    public function test_billing_controller_enforces_claim_ownership_and_hides_internal_errors(): void
    {
        $hospitalA = Hospital::factory()->create();
        $hospitalB = Hospital::factory()->create();
        $specialty = Specialty::factory()->create();

        $doctorUserA = User::factory()->create([
            'role' => 'doctor',
            'hospital_id' => $hospitalA->id,
            'is_active' => true,
        ]);
        $doctorA = Doctor::factory()->create([
            'user_id' => $doctorUserA->id,
            'specialty_id' => $specialty->id,
        ]);

        $doctorUserB = User::factory()->create([
            'role' => 'doctor',
            'hospital_id' => $hospitalB->id,
            'is_active' => true,
        ]);
        Doctor::factory()->create([
            'user_id' => $doctorUserB->id,
            'specialty_id' => $specialty->id,
        ]);

        $patient = User::factory()->create(['role' => 'patient', 'is_active' => true]);

        $claim = Claim::create([
            'claim_id' => 'CLM-AUTH-001',
            'doctor_id' => $doctorUserA->id,
            'hospital_id' => $hospitalA->id,
            'patient_id' => $patient->id,
            'diagnosis_text' => 'Asthma',
            'procedure_text' => 'Inhaler therapy',
            'icd10_codes' => ['J45.909'],
            'cpt_codes' => ['99213'],
            'payer' => 'Aetna',
            'claim_status' => 'denied',
            'expected_amount' => 300.00,
            'paid_amount' => 100.00,
            'service_date' => now()->subDays(10)->toDateString(),
            'submission_date' => now()->subDays(5)->toDateString(),
        ]);

        // Unauthorized doctor B gets 403
        Sanctum::actingAs($doctorUserB);
        $this->postJson('/api/billing/predict_denial', ['claim_id' => $claim->claim_id])
            ->assertStatus(403);
        $this->getJson('/api/billing/underpayments/' . $claim->claim_id)
            ->assertStatus(403);

        // Owner doctor A gets safe 503 when ML model unavailable (no internal path leak)
        Sanctum::actingAs($doctorUserA);
        $response = $this->postJson('/api/billing/predict_denial', ['claim_id' => $claim->claim_id]);
        $response->assertStatus(503);
        $body = $response->getContent();
        $this->assertStringNotContainsString('Joblib', $body);
        $this->assertStringNotContainsString('C:\\', $body);
        $this->assertStringNotContainsString('.py', $body);

        // Owner doctor A can access underpayment endpoint
        $this->getJson('/api/billing/underpayments/' . $claim->claim_id)
            ->assertStatus(200)
            ->assertJsonPath('claim_id', $claim->claim_id);
    }

    public function test_python_denial_helpers_and_appeal_cli_file_mode(): void
    {
        $runner = new PythonProcessRunner();
        $binary = $runner->resolveBinary();
        $pythonDir = base_path('python');

        // Verify pure helper fixes in predict_denial.py (None gender/payer, deterministic encoding, claim_amount formatting)
        $helperCheck = <<<'PY'
import json, sys
sys.path.insert(0, ".")
import predict_denial as p

assert p.encode_gender(None) == 3
assert p.encode_gender("Female") == 1
assert p.encode_payer(None) == p.encode_payer(None)
assert p.encode_payer("Medicare") == p.encode_payer("medicare")
assert p.encode_payer("Aetna", {"unknown": 0, "aetna": 7}) == 7
assert p.get_readable_factor_name("claim_amount", 123.45) == "Expected Claim Amount: 123.45"
features = p.engineer_features_single({
    "patient_gender": None,
    "payer": None,
    "expected_amount": "99.5",
    "primary_doctor_id": "5",
})
assert features["patient_age"] == 35.0
assert features["patient_gender_encoded"] == 3
assert features["claim_amount"] == 99.5
assert features["claim_length"] == 7.0
assert features["provider_id"] == 5
print(json.dumps({"helpers_ok": True}))
PY;

        $process = new \Symfony\Component\Process\Process(
            [$binary, '-c', $helperCheck],
            $pythonDir,
            ['PYTHONDONTWRITEBYTECODE' => '1'],
            null,
            15
        );
        $process->run();
        $this->assertTrue(
            $process->isSuccessful(),
            'Helper check failed: ' . $process->getErrorOutput() . ' ' . $process->getOutput()
        );
        $decoded = json_decode(trim($process->getOutput()), true);
        $this->assertTrue($decoded['helpers_ok'] ?? false);

        // Verify predict_appeal_success.py positional file mode
        $tempJson = tempnam(sys_get_temp_dir(), 'appeal_');
        $this->assertNotFalse($tempJson);
        $this->tempScripts[] = $tempJson;
        file_put_contents($tempJson, json_encode([
            'denial_category' => 'documentation_missing',
            'denial_date' => now()->toDateString(),
            'icd10_codes' => ['I10'],
            'cpt_codes' => ['99213'],
        ]));

        $fileProcess = new \Symfony\Component\Process\Process(
            [$binary, '-u', $pythonDir . '/predict_appeal_success.py', $tempJson],
            $pythonDir,
            ['PYTHONDONTWRITEBYTECODE' => '1'],
            null,
            15
        );
        $fileProcess->run();
        $this->assertTrue($fileProcess->isSuccessful(), $fileProcess->getErrorOutput());
        $appeal = json_decode(trim($fileProcess->getOutput()), true);
        $this->assertIsFloat($appeal['probability']);
        $this->assertGreaterThanOrEqual(0.05, $appeal['probability']);
        $this->assertLessThanOrEqual(0.95, $appeal['probability']);
        $this->assertStringContainsString('documentation_missing', $appeal['reason']);
    }
}
