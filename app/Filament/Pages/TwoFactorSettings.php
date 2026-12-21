<?php
namespace App\Filament\Pages;
use App\Http\Middleware\EnsureTwoFactor;
use App\Services\TotpService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
/**
 * Per-user TOTP enrolment. The secret is shown once during enrolment and
 * 2FA only activates after a valid confirmation code, so nobody can lock
 * themselves (or another admin) out from this page.
 */
class TwoFactorSettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationLabel = 'تأیید دومرحله‌ای';
    protected static ?string $title = 'تأیید دومرحله‌ای (TOTP)';
    protected static string|\UnitEnum|null $navigationGroup = 'تنظیمات';
    protected static ?int $navigationSort = 62;
    protected string $view = 'filament.pages.two-factor-settings';

    public ?string $pendingSecret = null;
    public ?string $pendingUri = null;
    public string $confirmCode = '';
    public string $disableCode = '';
    public string $disablePassword = '';
    /** @var string[] shown once after generation */
    public array $recoveryCodes = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole('admin', 'editor', 'shop_manager', 'author') === true;
    }
    public function mount(): void { abort_unless(static::canAccess(), 403); }

    public function getViewData(): array
    {
        return ['enabled' => TotpService::isEnabled(Auth::user())];
    }

    public function beginEnrolment(): void
    {
        abort_unless(static::canAccess(), 403);
        if (TotpService::isEnabled(Auth::user())) {
            Notification::make()->title('تأیید دومرحله‌ای از قبل فعال است؛ ابتدا آن را غیرفعال کنید.')->warning()->send();
            return;
        }
        ['secret' => $this->pendingSecret, 'uri' => $this->pendingUri] = TotpService::beginEnrolment(Auth::user());
        $this->recoveryCodes = [];
    }

    public function confirmEnrolment(): void
    {
        abort_unless(static::canAccess(), 403);
        if (!TotpService::confirm(Auth::user(), $this->confirmCode)) {
            Notification::make()->title('کد درست نیست؛ دوباره تلاش کنید.')->danger()->send();
            return;
        }
        $this->recoveryCodes = TotpService::generateRecoveryCodes(Auth::user());
        $this->pendingSecret = $this->pendingUri = null;
        $this->confirmCode = '';
        EnsureTwoFactor::markVerified(request());
        Notification::make()->title('تأیید دومرحله‌ای فعال شد. کدهای بازیابی را در جای امن نگه دارید.')->success()->send();
    }

    public function regenerateRecoveryCodes(): void
    {
        abort_unless(static::canAccess(), 403);
        if (!TotpService::isEnabled(Auth::user())) return;
        $this->recoveryCodes = TotpService::generateRecoveryCodes(Auth::user());
        Notification::make()->title('کدهای بازیابی جدید ساخته شد؛ کدهای قبلی باطل شدند.')->success()->send();
    }

    public function disable(): void
    {
        abort_unless(static::canAccess(), 403);
        $user = Auth::user();
        $ok = TotpService::verifyForUser($user, $this->disableCode)
            || TotpService::verifyRecoveryCode($user, $this->disableCode)
            || ($this->disablePassword !== '' && Hash::check($this->disablePassword, $user->password));
        if (!$ok) {
            Notification::make()->title('برای غیرفعال‌کردن، کد برنامه احراز هویت یا رمز عبور درست لازم است.')->danger()->send();
            return;
        }
        TotpService::disable($user);
        $this->recoveryCodes = [];
        $this->disableCode = $this->disablePassword = '';
        Notification::make()->title('تأیید دومرحله‌ای غیرفعال شد.')->success()->send();
    }
}
