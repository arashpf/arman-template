<?php
namespace App\Filament\Resources\LoyaltyPoints;
use App\Filament\Resources\LoyaltyPoints\Pages;
use App\Models\LoyaltyPoint;
use App\Support\Persian;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Loyalty-points ledger (v5), read-only like the wallet ledger.
 * Manual point adjustments go through LoyaltyService from the list page.
 */
class LoyaltyPointResource extends Resource
{
    protected static ?string $model = LoyaltyPoint::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-star';
    protected static ?string $navigationLabel = 'امتیاز وفاداری';
    protected static ?string $modelLabel = 'امتیاز وفاداری';
    protected static ?string $pluralModelLabel = 'امتیازهای وفاداری';
    protected static ?string $slug = 'loyalty-points';
    protected static ?int $navigationSort = 26;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        return method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')->label('مشتری')
                    ->searchable()->placeholder('—'),
                Tables\Columns\TextColumn::make('type')->label('نوع')
                    ->formatStateUsing(fn ($s, LoyaltyPoint $r) => $r->typeLabel())->badge(),
                Tables\Columns\TextColumn::make('points')->label('امتیاز')
                    ->formatStateUsing(fn ($s) => ($s > 0 ? '+' : '').Persian::digits($s))
                    ->color(fn (LoyaltyPoint $r) => $r->points >= 0 ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('balance_after')->label('مانده پس از تراکنش')
                    ->formatStateUsing(fn ($s) => Persian::digits($s))->toggleable(),
                Tables\Columns\TextColumn::make('order.number')->label('سفارش')
                    ->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('description')->label('توضیح')
                    ->placeholder('—')->limit(50)->toggleable(),
                Tables\Columns\TextColumn::make('remaining_points')->label('مانده دسته')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('expires_at')->label('انقضا')->dateTime('Y-m-d')->placeholder('بدون انقضا')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->label('تاریخ')
                    ->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->label('نوع')->options(LoyaltyPoint::TYPES),
                Tables\Filters\Filter::make('expiring_soon')->label('در آستانه انقضا (۳۰ روز)')
                    ->query(fn ($q) => $q->where('points', '>', 0)->where('remaining_points', '>', 0)
                        ->whereBetween('expires_at', [now(), now()->addDays(30)])),
                Tables\Filters\Filter::make('expired')->label('منقضی‌شده')
                    ->query(fn ($q) => $q->where('type', 'expire')),
            ])
            ->defaultSort('id', 'desc')
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListLoyaltyPoints::route('/')];
    }
}
