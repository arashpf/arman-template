<?php
namespace App\Filament\Resources\BookingServices;
use App\Filament\Resources\BookingServices\Pages;
use App\Models\BookingService;
use App\Models\BookingProvider;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class BookingServiceResource extends Resource
{
    protected static ?string $model = BookingService::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = 'خدمات قابل رزرو';
    protected static ?string $modelLabel = 'خدمت رزرو';
    protected static ?string $pluralModelLabel = 'خدمت‌های رزرو';
    protected static ?string $slug = 'booking-services';
    protected static ?int $navigationSort = 36;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\GrowthModules::enabled('calendar_booking'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('title')->label('عنوان خدمت')->required()->maxLength(190),
        Forms\Components\Select::make('provider_id')->label('ارائه‌دهنده')->nullable()->searchable()
            ->options(fn () => BookingProvider::pluck('name','id')),
        Forms\Components\TextInput::make('duration_minutes')->label('مدت هر بازه (دقیقه)')->numeric()->integer()->minValue(5)->maxValue(480)->default(30)->required(),
        Forms\Components\TextInput::make('capacity')->label('ظرفیت هر بازه')->numeric()->integer()->minValue(1)->maxValue(100)->default(1)->required()
            ->helperText('۱ یعنی رزرو انفرادی؛ بیشتر برای کلاس گروهی.'),
        Forms\Components\TextInput::make('price')->label('قیمت (تومان)')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Textarea::make('description')->label('توضیحات')->rows(2)->columnSpanFull(),
        Forms\Components\Textarea::make('availability')->label('ساعات کاری هفتگی (JSON)')->rows(4)->columnSpanFull()->nullable()
            ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : $state)
            ->dehydrateStateUsing(fn ($state) => filled($state) ? (json_decode($state, true) ?: null) : null)
            ->helperText('مثال: {"sat":[["09:00","13:00"],["16:00","20:00"]],"sun":[["09:00","13:00"]]} — روزهای sat تا fri؛ خالی یعنی هر روز ۹ تا ۱۷.'),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('خدمت')->searchable(),
        Tables\Columns\TextColumn::make('provider.name')->label('ارائه‌دهنده')->placeholder('—'),
        Tables\Columns\TextColumn::make('duration_minutes')->label('دقیقه'),
        Tables\Columns\TextColumn::make('capacity')->label('ظرفیت بازه'),
        Tables\Columns\TextColumn::make('price')->label('قیمت (تومان)')->numeric(),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('sort_order')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListBookingServices::route('/'), 'create' => Pages\CreateBookingService::route('/create'), 'edit' => Pages\EditBookingService::route('/{record}/edit')]; }
}
