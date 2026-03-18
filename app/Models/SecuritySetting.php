<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecuritySetting extends Model
{
    protected $fillable = [
        'tenant_id',
        'captcha_enabled',
        'failed_attempts_threshold',
        'captcha_trigger_attempts',
        'lockout_duration_minutes',
        'session_timeout_enabled',
        'session_timeout_minutes',
        'time_restriction_enabled',
        'ip_whitelist_enabled',
        'device_fingerprint_enabled',
        'allowed_login_hours',
    ];

    protected function casts(): array
    {
        return [
            'captcha_enabled' => 'bool',
            'session_timeout_enabled' => 'bool',
            'time_restriction_enabled' => 'bool',
            'ip_whitelist_enabled' => 'bool',
            'device_fingerprint_enabled' => 'bool',
            'allowed_login_hours' => 'json',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public static function getCurrent(?int $tenantId = null): self
    {
        return self::firstOrCreate(
            ['tenant_id' => $tenantId],
            [
                'captcha_enabled' => true,
                'failed_attempts_threshold' => 5,
                'captcha_trigger_attempts' => 3,
                'lockout_duration_minutes' => 30,
                'session_timeout_enabled' => true,
                'session_timeout_minutes' => 60,
            ]
        );
    }
}
