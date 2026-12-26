<?php
namespace App\Filament\Resources\SubscriptionPlans;
use App\Filament\Resources\SubscriptionPlans\Pages;
use App\Models\SubscriptionPlan;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: subscriptions). */
class SubscriptionPlanResource extends Resource
{
    protected static ?string $model = SubscriptionPlan::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';
    protected static ?string $navigationLabel = 'پلن‌های اشتراک';
    protected static ?string $modelLabel = 'پلن اشتراک';
    protected static ?string $pluralModelLabel = 'پلن‌های اشتراک';
    protected static ?string $slug = 'subscription-plans';
    protected static ?int $navigationSort = 63;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('subscriptions'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام پلن')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)->helperText('خالی بگذارید تا خودکار ساخته شود.'),
        Forms\Components\TextInput::make('price')->label('قیمت (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\TextInput::make('interval_days')->label('دوره (روز)')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\TextInput::make('trial_days')->label('آزمایشی (روز)')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Textarea::make('description')->label('توضیحات')->rows(4)->columnSpanFull(),
        Forms\Components\Textarea::make('features')->label('امکانات (JSON)')->rows(3)->columnSpanFull()->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE) : $state)->dehydrateStateUsing(fn ($state) => is_string($state) && trim($state) !== '' ? json_decode($state, true) : null),
        Forms\Components\Toggle::make('is_active')->label('فعال'),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('پلن')->searchable(),
        Tables\Columns\TextColumn::make('price')->label('قیمت')->numeric(),
        Tables\Columns\TextColumn::make('interval_days')->label('دوره (روز)')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListSubscriptionPlans::route('/'), 'create' => Pages\CreateSubscriptionPlan::route('/create'), 'edit' => Pages\EditSubscriptionPlan::route('/{record}/edit')]; }
}
