<?php
namespace App\Filament\Pages;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
/** v13: central quick access to every custom code of the current site. */
class CustomCodes extends Page implements HasForms
{
    use InteractsWithForms;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-code-bracket';
    protected static ?string $navigationLabel = 'کدهای سفارشی';
    protected static ?string $title = 'کدهای سفارشی سایت';
    protected static string|\UnitEnum|null $navigationGroup = 'قالب و ظاهر';
    protected static ?int $navigationSort = 4;
    protected string $view = 'filament.pages.custom-codes';
    public ?array $data = [];
    public const FIELDS = [
        'home_custom_code' => 'کد صفحه اصلی (جایگزین کامل صفحه اصلی)',
        'header_custom_code' => 'کد هدر (جایگزین کامل هدر)',
        'footer_custom_code' => 'کد فوتر (جایگزین کامل فوتر)',
        'global_custom_css' => 'CSS سراسری',
        'global_custom_js' => 'JS سراسری',
        'head_custom_code' => 'کد داخل <head>',
        'body_end_custom_code' => 'کد قبل از </body>',
        'general_custom_code' => 'کد تزریقی بخش عمومی',
        'brand_custom_code' => 'کد تزریقی هویت برند',
        'theme_custom_code' => 'کد تزریقی قالب و رنگ‌ها',
        'commerce_custom_code' => 'کد تزریقی حالت فروش',
        'products_list_custom_code' => 'کد صفحه لیست محصولات (تزریقی)',
        'articles_list_custom_code' => 'کد صفحه لیست مقالات/وبلاگ (تزریقی)',
        'cart_custom_code' => 'کد صفحه سبد خرید (تزریقی)',
        'checkout_custom_code' => 'کد صفحه تسویه/پرداخت (تزریقی)',
        'contact_custom_code' => 'کد صفحه تماس (تزریقی)',
    ];
    public static function canAccess(): bool { return Auth::user()?->isAdmin() === true; }
    private function prefix(): string { $id=session('arman_current_site_id'); $site=$id?\App\Models\Site::find($id):null; if($site){\App\Support\CurrentSite::set($site); return $site->is_primary?'':"site:{$site->id}:";} return ''; }
    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $values = [];
        foreach (array_keys(self::FIELDS) as $key) $values[$key] = Setting::get($this->prefix().$key) ?? '';
        $this->form->fill($values);
    }
    public function form(Schema $schema): Schema
    {
        $components = [];
        foreach (self::FIELDS as $key => $label) {
            $field = Forms\Components\Textarea::make($key)->label($label)
                ->rows($key === 'home_custom_code' ? 16 : 10)
                ->maxLength($key === 'home_custom_code' ? 100000 : 50000)->columnSpanFull()
                ->helperText($key === 'home_custom_code'
                    ? 'اگر پر باشد، فقط محتوای صفحه اصلی همین سایت با همین کد HTML/CSS/JS جایگزین می‌شود و هدر و فوتر سر جایشان می‌مانند؛ خالی یعنی صفحه اصلی پیش‌فرض. برای اینکه مشتری بعداً از پنل خودش محتوا را عوض کند، به‌جای متن ثابت از {{hero.title}}، {{hero.text}}، {{site.phone}} و برای کارت محصولات از [[products]] و مقالات از [[articles]] استفاده کنید. PHP اجرا نمی‌شود.'
                    : 'خالی یعنی پیش‌فرض. بعد از ذخیره بلافاصله روی سایت فعلی اعمال می‌شود. شماره/ایمیل/لوگو را ثابت ننویسید؛ از {{site.phone}}، {{site.email}}، {{site.logo}} استفاده کنید تا از پنل مشتری قابل تغییر باشد. PHP اجرا نمی‌شود.');
            // fix-43: anchor target for the customizer «صفحه اصلی» shortcut.
            if ($key === 'home_custom_code') $field->id('home-custom-code');
            $components[] = $field;
        }
        return $schema->components([Section::make('همه کدهای سفارشی سایت فعلی')
            ->description('دسترسی سریع به همه کدها؛ کد هر برگه/محصول/مقاله در ویرایش همان مورد است.')
            ->schema($components)])->statePath('data');
    }
    protected function getHeaderActions(): array
    {
        return [Action::make('save')->label('ذخیره کدها')->icon('heroicon-o-check')->action(fn () => $this->save())];
    }
    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        foreach (array_merge($this->data ?? [], $this->form->getState()) as $key => $value) {
            if (!array_key_exists($key, self::FIELDS)) continue;
            Setting::set($this->prefix().$key, (string) $value, 'custom_code');
        }
        \App\Support\ActivityLogger::log('custom_codes.saved', null, 'کدهای سفارشی ذخیره شد');
        Notification::make()->title('کدها ذخیره و روی سایت اعمال شد')->success()->send();
    }
}
