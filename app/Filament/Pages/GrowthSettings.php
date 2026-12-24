<?php
namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\Ai\ContentAssistant;
use App\Support\GrowthModules;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * v5 growth switches: supplementary modules, analytics on/off and the
 * optional AI assistant (off by default; API key stored encrypted and
 * never shown back — leave the field empty to keep the stored key).
 */
class GrowthSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rocket-launch';
    protected static ?string $navigationLabel = 'رشد و ماژول‌های تکمیلی';
    protected static ?string $title = 'تنظیمات رشد (نسخه ۵)';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    protected static ?int $navigationSort = 46;
    protected string $view = 'filament.pages.growth-settings';

    public ?array $data = [];

    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $values = [];
        foreach (array_keys(GrowthModules::MODULES) as $key) {
            $values['module_'.$key] = GrowthModules::enabled($key);
        }
        $values['ai_enabled'] = filter_var(Setting::get('ai_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        $values['ai_base_url'] = Setting::get('ai_base_url', 'https://api.openai.com/v1');
        $values['ai_model'] = Setting::get('ai_model', 'gpt-4o-mini');
        $values['ai_api_key'] = ''; // never render the stored key
        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $modules = [];
        foreach (GrowthModules::MODULES as $key => [$label, $default]) {
            $modules[] = Forms\Components\Toggle::make('module_'.$key)->label($label);
        }
        return $schema->components([
            Section::make('ماژول‌های تکمیلی نسخه ۵')
                ->description('خاموش‌کردن ماژول، روت‌ها و منوی پنل آن را می‌بندد؛ داده‌ها حذف نمی‌شوند.')
                ->schema($modules)->columns(2),
            Section::make('دستیار محتوای هوش مصنوعی (اختیاری)')
                ->description('پیش‌فرض خاموش است. تا وقتی روشن نشود و کلید نداشته باشد، هیچ درخواستی به بیرون ارسال نمی‌شود. خروجی فقط پیش‌نویسِ نیازمند تأیید انسان است و هرگز خودکار منتشر نمی‌شود.')
                ->schema([
                    Forms\Components\Toggle::make('ai_enabled')->label('روشن‌کردن دستیار هوش مصنوعی'),
                    Forms\Components\TextInput::make('ai_api_key')->label('کلید API')
                        ->password()->revealable(false)->autocomplete('new-password')
                        ->helperText(ContentAssistant::hasApiKey()
                            ? 'کلید ذخیره شده است (رمزنگاری‌شده). برای تعویض، کلید جدید را وارد کنید؛ خالی یعنی همان قبلی بماند.'
                            : 'کلیدی ذخیره نشده است. کلید با Crypt رمزنگاری و ذخیره می‌شود و دیگر نمایش داده نمی‌شود.'),
                    Forms\Components\TextInput::make('ai_base_url')->label('آدرس پایه ارائه‌دهنده (سازگار با OpenAI)')
                        ->url()->maxLength(300)->helperText('مثلاً https://api.openai.com/v1'),
                    Forms\Components\TextInput::make('ai_model')->label('نام مدل')->maxLength(120),
                ])->columns(2),
        ])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        // v6 SSRF guard: the AI base URL must be https on an allowlisted
        // public host (config arman.security.outbound.ai_allowed_hosts).
        $aiUrl = $data['ai_base_url'] ?: 'https://api.openai.com/v1';
        $guard = \App\Services\Security\OutboundUrlGuard::aiEndpoint($aiUrl);
        if (!$guard['ok']) {
            Notification::make()->danger()->title('آدرس ارائه‌دهنده هوش مصنوعی مجاز نیست')
                ->body($guard['reason'].' دامنه‌های مجاز را در ARMAN_AI_ALLOWED_HOSTS تنظیم کنید.')
                ->send();
            return;
        }
        foreach (array_keys(GrowthModules::MODULES) as $key) {
            GrowthModules::setEnabled($key, (bool) ($data['module_'.$key] ?? false));
        }
        Setting::set('ai_enabled', !empty($data['ai_enabled']) ? '1' : '0', 'ai');
        Setting::set('ai_base_url', $aiUrl, 'ai');
        Setting::set('ai_model', $data['ai_model'] ?: 'gpt-4o-mini', 'ai');
        if (filled($data['ai_api_key'] ?? null)) {
            ContentAssistant::storeApiKey($data['ai_api_key']);
        }
        Notification::make()->title('تنظیمات رشد ذخیره شد')->success()->send();
    }
}
