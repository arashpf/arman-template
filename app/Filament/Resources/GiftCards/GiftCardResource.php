<?php
namespace App\Filament\Resources\GiftCards;
use App\Filament\Resources\GiftCards\Pages;
use App\Models\GiftCard;
use App\Models\Site;
use App\Services\Commerce\GiftCardService;
use App\Support\Persian;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Gift cards (v5). Creating a card goes through GiftCardService so codes
 * are generated/normalised consistently; balance is read-only in the form
 * (spending/refunds happen through the service, never by editing a field).
 */
class GiftCardResource extends Resource
{
    protected static ?string $model = GiftCard::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-gift';
    protected static ?string $navigationLabel = 'کارت‌های هدیه';
    protected static ?string $modelLabel = 'کارت هدیه';
    protected static ?string $pluralModelLabel = 'کارت‌های هدیه';
    protected static ?string $slug = 'gift-cards';
    protected static ?int $navigationSort = 24;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        return method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('code')->label('کد کارت')
                ->helperText('خالی بگذارید تا کد امن به‌صورت خودکار ساخته شود.')
                ->maxLength(40)
                ->disabled(fn (?GiftCard $record) => $record !== null)
                ->dehydrated(fn (?GiftCard $record) => $record === null),
            Forms\Components\TextInput::make('initial_amount')->label('مبلغ اولیه (تومان)')
                ->numeric()->integer()->minValue(1000)->required()
                ->disabled(fn (?GiftCard $record) => $record !== null)
                ->dehydrated(fn (?GiftCard $record) => $record === null),
            Forms\Components\TextInput::make('balance')->label('موجودی فعلی (تومان)')
                ->numeric()->disabled()->dehydrated(false)
                ->visible(fn (?GiftCard $record) => $record !== null),
            Forms\Components\Select::make('status')->label('وضعیت')
                ->options(GiftCard::STATUSES)->default('active')->required(),
            Forms\Components\Select::make('site_id')->label('سایت')->searchable()->nullable()
                ->options(fn () => Site::query()->pluck('name', 'id'))
                ->helperText('خالی یعنی همه سایت‌ها.'),
            Forms\Components\TextInput::make('recipient_name')->label('نام گیرنده')->maxLength(120)->nullable(),
            Forms\Components\TextInput::make('recipient_email')->label('ایمیل گیرنده')->email()->maxLength(160)->nullable(),
            Forms\Components\Textarea::make('message')->label('پیام روی کارت')->rows(2)->nullable()->columnSpanFull(),
            Forms\Components\DateTimePicker::make('expires_at')->label('تاریخ انقضا')->nullable(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('کد')
                    ->formatStateUsing(fn ($s, GiftCard $r) => $r->displayCode())
                    ->searchable()->copyable(),
                Tables\Columns\TextColumn::make('initial_amount')->label('مبلغ اولیه')
                    ->formatStateUsing(fn ($s) => Persian::price($s)),
                Tables\Columns\TextColumn::make('balance')->label('موجودی')
                    ->formatStateUsing(fn ($s) => Persian::price($s))->sortable(),
                Tables\Columns\TextColumn::make('status')->label('وضعیت')
                    ->formatStateUsing(fn ($s, GiftCard $r) => $r->statusLabel())
                    ->badge()
                    ->color(fn (GiftCard $r) => $r->isUsable() ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('recipient_name')->label('گیرنده')
                    ->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('expires_at')->label('انقضا')
                    ->dateTime('Y-m-d H:i')->placeholder('بدون انقضا')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->label('صدور')
                    ->dateTime('Y-m-d H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(GiftCard::STATUSES),
                Tables\Filters\SelectFilter::make('site_id')->label('سایت')
                    ->options(fn () => Site::query()->pluck('name', 'id')),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Actions\Action::make('disable')->label('غیرفعال‌کردن')->icon('heroicon-o-no-symbol')
                    ->color('danger')->requiresConfirmation()
                    ->visible(fn (GiftCard $r) => $r->status === 'active')
                    ->action(function (GiftCard $record): void {
                        GiftCardService::setStatus($record, 'disabled');
                        Notification::make()->title('کارت هدیه غیرفعال شد.')->success()->send();
                    }),
                Actions\Action::make('enable')->label('فعال‌کردن')->icon('heroicon-o-check-circle')
                    ->visible(fn (GiftCard $r) => $r->status === 'disabled' && (int) $r->balance > 0)
                    ->action(function (GiftCard $record): void {
                        GiftCardService::setStatus($record, 'active');
                        Notification::make()->title('کارت هدیه فعال شد.')->success()->send();
                    }),
                Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGiftCards::route('/'),
            'create' => Pages\CreateGiftCard::route('/create'),
            'edit' => Pages\EditGiftCard::route('/{record}/edit'),
        ];
    }
}
