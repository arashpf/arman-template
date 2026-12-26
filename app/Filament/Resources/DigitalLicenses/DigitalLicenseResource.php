<?php
namespace App\Filament\Resources\DigitalLicenses;
use App\Filament\Resources\DigitalLicenses\Pages;
use App\Models\DigitalLicense;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: digital_licenses). */
class DigitalLicenseResource extends Resource
{
    protected static ?string $model = DigitalLicense::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';
    protected static ?string $navigationLabel = 'لایسنس‌های دیجیتال';
    protected static ?string $modelLabel = 'لایسنس';
    protected static ?string $pluralModelLabel = 'لایسنس‌ها';
    protected static ?string $slug = 'digital-licenses';
    protected static ?int $navigationSort = 65;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('digital_licenses'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('product_id')->label('محصول')->relationship('product','title')->searchable()->nullable(),
        Forms\Components\Select::make('user_id')->label('کاربر')->relationship('user','name')->searchable()->nullable(),
        Forms\Components\TextInput::make('key_prefix')->label('پیشوند کلید')->disabled(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(DigitalLicense::STATUSES)->required(),
        Forms\Components\TextInput::make('max_activations')->label('سقف فعال‌سازی')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\TextInput::make('activations_count')->label('فعال‌سازی‌ها')->disabled(),
        Forms\Components\DateTimePicker::make('expires_at')->label('انقضا')->nullable(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('key_prefix')->label('پیشوند')->placeholder('—'),
        Tables\Columns\TextColumn::make('product.title')->label('محصول')->placeholder('—'),
        Tables\Columns\TextColumn::make('user.name')->label('کاربر')->placeholder('—'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\TextColumn::make('activations_count')->label('فعال‌سازی')->placeholder('—'),
        Tables\Columns\TextColumn::make('expires_at')->label('انقضا')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListDigitalLicenses::route('/'), 'edit' => Pages\EditDigitalLicense::route('/{record}/edit')]; }
}
