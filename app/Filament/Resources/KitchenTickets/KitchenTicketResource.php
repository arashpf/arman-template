<?php
namespace App\Filament\Resources\KitchenTickets;
use App\Filament\Resources\KitchenTickets\Pages;
use App\Models\KitchenTicket;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: kitchen_display). */
class KitchenTicketResource extends Resource
{
    protected static ?string $model = KitchenTicket::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-fire';
    protected static ?string $navigationLabel = 'تیکت‌های آشپزخانه';
    protected static ?string $modelLabel = 'تیکت آشپزخانه';
    protected static ?string $pluralModelLabel = 'تیکت‌های آشپزخانه';
    protected static ?string $slug = 'kitchen-tickets';
    protected static ?int $navigationSort = 78;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('kitchen_display'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('number')->label('شماره')->maxLength(190),
        Forms\Components\Select::make('station')->label('ایستگاه')->options(KitchenTicket::STATIONS)->required(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(KitchenTicket::STATUSES)->required(),
        Forms\Components\TextInput::make('priority')->label('اولویت')->numeric()->integer()->nullable(),
        Forms\Components\TextInput::make('note')->label('یادداشت')->maxLength(190),
        Forms\Components\Textarea::make('items_snapshot')->label('اقلام (JSON)')->rows(3)->columnSpanFull()->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE) : $state)->dehydrateStateUsing(fn ($state) => is_string($state) && trim($state) !== '' ? json_decode($state, true) : null),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('number')->label('شماره')->placeholder('—'),
        Tables\Columns\TextColumn::make('station')->label('ایستگاه')->placeholder('—'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\TextColumn::make('priority')->label('اولویت')->placeholder('—'),
        Tables\Columns\TextColumn::make('queued_at')->label('در صف از')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListKitchenTickets::route('/'), 'create' => Pages\CreateKitchenTicket::route('/create'), 'edit' => Pages\EditKitchenTicket::route('/{record}/edit')]; }
}
