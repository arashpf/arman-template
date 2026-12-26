<?php
namespace App\Filament\Resources\EmailTemplates;
use App\Filament\Resources\EmailTemplates\Pages;
use App\Models\EmailTemplate;
use App\Services\EmailTemplateRenderer;
use Filament\Actions; use Filament\Forms; use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class EmailTemplateResource extends Resource
{
    protected static ?string $model = EmailTemplate::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope-open';
    protected static ?string $navigationLabel = 'قالب‌های ایمیل';
    protected static ?string $modelLabel = 'قالب ایمیل';
    protected static ?string $pluralModelLabel = 'قالب‌های ایمیل';
    protected static ?string $slug = 'email-templates';
    protected static ?int $navigationSort = 61;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('key')->label('رویداد')->options(EmailTemplate::KEYS)->required()->live(),
        Forms\Components\Select::make('locale')->label('زبان')->options(['fa' => 'فارسی', 'en' => 'English'])->default('fa')->required(),
        Forms\Components\TextInput::make('subject')->label('موضوع')->required()->maxLength(255)->columnSpanFull()
            ->helperText('متغیرها با قالب {{ customer_name }} نوشته می‌شوند.'),
        Forms\Components\Textarea::make('body')->label('متن ایمیل')->required()->rows(10)->columnSpanFull()
            ->helperText('مقادیر متغیرها هنگام ارسال به‌صورت امن جایگزین می‌شوند؛ متغیر ناشناخته خالی می‌ماند.'),
        Forms\Components\TagsInput::make('variables')->label('متغیرهای این قالب')->columnSpanFull()
            ->helperText('فقط برای راهنمایی است؛ متغیرهای پیش‌فرض: order_paid: customer_name, order_number, total, site_name — quote_received: customer_name, product_title, site_name — booking_received: customer_name, service, preferred_date, site_name — lead_created: lead_name, lead_phone, lead_email, lead_source, lead_message'),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true)
            ->helperText('غیرفعال شود تا متن پیش‌فرض سیستم استفاده شود.'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('key')->label('رویداد')
            ->formatStateUsing(fn ($s) => EmailTemplate::KEYS[$s] ?? $s),
        Tables\Columns\TextColumn::make('locale')->label('زبان'),
        Tables\Columns\TextColumn::make('subject')->label('موضوع')->limit(60),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
        Tables\Columns\TextColumn::make('updated_at')->label('آخرین ویرایش')->dateTime('Y-m-d H:i'),
    ])->actions([
        Actions\Action::make('preview')->label('پیش‌نمایش')->icon('heroicon-o-eye')
            ->action(function (EmailTemplate $record): void {
                $sample = array_fill_keys(
                    EmailTemplateRenderer::defaults()[$record->key]['variables'] ?? ['site_name'],
                    'نمونه'
                );
                $rendered = EmailTemplateRenderer::render($record->key, $sample, $record->locale, $record->site_id);
                Notification::make()->title($rendered['subject'])
                    ->body(mb_substr($rendered['body'], 0, 500))->info()->persistent()->send();
            }),
        Actions\EditAction::make(), Actions\DeleteAction::make(),
    ]); }
    public static function getPages(): array { return ['index' => Pages\ListEmailTemplates::route('/'), 'create' => Pages\CreateEmailTemplate::route('/create'), 'edit' => Pages\EditEmailTemplate::route('/{record}/edit')]; }
}
