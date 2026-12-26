<?php
namespace App\Filament\Resources\UserSubscriptions;
use App\Filament\Resources\UserSubscriptions\Pages;
use App\Models\UserSubscription;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: subscriptions). */
class UserSubscriptionResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['مالی', 'اشتراک‌ها', 1];
    protected static ?string $model = UserSubscription::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';
    protected static ?string $navigationLabel = 'اشتراک کاربران';
    protected static ?string $modelLabel = 'اشتراک';
    protected static ?string $pluralModelLabel = 'اشتراک‌ها';
    protected static ?string $slug = 'user-subscriptions';
    protected static ?int $navigationSort = 64;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return static::inCustomerPanel(); } // v19: PDF menu in /customer only
    public static function canAccess(): bool { return static::inCustomerPanel() ? \App\Support\ClientPermissions::currentClientCan('finance', 'view') : \App\Support\Modules::enabled('subscriptions'); } // v19
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('user_id')->label('کاربر')->relationship('user','name')->searchable()->required(),
        Forms\Components\Select::make('plan_id')->label('پلن')->relationship('plan','name')->searchable()->required(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(UserSubscription::STATUSES)->required(),
        Forms\Components\DateTimePicker::make('starts_at')->label('شروع')->nullable(),
        Forms\Components\DateTimePicker::make('current_period_end')->label('پایان دوره')->nullable(),
        Forms\Components\Toggle::make('cancel_at_period_end')->label('لغو در پایان دوره'),
        Forms\Components\Toggle::make('auto_renew')->label('تمدید خودکار'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('user.name')->label('کاربر')->placeholder('—'),
        Tables\Columns\TextColumn::make('plan.name')->label('پلن')->placeholder('—'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\TextColumn::make('current_period_end')->label('پایان دوره')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListUserSubscriptions::route('/'), 'create' => Pages\CreateUserSubscription::route('/create'), 'edit' => Pages\EditUserSubscription::route('/{record}/edit')]; }
}
