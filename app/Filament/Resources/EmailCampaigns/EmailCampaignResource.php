<?php
namespace App\Filament\Resources\EmailCampaigns;
use App\Filament\Resources\EmailCampaigns\Pages;
use App\Models\EmailCampaign;
use App\Models\Lead;
use App\Services\CampaignService;
use Filament\Notifications\Notification;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class EmailCampaignResource extends Resource
{
    protected static ?string $model = EmailCampaign::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationLabel = 'کمپین‌های ایمیلی';
    protected static ?string $modelLabel = 'کمپین ایمیلی';
    protected static ?string $pluralModelLabel = 'کمپین‌های ایمیلی';
    protected static ?string $slug = 'email-campaigns';
    protected static ?int $navigationSort = 12;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام کمپین (داخلی)')->required()->maxLength(190)->columnSpanFull(),
        Forms\Components\TextInput::make('subject')->label('موضوع ایمیل')->required()->maxLength(250)->columnSpanFull()
            ->helperText('متغیرها: {{ name }} {{ email }} {{ site_name }}'),
        Forms\Components\Textarea::make('body')->label('متن ساده ایمیل')->rows(6)->required()->columnSpanFull()
            ->helperText('نسخه متنی جایگزین؛ لینک لغو اشتراک خودکار به انتهای همه ایمیل‌ها اضافه می‌شود.'),
        Forms\Components\Textarea::make('body_html')->label('بدنه HTML (اختیاری)')->rows(10)->nullable()->columnSpanFull()
            ->helperText('HTML امن‌سازی می‌شود (اسکریپت/استایل حذف). متغیرها: {{ name }} {{ email }} {{ site_name }}. لینک‌ها برای آمار کلیک بازنویسی می‌شوند.'),
        Forms\Components\Select::make('segment.audience')->label('مخاطبان')->options(EmailCampaign::AUDIENCES)->default('subscribers')->required(),
        Forms\Components\TagsInput::make('segment.tags')->label('برچسب لید (هر کدام)')->helperText('فقط برای مخاطب لید؛ خالی یعنی همه.'),
        Forms\Components\Select::make('segment.lead_status')->label('وضعیت لید')->nullable()->options(Lead::STATUSES),
        Forms\Components\Select::make('segment.lead_type')->label('نوع لید')->nullable()->options(Lead::TYPES),
        Forms\Components\DateTimePicker::make('scheduled_at')->label('زمان‌بندی ارسال (اختیاری)')->nullable()
            ->helperText('اگر پر شود، دستور arman:growth-automations در آن زمان کمپین را در صف می‌گذارد.'),
        Forms\Components\Select::make('status')->label('وضعیت')->options(EmailCampaign::STATUSES)->default('draft')->disabled()->dehydrated(false),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('کمپین')->searchable(),
        Tables\Columns\TextColumn::make('subject')->label('موضوع')->limit(50)->toggleable(),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
            ->formatStateUsing(fn ($s) => EmailCampaign::STATUSES[$s] ?? $s)
            ->color(fn ($s) => match ($s) { 'sent' => 'success', 'failed','cancelled' => 'danger', 'queued','sending' => 'warning', default => 'gray' }),
        Tables\Columns\TextColumn::make('recipients_count')->label('گیرنده'),
        Tables\Columns\TextColumn::make('sent_count')->label('ارسال‌شده'),
        Tables\Columns\TextColumn::make('failed_count')->label('ناموفق'),
        Tables\Columns\TextColumn::make('opens_count')->label('بازشده')->toggleable(),
        Tables\Columns\TextColumn::make('clicks_count')->label('کلیک')->toggleable(),
        Tables\Columns\TextColumn::make('scheduled_at')->label('زمان‌بندی')->dateTime('Y-m-d H:i')->placeholder('—')->toggleable(),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->sortable(),
    ])->defaultSort('created_at','desc')
        ->actions([
            Actions\Action::make('previewRecipients')->label('شمارش گیرنده‌ها')->icon('heroicon-o-users')
                ->action(function (EmailCampaign $r): void {
                    $n = count(CampaignService::resolveRecipients($r));
                    Notification::make()->title($n.' گیرنده واجد شرایط')->body(CampaignService::mailConfigured() ? 'ایمیل سایت کانفیگ است.' : 'هشدار: ایمیل سایت کانفیگ نیست و ارسال انجام نمی‌شود.')->info()->send();
                }),
            Actions\Action::make('sendNow')->label('ارسال به صف')->icon('heroicon-o-paper-airplane')
                ->requiresConfirmation()->modalHeading('کمپین در صف ارسال قرار گیرد؟')
                ->visible(fn (EmailCampaign $r) => in_array($r->status, ['draft','failed'], true))
                ->action(function (EmailCampaign $r): void {
                    try {
                        $n = CampaignService::queue($r);
                        Notification::make()->title('کمپین برای '.$n.' گیرنده در صف ارسال قرار گرفت')->success()->send();
                    } catch (\Throwable $e) {
                        Notification::make()->title('ارسال انجام نشد')->body($e->getMessage())->danger()->send();
                    }
                }),
            Actions\EditAction::make(), Actions\DeleteAction::make(),
        ])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListEmailCampaigns::route('/'), 'create' => Pages\CreateEmailCampaign::route('/create'), 'edit' => Pages\EditEmailCampaign::route('/{record}/edit')]; }
}
