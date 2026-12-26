<?php
namespace App\Filament\Resources\Vendors;
use App\Filament\Resources\Vendors\Pages;
use App\Models\Vendor;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: marketplace). */
class VendorResource extends Resource
{
    protected static ?string $model = Vendor::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?string $navigationLabel = 'فروشندگان';
    protected static ?string $modelLabel = 'فروشنده';
    protected static ?string $pluralModelLabel = 'فروشندگان';
    protected static ?string $slug = 'vendors';
    protected static ?int $navigationSort = 60;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('marketplace'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام فروشنده')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)->helperText('خالی بگذارید تا خودکار ساخته شود.'),
        Forms\Components\Select::make('user_id')->label('کاربر مرتبط')->relationship('user','name')->searchable()->nullable(),
        Forms\Components\TextInput::make('email')->label('ایمیل')->maxLength(190),
        Forms\Components\TextInput::make('phone')->label('تلفن')->maxLength(190),
        Forms\Components\TextInput::make('commission_percent')->label('کمیسیون (٪)')->numeric()->minValue(0)->maxValue(100)->default(0)->required(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(Vendor::STATUSES)->required(),
        Forms\Components\Textarea::make('description')->label('توضیحات')->rows(4)->columnSpanFull(),
        Forms\Components\Toggle::make('is_featured')->label('ویژه'),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('فروشنده')->searchable(),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->placeholder('—'),
        Tables\Columns\TextColumn::make('commission_percent')->label('کمیسیون ٪')->numeric(),
        Tables\Columns\IconColumn::make('is_featured')->boolean()->label('ویژه'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListVendors::route('/'), 'create' => Pages\CreateVendor::route('/create'), 'edit' => Pages\EditVendor::route('/{record}/edit')]; }
}
