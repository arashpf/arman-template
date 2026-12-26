<?php
namespace App\Filament\Resources\SecurityEvents;
use App\Filament\Resources\SecurityEvents\Pages;
use App\Models\SecurityEvent;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: security_center). */
class SecurityEventResource extends Resource
{
    protected static ?string $model = SecurityEvent::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-exclamation';
    protected static ?string $navigationLabel = 'رویدادهای امنیتی';
    protected static ?string $modelLabel = 'رویداد امنیتی';
    protected static ?string $pluralModelLabel = 'رویدادهای امنیتی';
    protected static ?string $slug = 'security-events';
    protected static ?int $navigationSort = 90;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('security_center'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('type')->label('نوع')->disabled(),
        Forms\Components\TextInput::make('severity')->label('شدت')->disabled(),
        Forms\Components\TextInput::make('ip_address')->label('IP')->disabled(),
        Forms\Components\TextInput::make('path')->label('مسیر')->disabled(),
        Forms\Components\DateTimePicker::make('acknowledged_at')->label('زمان بررسی')->nullable(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('type')->label('نوع')->searchable(),
        Tables\Columns\TextColumn::make('severity')->label('شدت')->badge(),
        Tables\Columns\TextColumn::make('ip_address')->label('IP')->placeholder('—'),
        Tables\Columns\TextColumn::make('alerted_at')->label('هشدار')->dateTime('Y-m-d H:i')->placeholder('—'),
        Tables\Columns\TextColumn::make('acknowledged_at')->label('بررسی‌شده')->dateTime('Y-m-d H:i')->placeholder('—'),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListSecurityEvents::route('/'), 'edit' => Pages\EditSecurityEvent::route('/{record}/edit')]; }
}
