<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class PythonProcessRunner
{
    private ?string $resolvedBinary = null;

    public function __construct(private ?string $binary = null)
    {
    }

    /**
     * Resolve the Python executable from explicit override, config, or PATH.
     */
    public function resolveBinary(): string
    {
        if ($this->binary !== null && trim($this->binary) !== '') {
            return trim($this->binary);
        }

        $configured = config('services.python.binary');
        if (is_string($configured) && trim($configured) !== '') {
            return trim($configured);
        }

        if ($this->resolvedBinary !== null) {
            return $this->resolvedBinary;
        }

        $finder = new ExecutableFinder();
        $candidates = PHP_OS_FAMILY === 'Windows'
            ? ['python3', 'python', 'py']
            : ['python3', 'python'];

        foreach ($candidates as $candidate) {
            $found = $finder->find($candidate);
            if ($found !== null) {
                $this->resolvedBinary = $found;
                return $found;
            }
        }

        throw new RuntimeException('Python executable not found. Configure PYTHON_BINARY.');
    }

    /**
     * Execute a JSON-in/JSON-out Python script inside base_path('python').
     *
     * Payload is passed via stdin to avoid command-line injection and PHI temp files.
     *
     * @param string $scriptRelativePath Relative path inside python/, e.g. "predict_denial.py"
     * @param array<string, mixed> $payload JSON-serializable payload
     * @param int|null $timeoutSeconds Process timeout in seconds
     * @return array<string, mixed>
     */
    public function runJsonScript(
        string $scriptRelativePath,
        array $payload,
        ?int $timeoutSeconds = null
    ): array {
        $scriptPath = $this->resolveScriptPath($scriptRelativePath);
        $binary = $this->resolveBinary();
        $timeout = max(1, $timeoutSeconds ?? (int) config('services.python.timeout', 30));

        try {
            $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new RuntimeException('Failed to encode Python process payload', 0, $e);
        }

        $command = [$binary, '-u', $scriptPath, '--stdin'];
        $process = new Process(
            $command,
            dirname($scriptPath),
            $this->safeEnvironment(),
            $jsonPayload,
            $timeout
        );

        try {
            $process->run();
        } catch (\Throwable $e) {
            throw new RuntimeException('Python process execution failed', 0, $e);
        }

        $stdout = trim($process->getOutput());

        if (!$process->isSuccessful()) {
            $decodedError = $this->tryDecodeJson($stdout);
            $message = is_array($decodedError)
                && isset($decodedError['error'])
                && is_string($decodedError['error'])
                && trim($decodedError['error']) !== ''
                ? trim($decodedError['error'])
                : 'Python script execution failed';

            throw new RuntimeException($message, $process->getExitCode() ?: 1);
        }

        if ($stdout === '') {
            throw new RuntimeException('Python script returned empty output');
        }

        $decoded = $this->tryDecodeJson($stdout);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid JSON response from Python script');
        }

        if (isset($decoded['error']) && is_string($decoded['error']) && trim($decoded['error']) !== '') {
            throw new RuntimeException(trim($decoded['error']));
        }

        return $decoded;
    }

    /**
     * Resolve and validate that a script exists and stays strictly within python/.
     */
    public function resolveScriptPath(string $scriptRelativePath): string
    {
        if ($scriptRelativePath === '' || str_contains($scriptRelativePath, "\0")) {
            throw new RuntimeException('Invalid Python script path');
        }

        $normalized = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $scriptRelativePath), DIRECTORY_SEPARATOR);
        if ($normalized === '' || str_contains($normalized, '..')) {
            throw new RuntimeException('Invalid Python script path');
        }

        $baseDir = realpath(base_path('python'));
        if ($baseDir === false || !is_dir($baseDir)) {
            throw new RuntimeException('Python scripts directory not found');
        }

        $candidate = realpath($baseDir . DIRECTORY_SEPARATOR . $normalized);
        if ($candidate === false || !is_file($candidate)) {
            throw new RuntimeException('Python script not found');
        }

        if (!str_ends_with(strtolower($candidate), '.py')) {
            throw new RuntimeException('Python script must be a .py file');
        }

        $basePrefix = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $isInside = PHP_OS_FAMILY === 'Windows'
            ? stripos($candidate, $basePrefix) === 0
            : strpos($candidate, $basePrefix) === 0;

        if (!$isInside) {
            throw new RuntimeException('Python script path escapes allowed directory');
        }

        return $candidate;
    }

    /**
     * Build a minimal environment whitelist so subprocesses never inherit app secrets.
     *
     * Symfony Process merges default env vars unless explicitly overridden, so
     * non-allowlisted keys are set to false to strip them from the child process.
     *
     * @return array<string, string|false>
     */
    protected function safeEnvironment(): array
    {
        $allowlist = [
            'PATH',
            'SYSTEMROOT',
            'WINDIR',
            'COMSPEC',
            'PATHEXT',
            'TEMP',
            'TMP',
            'TMPDIR',
            'HOME',
            'USERPROFILE',
            'APPDATA',
            'LOCALAPPDATA',
            'LANG',
            'LC_ALL',
        ];

        $allowlistUpper = array_flip(array_map('strtoupper', $allowlist));
        $explicit = [
            'PYTHONIOENCODING' => 'utf-8',
            'PYTHONUNBUFFERED' => '1',
            'PYTHONDONTWRITEBYTECODE' => '1',
        ];

        $modelDir = config('services.python.model_dir');
        if (is_string($modelDir) && trim($modelDir) !== '') {
            $explicit['DENIAL_MODEL_DIR'] = trim($modelDir);
        }

        $env = [];
        foreach ($allowlist as $key) {
            $value = getenv($key);
            if (is_string($value) && $value !== '') {
                $env[$key] = $value;
            }
        }

        foreach ($explicit as $key => $value) {
            $env[$key] = $value;
        }

        $explicitUpper = array_flip(array_map('strtoupper', array_keys($explicit)));
        $inherited = array_merge($_ENV, getenv() ?: []);
        foreach (array_keys($inherited) as $key) {
            if (!is_string($key) || $key === '') {
                continue;
            }
            $upper = strtoupper($key);
            if (!isset($allowlistUpper[$upper]) && !isset($explicitUpper[$upper])) {
                $env[$key] = false;
            }
        }

        return $env;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function tryDecodeJson(string $raw): ?array
    {
        if ($raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }
}
