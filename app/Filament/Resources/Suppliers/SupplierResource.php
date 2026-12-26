<?php
namespace App\Filament\Resources\Suppliers;
use App\Filament\Resources\Suppliers\Pages;
use App\Models\Supplier;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: industrial_ops). */
class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationLabel = 'تأمین‌کنندگان';
    protected static ?string $modelLabel = 'تأمین‌کننده';
    protected static ?string $pluralModelLabel = 'تأمین‌کنندگان';
    protected static ?string $slug = 'suppliers';
    protected static ?int $navigationSort = 80;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('industrial_ops'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام تأمین‌کننده')->required()->maxLength(190),
        Forms\Components\TextInput::make('contact_name')->label('شخص تماس')->maxLength(190),
        Forms\Components\TextInput::make('phone')->label('تلفن')->maxLength(190),
        Forms\Components\TextInput::make('email')->label('ایمیل')->maxLength(190),
        Forms\Components\TextInput::make('address')->label('نشانی')->maxLength(190),
        Forms\Components\TextInput::make('economic_code')->label('کد اقتصادی')->maxLength(190),
        Forms\Components\Toggle::make('is_active')->label('فعال'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('تأمین‌کننده')->searchable(),
        Tables\Columns\TextColumn::make('phone')->label('تلفن')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListSuppliers::route('/'), 'create' => Pages\CreateSupplier::route('/create'), 'edit' => Pages\EditSupplier::route('/{record}/edit')]; }
}
