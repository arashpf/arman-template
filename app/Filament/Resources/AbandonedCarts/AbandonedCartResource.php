<?php
namespace App\Filament\Resources\AbandonedCarts;
use App\Filament\Resources\AbandonedCarts\Pages;
use App\Models\AbandonedCart;
use App\Models\Site;
use App\Support\Persian;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema as DbSchema;
use Throwable;

/**
 * Carts whose owner left contact details but never ordered. Read-mostly:
 * follow up by phone/email, then mark recovered or delete stale rows.
 */
class AbandonedCartResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['سفارش‌ها', 'سبد خریدهای رها شده', 2];
    protected static ?string $model = AbandonedCart::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel = 'سبدهای رهاشده';
    protected static ?string $modelLabel = 'سبد رهاشده';
    protected static ?string $pluralModelLabel = 'سبدهای رهاشده';
    protected static ?string $slug = 'abandoned-carts';
    protected static ?int $navigationSort = 24;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return static::inCustomerPanel(); } // v19: PDF menu in /customer only

    public static function canAccess(): bool
    {
        if (static::inCustomerPanel()) return \App\Support\ClientPermissions::currentClientCan('orders', 'view'); // v19
        $user = Auth::user();
        if (!$user || !class_exists(AbandonedCart::class)) return false;
        try {
            if (!DbSchema::hasTable('abandoned_carts')) return false;
        } catch (Throwable) {
            return false;
        }
        return method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('name')->label('نام')->maxLength(120)->nullable(),
            Forms\Components\TextInput::make('phone')->label('تلفن')->maxLength(30)->nullable(),
            Forms\Components\TextInput::make('email')->label('ایمیل')->email()->maxLength(190)->nullable(),
            Forms\Components\Select::make('site_id')->label('سایت')->searchable()->nullable()
                ->options(fn () => Site::query()->pluck('name', 'id')),
            Forms\Components\TextInput::make('total')->label('جمع سبد (تومان)')
                ->numeric()->integer()->minValue(0)->disabled(),
            Forms\Components\TextInput::make('coupon_code')->label('کد تخفیف')->disabled(),
            Forms\Components\DateTimePicker::make('last_activity_at')->label('آخرین فعالیت')->disabled(),
            Forms\Components\DateTimePicker::make('recovered_at')->label('زمان بازیابی (تبدیل به سفارش)')->nullable(),
            Forms\Components\KeyValue::make('items')->label('اقلام سبد (snapshot)')
                ->keyLabel('کلید قلم')->valueLabel('جزئیات')->disabled()->columnSpanFull()
                ->helperText('نسخه ذخیره‌شده سبد در زمان رها شدن؛ فقط برای پیگیری فروش.'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->label('نام')->placeholder('—')->searchable(),
            Tables\Columns\TextColumn::make('phone')->label('تلفن')->placeholder('—')->searchable()
                ->url(fn (AbandonedCart $r) => $r->phone ? 'tel:'.preg_replace('/[^0-9+]/', '', (string) $r->phone) : null),
            Tables\Columns\TextColumn::make('email')->label('ایمیل')->placeholder('—')->searchable()->toggleable(),
            Tables\Columns\TextColumn::make('items_count')->label('اقلام')
                ->getStateUsing(fn (AbandonedCart $r) => is_array($r->items) ? count($r->items) : 0)
                ->formatStateUsing(fn ($s) => Persian::digits($s)),
            Tables\Columns\TextColumn::make('total')->label('جمع سبد')
                ->formatStateUsing(fn ($s) => Persian::price($s))->sortable(),
            Tables\Columns\TextColumn::make('last_activity_at')->label('آخرین فعالیت')
                ->dateTime('Y-m-d H:i')->sortable(),
            Tables\Columns\TextColumn::make('recovered_at')->label('وضعیت')->badge()
                ->formatStateUsing(fn ($s) => $s ? 'تبدیل به سفارش' : 'رهاشده'),
        ])
            ->filters([
                Tables\Filters\Filter::make('open')->label('فقط رهاشده‌ها')
                    ->query(fn (Builder $q) => $q->whereNull('recovered_at'))->default(),
                Tables\Filters\Filter::make('recovered')->label('فقط تبدیل‌شده‌ها')
                    ->query(fn (Builder $q) => $q->whereNotNull('recovered_at')),
            ])
            ->defaultSort('last_activity_at', 'desc')
            ->actions([
                Actions\Action::make('markRecovered')->label('علامت بازیابی')->icon('heroicon-o-check-circle')
                    ->visible(fn (AbandonedCart $r) => empty($r->recovered_at))
                    ->action(fn (AbandonedCart $record) => $record->update(['recovered_at' => now()])),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAbandonedCarts::route('/'), 'edit' => Pages\EditAbandonedCart::route('/{record}/edit')];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            if (!DbSchema::hasTable('abandoned_carts')) return null;
            $n = AbandonedCart::query()->whereNull('recovered_at')->count();
            return $n ? (string) $n : null;
        } catch (Throwable) {
            return null;
        }
    }
}
