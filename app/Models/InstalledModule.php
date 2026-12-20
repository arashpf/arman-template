<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A third-party module package uploaded as ZIP (v5). Lifecycle:
 * quarantined (extracted under storage/app/modules-quarantine/{slug}, scanned,
 * never executed) -> active (moved to storage/app/modules/{slug} by a super
 * admin who explicitly confirms trust) -> disabled (moved back to
 * quarantine) -> deleted. v6: App\Services\Modules\ModuleLoader loads
 * ONLY active packages whose tree checksum still matches the value
 * recorded here; quarantined/disabled code is never autoloaded.
 */
class InstalledModule extends Model
{
    use HasFactory;
    public const STATUS_QUARANTINED = 'quarantined';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_DISABLED = 'disabled';
    public const STATUSES = [self::STATUS_QUARANTINED, self::STATUS_ACTIVE, self::STATUS_DISABLED];

    protected $fillable = [
        'name', 'slug', 'version', 'core_version', 'status', 'path',
        'manifest', 'scan_report', 'installed_by', 'activated_at',
        'checksum', 'activated_by', 'trust_confirmed_at', 'last_error',
    ];
    protected $casts = [
        'manifest' => 'array',
        'scan_report' => 'array',
        'activated_at' => 'datetime',
        'trust_confirmed_at' => 'datetime',
    ];

    public function installer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'installed_by');
    }

    public function activator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    /** Manifest value with a default (provider, namespace, routes, ...). */
    public function manifestValue(string $key, mixed $default = null): mixed
    {
        return ((array) $this->manifest)[$key] ?? $default;
    }

    public function isQuarantined(): bool { return $this->status === self::STATUS_QUARANTINED; }
    public function isActive(): bool { return $this->status === self::STATUS_ACTIVE; }

    /** Critical scan findings block activation (see ModulePackageInstaller). */
    public function hasCriticalFindings(): bool
    {
        foreach ((array) ($this->scan_report['findings'] ?? []) as $finding) {
            if (($finding['severity'] ?? null) === 'critical') return true;
        }
        return false;
    }
}
