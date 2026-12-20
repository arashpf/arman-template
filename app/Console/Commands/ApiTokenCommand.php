<?php
namespace App\Console\Commands;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Console\Command;
class ApiTokenCommand extends Command
{
    protected $signature = 'arman:api-token {email : ایمیل کاربر} {--name=cli : نام توکن} {--days=90 : اعتبار توکن به روز (۰ یعنی بدون انقضا)}';
    protected $description = 'ساخت توکن API (مقدار خام فقط یک بار نمایش داده می‌شود)';
    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (!$user) { $this->error('کاربر پیدا نشد.'); return self::FAILURE; }
        // v6: write tokens only for staff, with an expiry by default.
        if (!$user->hasRole('admin', 'editor', 'author', 'shop_manager')) {
            $this->error('توکن API فقط برای کاربران دارای نقش کارکنان صادر می‌شود.');
            return self::FAILURE;
        }
        [$token, $plain] = ApiToken::issue($user, (string) $this->option('name'));
        $days = max(0, (int) $this->option('days'));
        if ($days > 0) $token->forceFill(['expires_at' => now()->addDays($days)])->save();
        $this->info('توکن API (فقط همین یک بار نمایش داده می‌شود):');
        $this->line($plain);
        return self::SUCCESS;
    }
}
