<?php
namespace App\Filament\Pages;
use App\Models\Media;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
class Settings extends Page implements HasForms
{
    use InteractsWithForms;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'تنظیمات سایت';
    protected static string|\UnitEnum|null $navigationGroup = 'تنظیمات';
    protected static ?string $title = 'تنظیمات سایت';
    protected string $view = 'filament.pages.settings';
    public ?array $data = [];
    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $values = [];
        foreach (config('site_settings') as $fields) foreach ($fields as $key => $meta) {
            // Secret values are never sent back to the browser.
            $values[$key] = in_array($key, Setting::ENCRYPTED_KEYS, true) ? '' : Setting::get($key, '');
        }
        $this->form->fill($values);
    }
    public function form(Schema $schema): Schema
    {
        $groups = ['general'=>'عمومی','brand'=>'هویت برند','theme'=>'قالب و گرافیک','header'=>'هدر','footer'=>'فوتر','contact'=>'تماس','commerce'=>'تجارت و سبد خرید','payment'=>'پرداخت و مالیات','seo'=>'سئو و آنالیتیکس','operations'=>'بهره‌برداری'];
        $sections = [];
        foreach (config('site_settings') as $group => $fields) {
            $components = [];
            foreach ($fields as $key => $meta) {
                $field = match ($meta['type']) {
                    'textarea','code','json' => Forms\Components\Textarea::make($key)->rows($meta['type'] === 'textarea' ? 3 : 8),
                    'media' => Forms\Components\Select::make($key)->searchable()
                        ->options(fn () => Media::where('mime_type', 'like', 'image/%')->where('mime_type', '!=', 'image/svg+xml')->pluck('filename', 'id')),
                    'color' => Forms\Components\ColorPicker::make($key)->hex(),
                    'password' => Forms\Components\TextInput::make($key)->password()
                        ->placeholder(Setting::hasEncryptedValue($key) ? '•••••••• (برای تغییر، مقدار جدید را وارد کنید)' : 'مقدار را وارد کنید')
                        ->helperText('خالی بگذارید تا مقدار فعلی حفظ شود. مقدار به‌صورت رمزنگاری‌شده ذخیره می‌شود.')
                        ->dehydrated(fn ($state) => filled($state)),
                    'select' => Forms\Components\Select::make($key)->options($key === 'active_theme' ? \App\Support\Theme::options() : ($meta['options'] ?? [])),
                    'toggle' => Forms\Components\Toggle::make($key),
                    'email' => Forms\Components\TextInput::make($key)->email(),
                    'number' => Forms\Components\TextInput::make($key)->numeric(),
                    default => Forms\Components\TextInput::make($key),
                };
                $field->label($meta['label'])->validationAttribute($meta['label']);
                if (!empty($meta['rules'])) $field->rules($meta['rules']);
                // Commerce/payment keys carry Persian guidance in config;
                // the dedicated CommerceSettings page is the friendlier editor.
                if (!empty($meta['help'])) $field->helperText($meta['help']);
                if (!empty($meta['placeholder']) && method_exists($field, 'placeholder')) $field->placeholder($meta['placeholder']);
                $components[] = $field;
            }
            $sections[] = Section::make($groups[$group] ?? $group)->schema($components)->columns(2);
        }
        return $schema->components($sections)->statePath('data');
    }
    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        // v6: only keys declared in config/site_settings may be written,
        // even if the Livewire state is tampered with.
        $known = [];
        foreach (config('site_settings') as $g => $fields) {
            foreach (array_keys($fields) as $knownKey) $known[$knownKey] = $g;
        }
        foreach ($data as $key => $value) {
            if (!isset($known[$key])) continue;
            if (in_array($key, Setting::ENCRYPTED_KEYS, true) && blank($value)) continue;
            Setting::set($key, is_array($value) ? json_encode($value) : $value, $known[$key]);
        }
        Notification::make()->title('تنظیمات ذخیره شد')->success()->send();
    }
}
