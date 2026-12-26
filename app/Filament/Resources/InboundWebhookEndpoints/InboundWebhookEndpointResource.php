<?php
namespace App\Filament\Resources\InboundWebhookEndpoints;
use App\Filament\Resources\InboundWebhookEndpoints\Pages;
use App\Models\InboundWebhookEndpoint;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: inbound_webhooks). */
class InboundWebhookEndpointResource extends Resource
{
    protected static ?string $model = InboundWebhookEndpoint::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-on-square';
    protected static ?string $navigationLabel = 'وب‌هوک‌های ورودی';
    protected static ?string $modelLabel = 'وب‌هوک ورودی';
    protected static ?string $pluralModelLabel = 'وب‌هوک‌های ورودی';
    protected static ?string $slug = 'inbound-webhooks';
    protected static ?int $navigationSort = 91;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('inbound_webhooks'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک (در URL)')->required()->maxLength(190),
        Forms\Components\TextInput::make('secret')->label('سکرت امضا (خالی = بدون تغییر/تولید خودکار)')->password()->revealable()->formatStateUsing(fn () => null)->dehydrated(fn ($state) => filled($state))->columnSpanFull(),
        Forms\Components\Textarea::make('events')->label('رویدادهای مجاز (JSON)')->rows(3)->columnSpanFull()->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE) : $state)->dehydrateStateUsing(fn ($state) => is_string($state) && trim($state) !== '' ? json_decode($state, true) : null),
        Forms\Components\Toggle::make('is_active')->label('فعال'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('slug')->label('نامک')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
        Tables\Columns\TextColumn::make('last_received_at')->label('آخرین دریافت')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListInboundWebhookEndpoints::route('/'), 'create' => Pages\CreateInboundWebhookEndpoint::route('/create'), 'edit' => Pages\EditInboundWebhookEndpoint::route('/{record}/edit')]; }
}
