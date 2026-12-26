<?php
namespace App\Filament\Resources\Webhooks;
use App\Filament\Resources\Webhooks\Pages;
use App\Models\Webhook;
use App\Services\WebhookDispatcher;
use Filament\Actions; use Filament\Forms; use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class WebhookResource extends Resource
{
    protected static ?string $model = Webhook::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';
    protected static ?string $navigationLabel = 'وب‌هوک‌ها';
    protected static ?string $modelLabel = 'وب‌هوک';
    protected static ?string $pluralModelLabel = 'وب‌هوک‌ها';
    protected static ?string $slug = 'webhooks';
    protected static ?int $navigationSort = 60;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(120),
        Forms\Components\TextInput::make('url')->label('نشانی مقصد (URL)')->required()->url()->maxLength(500)
            ->helperText('رویدادها با POST و امضای HMAC-SHA256 در هدر X-Arman-Signature ارسال می‌شوند.'),
        Forms\Components\CheckboxList::make('events')->label('رویدادها')->options(Webhook::EVENTS)
            ->required()->columns(2)->columnSpanFull(),
        Forms\Components\TextInput::make('secret')->label('کلید امضا (secret)')->password()->revealable()
            ->maxLength(255)
            ->formatStateUsing(fn () => null) // never render the stored secret
            ->dehydrated(fn ($state) => filled($state))
            ->helperText('خالی بماند تا هنگام ساخت، کلید امن خودکار ساخته شود. در ویرایش، خالی یعنی بدون تغییر. کلید رمزنگاری‌شده ذخیره می‌شود.'),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('url')->label('مقصد')->limit(50),
        Tables\Columns\TextColumn::make('events')->label('رویدادها')->badge()
            ->formatStateUsing(fn ($s) => Webhook::EVENTS[$s] ?? $s),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
        Tables\Columns\TextColumn::make('failure_count')->label('خطاهای پیاپی'),
        Tables\Columns\TextColumn::make('last_triggered_at')->label('آخرین ارسال موفق')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->actions([
        Actions\Action::make('ping')->label('ارسال تست')->icon('heroicon-o-paper-airplane')
            ->action(function (Webhook $record): void {
                WebhookDispatcher::dispatchTo($record, 'webhook.ping', ['message' => 'Arman webhook test', 'webhook_id' => $record->id]);
                Notification::make()->title('رویداد تست در صف ارسال قرار گرفت.')->success()->send();
            }),
        Actions\EditAction::make(), Actions\DeleteAction::make(),
    ]); }
    public static function getPages(): array { return ['index' => Pages\ListWebhooks::route('/'), 'create' => Pages\CreateWebhook::route('/create'), 'edit' => Pages\EditWebhook::route('/{record}/edit')]; }
}
