<?php
namespace App\Filament\Resources\InboundWebhookEvents;
use App\Filament\Resources\InboundWebhookEvents\Pages;
use App\Models\InboundWebhookEvent;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: inbound_webhooks). */
class InboundWebhookEventResource extends Resource
{
    protected static ?string $model = InboundWebhookEvent::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';
    protected static ?string $navigationLabel = 'رویدادهای وب‌هوک ورودی';
    protected static ?string $modelLabel = 'رویداد وب‌هوک';
    protected static ?string $pluralModelLabel = 'رویدادهای وب‌هوک';
    protected static ?string $slug = 'inbound-webhook-events';
    protected static ?int $navigationSort = 92;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('inbound_webhooks'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('endpoint.name')->label('نقطه پایانی')->disabled(),
        Forms\Components\TextInput::make('event_type')->label('نوع رویداد')->disabled(),
        Forms\Components\TextInput::make('event_id')->label('شناسه رویداد')->disabled(),
        Forms\Components\TextInput::make('status')->label('وضعیت')->disabled(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('endpoint.name')->label('نقطه پایانی')->placeholder('—'),
        Tables\Columns\TextColumn::make('event_type')->label('رویداد')->searchable(),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\IconColumn::make('signature_valid')->boolean()->label('امضای معتبر'),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListInboundWebhookEvents::route('/'), 'edit' => Pages\EditInboundWebhookEvent::route('/{record}/edit')]; }
}
