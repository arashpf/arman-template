<?php
namespace App\Filament\Resources\PropertyViewingRequests;
use App\Filament\Resources\PropertyViewingRequests\Pages;
use App\Models\PropertyViewingRequest;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: real_estate). */
class PropertyViewingRequestResource extends Resource
{
    protected static ?string $model = PropertyViewingRequest::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-eye';
    protected static ?string $navigationLabel = 'درخواست‌های بازدید';
    protected static ?string $modelLabel = 'درخواست بازدید';
    protected static ?string $pluralModelLabel = 'درخواست‌های بازدید';
    protected static ?string $slug = 'property-viewings';
    protected static ?int $navigationSort = 71;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('real_estate'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('property_id')->label('ملک')->relationship('property','title')->searchable()->required(),
        Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(190),
        Forms\Components\TextInput::make('phone')->label('تلفن')->required()->maxLength(190),
        Forms\Components\TextInput::make('email')->label('ایمیل')->maxLength(190),
        Forms\Components\DateTimePicker::make('preferred_at')->label('زمان ترجیحی')->nullable(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(PropertyViewingRequest::STATUSES)->required(),
        Forms\Components\Textarea::make('note')->label('یادداشت')->rows(4)->columnSpanFull(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('property.title')->label('ملک')->placeholder('—'),
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('phone')->label('تلفن')->placeholder('—'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\TextColumn::make('preferred_at')->label('زمان')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListPropertyViewingRequests::route('/'), 'create' => Pages\CreatePropertyViewingRequest::route('/create'), 'edit' => Pages\EditPropertyViewingRequest::route('/{record}/edit')]; }
}
