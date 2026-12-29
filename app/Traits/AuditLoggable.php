<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

trait AuditLoggable
{
    /**
     * Log an audit event for this model safely (FK-safe for Admin accounts, timestamps set, sensitive fields redacted).
     */
    public function logAuditEvent(string $action, array $data = [], ?int $userId = null): void
    {
        $userId = $userId ?? (Auth::check() ? Auth::id() : null);
        $redacted = $this->redactSensitiveData($data);

        $metadata = $redacted;
        if ($userId !== null && !User::where('id', $userId)->exists()) {
            $metadata['original_user_id'] = $userId;
            $metadata['user_id_fk_skipped'] = true;
            $userId = null;
        }

        $now = now();
        $logData = [
            'model_type' => static::class,
            'model_id' => $this->getKey(),
            'action' => $action,
            'user_id' => $userId,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'metadata' => json_encode($metadata),
            'created_at' => $now,
            'updated_at' => $now,
        ];

        Log::info('Audit Event', [
            'model_type' => $logData['model_type'],
            'model_id' => $logData['model_id'],
            'action' => $logData['action'],
            'user_id' => $logData['user_id'],
        ]);

        if (Schema::hasTable('audit_logs')) {
            try {
                DB::table('audit_logs')->insert($logData);
            } catch (\Throwable $e) {
                Log::warning('AuditLoggable insert failed (non-blocking): ' . $e->getMessage(), [
                    'model_type' => static::class,
                    'model_id' => $this->getKey(),
                    'action' => $action,
                ]);
            }
        }
    }

    /**
     * Boot the audit logging trait
     */
    public static function bootAuditLoggable()
    {
        static::created(function (Model $model) {
            $model->logAuditEvent('created', $model->getAttributes());
        });

        static::updated(function (Model $model) {
            $changes = $model->getChanges();
            $original = $model->getOriginal();

            // Only log changes to sensitive fields
            $sensitiveFields = $model->getSensitiveFields();
            $sensitiveChanges = array_intersect_key($changes, array_flip($sensitiveFields));

            if (!empty($sensitiveChanges)) {
                $model->logAuditEvent('updated', [
                    'changed_fields' => array_keys($sensitiveChanges),
                ]);
            }
        });

        static::deleted(function (Model $model) {
            $model->logAuditEvent('deleted', ['id' => $model->getKey()]);
        });
    }

    /**
     * Get sensitive fields that should be audited and redacted in logs
     */
    protected function getSensitiveFields(): array
    {
        return property_exists($this, 'sensitiveFields') ? $this->sensitiveFields : [];
    }

    /**
     * Redact sensitive fields so PHI/secrets are never stored raw in audit metadata or log files.
     */
    protected function redactSensitiveData(array $data): array
    {
        $sensitive = array_flip($this->getSensitiveFields());
        foreach ($data as $key => $value) {
            if (isset($sensitive[$key])) {
                $data[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $data[$key] = $this->redactSensitiveData($value);
            }
        }

        return $data;
    }
}
