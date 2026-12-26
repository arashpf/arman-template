<?php
namespace App\Filament\Resources\BookingProviders;
use App\Filament\Resources\BookingProviders\Pages;
use App\Models\BookingProvider;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class BookingProviderResource extends Resource
{
    protected static ?string $model = BookingProvider::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';
    protected static ?string $navigationLabel = 'ارائه‌دهندگان رزرو';
    protected static ?string $modelLabel = 'ارائه‌دهنده';
    protected static ?string $pluralModelLabel = 'ارائه‌دهندگان';
    protected static ?string $slug = 'booking-providers';
    protected static ?int $navigationSort = 35;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\GrowthModules::enabled('calendar_booking'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(120),
        Forms\Components\TextInput::make('title')->label('عنوان / تخصص')->maxLength(120)->nullable(),
        Forms\Components\Textarea::make('bio')->label('معرفی کوتاه')->rows(3)->columnSpanFull(),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('title')->label('تخصص')->placeholder('—'),
        Tables\Columns\TextColumn::make('services_count')->label('خدمت')->counts('services'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('sort_order')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListBookingProviders::route('/'), 'create' => Pages\CreateBookingProvider::route('/create'), 'edit' => Pages\EditBookingProvider::route('/{record}/edit')]; }
}
