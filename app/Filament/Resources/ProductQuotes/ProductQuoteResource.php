<?php
namespace App\Filament\Resources\ProductQuotes;
use App\Filament\Resources\ProductQuotes\Pages;
use App\Models\ProductQuote;
use App\Support\Persian;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ProductQuoteResource extends Resource
{
    protected static ?string $model = ProductQuote::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-currency-dollar';
    protected static ?string $navigationLabel = 'استعلام‌های قیمت';
    protected static ?string $modelLabel = 'استعلام قیمت';
    protected static ?string $pluralModelLabel = 'استعلام‌های قیمت';
    protected static ?string $slug = 'product-quotes';
    protected static ?int $navigationSort = 15;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';

    /**
     * Admin/shop manager (and editors who already handled quotes) keep access
     * even if quoting is later switched off, so old RFQs stay followable.
     */
    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        return method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager', 'editor')
            : $user->isAdmin() === true;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\Select::make('product_id')->label('محصول')->relationship('product', 'title')->searchable()->nullable(),
            Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(120),
            Forms\Components\TextInput::make('company')->label('شرکت')->maxLength(160),
            Forms\Components\TextInput::make('phone')->label('تلفن')->required()->maxLength(30),
            Forms\Components\TextInput::make('email')->label('ایمیل')->email()->maxLength(190),
            Forms\Components\TextInput::make('quantity')->label('تعداد')->numeric()->integer()->minValue(1)->nullable(),
            Forms\Components\Textarea::make('message')->label('پیام مشتری')->rows(4)->columnSpanFull(),
            Forms\Components\Select::make('status')->label('وضعیت پیگیری')->options(ProductQuote::STATUSES)->required(),
            Forms\Components\Textarea::make('admin_note')->label('یادداشت داخلی')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('product.title')->label('محصول')->placeholder('—')->searchable(),
            Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
            Tables\Columns\TextColumn::make('company')->label('شرکت')->placeholder('—')->searchable(),
            Tables\Columns\TextColumn::make('phone')->label('تلفن')->searchable()
                ->url(fn (ProductQuote $r) => 'tel:'.preg_replace('/[^0-9+]/', '', (string) $r->phone)),
            Tables\Columns\TextColumn::make('quantity')->label('تعداد')->placeholder('—')
                ->formatStateUsing(fn ($s) => $s ? Persian::digits($s) : '—'),
            Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
                ->formatStateUsing(fn ($s) => ProductQuote::STATUSES[$s] ?? $s),
            Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->sortable(),
        ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(ProductQuote::STATUSES),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
            ->bulkActions([
                Actions\BulkAction::make('changeStatus')->label('تغییر وضعیت پیگیری')->icon('heroicon-o-arrow-path')
                    ->schema([
                        Forms\Components\Select::make('status')->label('وضعیت جدید')
                            ->options(ProductQuote::STATUSES)->required(),
                    ])
                    ->action(fn ($records, array $data) => $records->each->update(['status' => $data['status']]))
                    ->deselectRecordsAfterCompletion(),
                Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListProductQuotes::route('/'), 'edit' => Pages\EditProductQuote::route('/{record}/edit')];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $n = ProductQuote::where('status', 'new')->count();
            return $n ? (string) $n : null;
        } catch (Throwable) {
            return null;
        }
    }
}
