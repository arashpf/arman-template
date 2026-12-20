<?php
namespace App\Models;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;
    protected $fillable = ['name','email','password','is_admin','role','phone','site_id','is_b2b'];
    public const ROLES = ['admin'=>'مدیر','editor'=>'ویراستار محتوا','shop_manager'=>'مدیر فروشگاه','author'=>'نویسنده','customer'=>'مشتری','partner'=>'همکار / B2B'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array
    {
        return ['email_verified_at'=>'datetime','password'=>'hashed','is_admin'=>'boolean','is_b2b'=>'boolean','wallet_balance'=>'integer','loyalty_points_balance'=>'integer'];
    }
    /** Per-site roles in the site_user pivot (v5 multisite). */
    public const SITE_ROLES = ['owner'=>'مالک سایت','admin'=>'مدیر سایت','editor'=>'ویراستار','shop_manager'=>'مدیر فروشگاه','author'=>'نویسنده'];

    public function sites(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'site_user')->withPivot('role')->withTimestamps();
    }

    /** Global super admin: the is_admin flag itself, not a per-site role. */
    public function isSuperAdmin(): bool { return $this->is_admin === true; }

    /** Role of this user on one site (null = not a member). Legacy users.site_id counts as admin of that site. */
    public function siteRole(Site|int|null $site): ?string
    {
        if ($site === null) return null;
        $siteId = $site instanceof Site ? $site->id : $site;
        if ($this->isSuperAdmin()) return 'owner';
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('site_user')) {
                $role = $this->sites()->where('sites.id', $siteId)->first()?->pivot?->role;
                if ($role) return $role;
            }
        } catch (\Throwable) {
            // Pre-migration installs fall through to the legacy column below.
        }
        return (int) ($this->site_id ?? 0) === (int) $siteId && $siteId ? 'admin' : null;
    }

    public function isSiteAdmin(Site|int|null $site): bool
    {
        return in_array($this->siteRole($site), ['owner', 'admin'], true);
    }

    public function canAccessSite(Site|int|null $site, string ...$roles): bool
    {
        $role = $this->siteRole($site);
        if ($role === null) return false;
        return $roles === [] || in_array($role, $roles, true);
    }

    public function role(): string
    {
        // is_admin stays authoritative for installs created before roles existed.
        if ($this->is_admin === true) return 'admin';
        return $this->role ?: 'customer';
    }
    public function hasRole(string ...$roles): bool { return in_array($this->role(), $roles, true); }
    public function isAdmin(): bool { return $this->role() === 'admin'; }
    public function canAccessPanel(Panel $panel): bool
    {
        // Customers never enter /admin; staff roles do (unchanged pre-v5 rule).
        if ($this->hasRole('admin', 'editor', 'shop_manager', 'author')) return true;
        // v5: a member of any site with a managerial per-site role may enter
        // too. Guarded so pre-migration installs keep the old behaviour.
        try {
            return \Illuminate\Support\Facades\Schema::hasTable('site_user')
                && $this->sites()->wherePivotIn('role', ['owner', 'admin', 'editor', 'shop_manager'])->exists();
        } catch (\Throwable) {
            return false;
        }
    }
    public function orders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Order::class);
    }
    // V5 wallet / loyalty (balances are cached on the user row; the ledger
    // tables are the audit trail — mutate only via the Commerce services).
    public function walletTransactions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WalletTransaction::class)->latest('id');
    }
    public function loyaltyPoints(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LoyaltyPoint::class)->latest('id');
    }
    public function walletBalance(): int { return (int) ($this->wallet_balance ?? 0); }
    public function loyaltyBalance(): int { return (int) ($this->loyalty_points_balance ?? 0); }
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if (($user->role ?? null) === 'admin') $user->is_admin = true;
            elseif ($user->isDirty('role') && $user->role !== 'admin' && $user->getOriginal('role') === 'admin') $user->is_admin = false;
        });
    }
}
