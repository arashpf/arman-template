<?php
namespace App\Filament\Resources\PurchaseRequests;
use App\Filament\Resources\PurchaseRequests\Pages;
use App\Models\PurchaseRequest;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: industrial_ops). */
class PurchaseRequestResource extends Resource
{
    protected static ?string $model = PurchaseRequest::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel = 'درخواست‌های خرید';
    protected static ?string $modelLabel = 'درخواست خرید';
    protected static ?string $pluralModelLabel = 'درخواست‌های خرید';
    protected static ?string $slug = 'purchase-requests';
    protected static ?int $navigationSort = 81;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('industrial_ops'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('warehouse_id')->label('انبار')->relationship('warehouse','name')->searchable()->nullable(),
        Forms\Components\Select::make('supplier_id')->label('تأمین‌کننده')->relationship('supplier','name')->searchable()->nullable(),
        Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190),
        Forms\Components\Textarea::make('items')->label('اقلام (JSON)')->rows(3)->columnSpanFull()->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE) : $state)->dehydrateStateUsing(fn ($state) => is_string($state) && trim($state) !== '' ? json_decode($state, true) : null),
        Forms\Components\TextInput::make('estimated_total')->label('برآورد مبلغ (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(PurchaseRequest::STATUSES)->required(),
        Forms\Components\DatePicker::make('needed_at')->label('تاریخ نیاز')->nullable(),
        Forms\Components\Textarea::make('note')->label('یادداشت')->rows(4)->columnSpanFull(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('درخواست')->searchable(),
        Tables\Columns\TextColumn::make('supplier.name')->label('تأمین‌کننده')->placeholder('—'),
        Tables\Columns\TextColumn::make('estimated_total')->label('برآورد')->numeric(),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\TextColumn::make('needed_at')->label('نیاز')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListPurchaseRequests::route('/'), 'create' => Pages\CreatePurchaseRequest::route('/create'), 'edit' => Pages\EditPurchaseRequest::route('/{record}/edit')]; }
}
