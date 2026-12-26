<?php
namespace App\Filament\Pages;

use App\Models\Site;
use App\Support\ClientAccount;
use App\Support\ClientDelivery;
use App\Support\CurrentSite;
use App\Support\SiteExporter;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Delivery checklist (v9): is this client site ready to hand over?
 * Scored from real data; each item links to the page that fixes it.
 * Plus a one-click delivery-package export (no secrets inside).
 */
class DeliveryChecklist extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationLabel = 'چک‌لیست تحویل به مشتری';
    protected static ?string $title = 'چک‌لیست تحویل سایت به مشتری';
    protected static string|\UnitEnum|null $navigationGroup = 'تحویل و انتشار';
    protected static ?int $navigationSort = 4;
    protected string $view = 'filament.pages.delivery-checklist';

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() === true;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function getChecklist(): array
    {
        return ClientDelivery::checklist();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('setDomain')->label('ست‌کردن دامنه مشتری')->icon('heroicon-o-globe-alt')
                ->form([Forms\Components\TextInput::make('domain')->label('دامنه کامل سایت مشتری')
                    ->placeholder('mihansangshekan.com')->required()
                    ->default(fn () => $this->currentSite()?->domain)
                    ->helperText('اسلاگ‌ها و لینک‌های پیش‌فرض (localhost) خودکار با این دامنه ست می‌شوند؛ لینک عکس‌ها relative می‌ماند.')])
                ->action(fn (array $data) => $this->setDomain($data['domain'])),
            Action::make('exportZip')->label('خروجی زیپ سایت (تحویل مشتری)')->icon('heroicon-o-archive-box-arrow-down')
                ->color('success')
                ->form([Forms\Components\TextInput::make('domain')->label('دامنه کامل سایت مشتری')
                    ->placeholder('mihansangshekan.com')->required()
                    ->default(fn () => $this->currentSite()?->domain)
                    ->helperText('زیپ مستقل همین سایت: کد پروژه + پنل مشتری + داده و مدیای همین سایت. سایت‌های دیگر و سکرت‌ها داخلش نیستند.')])
                ->action(fn (array $data) => $this->exportZip($data['domain'])),
            Action::make('clientAccount')->label('حساب پنل مشتری')->icon('heroicon-o-key')
                ->color('warning')
                ->form([
                    Forms\Components\TextInput::make('name')->label('نام صاحب سایت')->maxLength(120)
                        ->default(fn () => $this->currentSite() ? ClientAccount::forSite($this->currentSite())?->name : null),
                    Forms\Components\TextInput::make('username')->label('نام کاربری پنل مشتری')->required()
                        ->maxLength(60)->extraInputAttributes(['dir' => 'ltr', 'style' => 'text-align:left'])
                        ->default(fn () => $this->currentSite() ? ClientAccount::forSite($this->currentSite())?->username : null)
                        ->helperText('هر سایت ورود جدا دارد؛ مشتری با همین نام کاربری وارد /customer می‌شود.'),
                    // fix111: the saved password is hashed and can never be
                    // shown; say so clearly with masked dots instead of an
                    // empty field that looks like nothing was saved.
                    Forms\Components\Placeholder::make('password_status')->label('وضعیت رمز')
                        ->content('●●●●●●●● — رمز قبلاً ذخیره شده است و به‌صورت هش‌شده نگهداری می‌شود؛ برای امنیت نمایش داده نمی‌شود.')
                        ->visible(fn () => $this->currentSite()
                            && ClientAccount::forSite($this->currentSite()) !== null),
                    Forms\Components\TextInput::make('password')
                        ->label(fn () => $this->currentSite()
                            && ClientAccount::forSite($this->currentSite())
                            ? 'رمز جدید پنل مشتری (فقط اگر می‌خواهید عوض شود)' : 'رمز پنل مشتری')
                        ->password()->revealable()
                        ->placeholder(fn () => $this->currentSite()
                            && ClientAccount::forSite($this->currentSite())
                            ? '●●●●●●●● (ذخیره شده — خالی بگذارید تا همان بماند)' : null)
                        ->minLength(8)->maxLength(120)
                        ->helperText(fn () => $this->currentSite()
                            && ClientAccount::forSite($this->currentSite())
                            ? 'رمز فعلی ذخیره شده است؛ این فیلد را خالی بگذارید تا همان رمز بماند، یا رمز جدید بنویسید تا جایگزین شود.'
                            : 'برای ساخت حساب لازم است (حداقل ۸ حرف). رمز هش می‌شود و هیچ‌جا نمایش داده نمی‌شود.'),
                ])
                ->action(fn (array $data) => $this->setClientAccount($data)),
            Action::make('exportPackage')->label('خروجی بسته تحویل (JSON)')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => $this->exportPackage()),
            Action::make('previewSite')->label('پیش‌نمایش سایت')->icon('heroicon-o-eye')
                ->action(fn () => redirect()->to(\App\Support\ThemeStudio::startPreview(\App\Support\Theme::active()))),
        ];
    }

    /** fix-33: delete one demo page/product right here (no edit link). */
    public function deleteDemo(string $type, int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $class = match ($type) {
            'page' => \App\Models\Page::class,
            'product' => \App\Models\Product::class,
            default => null,
        };
        // fix-110: find the row without the domain-based site scope —
        // the checklist lists the builder session site's demo content,
        // which Product::find() could not see on 127.0.0.1, so the
        // delete hit another site's copy and this site's came back.
        $model = $class ? $class::withoutGlobalScope('site')->find($id) : null;
        // Only ever delete records that are really demo/sample content.
        $isDemo = $model && (str_contains(strtolower((string) $model->slug), 'demo')
            || str_contains((string) $model->title, 'نمونه'));
        $site = $this->currentSite();
        $belongs = $model && (!$site
            || (int) $model->site_id === (int) $site->id
            || ($site->is_primary && $model->site_id === null));
        if (!$isDemo || !$belongs) {
            Notification::make()->title('این مورد محتوای نمونه نیست و حذف نشد')->danger()->send();
            return;
        }
        $title = (string) $model->title;
        $slug = (string) $model->slug;
        // Remove every duplicate of the same demo slug on this site too,
        // so a second copy cannot resurface in the checklist.
        // HasUniqueSlug suffixes same-site duplicates (…-demo-2), so
        // match the suffixed copies as well as the exact slug.
        $deleted = $class::withoutGlobalScope('site')
            ->where(fn ($q) => $q->where('slug', $slug)->orWhere('slug', 'like', $slug.'-%'))
            ->when($site, fn ($q) => $q->where(fn ($w) => $site->is_primary
                ? $w->where('site_id', $site->id)->orWhereNull('site_id')
                : $w->where('site_id', $site->id)))
            ->delete();
        // Tombstone: re-applying the industry profile must not recreate
        // demo content the builder deliberately deleted (fix-110).
        $key = ($site && !$site->is_primary ? "site:{$site->id}:" : '')
            ."demo_deleted_{$type}_{$slug}";
        \App\Models\Setting::set($key, '1', 'general');
        \App\Support\ActivityLogger::log('delivery.demo_deleted', null, 'محتوای نمونه حذف شد: '.$title);
        Notification::make()->title('«'.$title.'» حذف شد')->success()->send();
    }

    public function currentSite(): ?Site
    {
        $id = session('arman_current_site_id');
        return ($id ? Site::find($id) : null) ?? CurrentSite::get() ?? Site::primary();
    }

    public function setDomain(string $domain): void
    {
        abort_unless(static::canAccess(), 403);
        $site = $this->currentSite();
        abort_unless($site, 404);
        try {
            $result = SiteExporter::applyDomain($site, $domain);
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
            return;
        }
        $body = $result['settings'].' تنظیم و '.$result['rows'].' رکورد به‌روز شد.';
        if (!empty($result['warning'])) $body .= ' '.$result['warning'];
        Notification::make()->title('دامنه '.$result['domain'].' ست شد')
            ->body($body)->success()->send();
    }

    public function exportZip(string $domain)
    {
        abort_unless(static::canAccess(), 403);
        $site = $this->currentSite();
        abort_unless($site, 404);
        try {
            $path = SiteExporter::exportZip($site, $domain);
        } catch (\Throwable $e) {
            Notification::make()->title('خروجی زیپ ناموفق بود')->body($e->getMessage())->danger()->send();
            return null;
        }
        \App\Support\ActivityLogger::log('delivery.zip_exported', null, 'زیپ سایت مشتری خروجی گرفته شد');
        return response()->download($path, basename($path))->deleteFileAfterSend(true);
    }

    public function setClientAccount(array $data): void
    {
        abort_unless(static::canAccess(), 403);
        $site = $this->currentSite();
        abort_unless($site, 404);
        try {
            $user = ClientAccount::setCredentials($site, (string) ($data['name'] ?? ''),
                (string) $data['username'], $data['password'] ?? null);
        } catch (\Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
            return;
        }
        Notification::make()->title('حساب پنل مشتری ست شد')
            ->body('نام کاربری: '.$user->username.' — مشتری با همین نام کاربری و رمز تعیین‌شده وارد /customer می‌شود.')
            ->success()->send();
    }

    public function exportPackage()
    {
        abort_unless(static::canAccess(), 403);
        $package = ClientDelivery::exportPackage();
        \App\Support\ActivityLogger::log('delivery.exported', null, 'بسته تحویل مشتری خروجی گرفته شد');
        return response()->streamDownload(
            fn () => print(json_encode($package, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)),
            'arman-client-delivery.json',
            ['Content-Type' => 'application/json']
        );
    }
}
