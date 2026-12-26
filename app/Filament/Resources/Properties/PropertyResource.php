<?php
namespace App\Filament\Resources\Properties;
use App\Filament\Resources\Properties\Pages;
use App\Models\Property;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: real_estate). */
class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationLabel = 'املاک';
    protected static ?string $modelLabel = 'ملک';
    protected static ?string $pluralModelLabel = 'املاک';
    protected static ?string $slug = 'properties';
    protected static ?int $navigationSort = 70;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('real_estate'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)->helperText('خالی بگذارید تا خودکار ساخته شود.'),
        Forms\Components\Select::make('deal_type')->label('نوع معامله')->options(Property::DEAL_TYPES)->required(),
        Forms\Components\Select::make('property_type')->label('نوع ملک')->options(Property::TYPES)->required(),
        Forms\Components\TextInput::make('price')->label('قیمت (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\TextInput::make('deposit')->label('ودیعه (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\TextInput::make('monthly_rent')->label('اجاره ماهانه (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\TextInput::make('city')->label('شهر')->maxLength(190),
        Forms\Components\TextInput::make('district')->label('محله')->maxLength(190),
        Forms\Components\TextInput::make('address')->label('نشانی')->maxLength(190),
        Forms\Components\TextInput::make('area')->label('متراژ')->numeric()->integer()->nullable(),
        Forms\Components\TextInput::make('rooms')->label('اتاق')->numeric()->integer()->nullable(),
        Forms\Components\TextInput::make('bathrooms')->label('سرویس')->numeric()->integer()->nullable(),
        Forms\Components\TextInput::make('floor')->label('طبقه')->numeric()->integer()->nullable(),
        Forms\Components\TextInput::make('year_built')->label('سال ساخت')->numeric()->integer()->nullable(),
        Forms\Components\Textarea::make('description')->label('توضیحات')->rows(4)->columnSpanFull(),
        Forms\Components\Textarea::make('features')->label('امکانات (JSON)')->rows(3)->columnSpanFull()->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE) : $state)->dehydrateStateUsing(fn ($state) => is_string($state) && trim($state) !== '' ? json_decode($state, true) : null),
        Forms\Components\Select::make('status')->label('وضعیت')->options(Property::STATUSES)->required(),
        Forms\Components\Toggle::make('is_featured')->label('ویژه'),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('ملک')->searchable(),
        Tables\Columns\TextColumn::make('city')->label('شهر')->placeholder('—'),
        Tables\Columns\TextColumn::make('deal_type')->label('معامله')->placeholder('—'),
        Tables\Columns\TextColumn::make('price')->label('قیمت')->numeric(),
        Tables\Columns\TextColumn::make('area')->label('متراژ')->placeholder('—'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListProperties::route('/'), 'create' => Pages\CreateProperty::route('/create'), 'edit' => Pages\EditProperty::route('/{record}/edit')]; }
}
