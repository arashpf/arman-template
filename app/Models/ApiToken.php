<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
class ApiToken extends Model
{
    protected $fillable = ['user_id','site_id','name','token_hash','abilities','last_used_at','last_used_ip','expires_at','revoked_at'];
    protected $casts = ['abilities'=>'array','last_used_at'=>'datetime','expires_at'=>'datetime','revoked_at'=>'datetime'];
    /** Known scopes (abilities). '*' = all; legacy 'write' still works. */
    public const SCOPES = ['read','write','v1:read','orders:read','leads:write','profile:read'];
    protected $hidden = ['token_hash'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    /** Create a token; the plain value is returned once and never stored. */
    public static function issue(User $user, string $name, array $abilities = ['write'], ?\DateTimeInterface $expiresAt = null, ?int $siteId = null): array
    {
        $plain = Str::random(48);
        $values = [
            'user_id' => $user->id, 'name' => $name,
            'token_hash' => hash('sha256', $plain), 'abilities' => $abilities,
            'expires_at' => $expiresAt,
        ];
        // Guarded so issuing still works before the v7 migration runs.
        if (\Illuminate\Support\Facades\Schema::hasColumn('api_tokens', 'site_id')) {
            $values['site_id'] = $siteId;
        }
        $token = static::create($values);
        return [$token, $plain];
    }
    public static function findByPlain(string $plain): ?self
    {
        if ($plain === '') return null;
        $token = static::where('token_hash', hash('sha256', $plain))->first();
        if (!$token) return null;
        if ($token->expires_at && $token->expires_at->isPast()) return null;
        if (!empty($token->revoked_at)) return null;
        return $token;
    }
    public function can(string $ability): bool
    {
        $abilities = (array) $this->abilities;
        if (in_array('*', $abilities, true) || in_array($ability, $abilities, true)) return true;
        // Legacy 'write' tokens keep working for v1 write scopes.
        return $ability !== 'read' && !str_ends_with($ability, ':read')
            && in_array('write', $abilities, true);
    }
    /** Scope alias (v7 terminology). */
    public function hasScope(string $scope): bool { return $this->can($scope); }
    public function isUsable(): bool
    {
        return empty($this->revoked_at)
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
    /** Token bound to one site only works on that site (null = any). */
    public function usableOnSite(?int $siteId): bool
    {
        return empty($this->site_id) || $siteId === null || (int) $this->site_id === (int) $siteId;
    }
    public function revoke(): void
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn('api_tokens', 'revoked_at')) {
            $this->forceFill(['revoked_at' => now()])->saveQuietly();
        } else {
            $this->delete();
        }
    }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
}
