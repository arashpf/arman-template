<?php
namespace App\Filament\Widgets;
use App\Filament\Widgets\Concerns\HidesByPreference;
use App\Models\OrderItem;
use App\Support\Persian;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Best sellers of the last 30 days (paid/partially-paid orders only). */
class TopProductsWidget extends TableWidget
{
    use HidesByPreference;
    protected static ?int $sort = 2;
    protected static ?string $heading = 'پرفروش‌ترین‌ها (۳۰ روز اخیر)';
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        if (static::hiddenByPreference()) return false;
        $user = Auth::user();
        if (!$user) return false;
        $allowed = method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
        if (!$allowed) return false;
        try {
            return Schema::hasTable('order_items') && Schema::hasTable('orders');
        } catch (Throwable) {
            return false;
        }
    }

    public function table(Table $table): Table
    {
        $hasPaidAmount = false;
        try {
            $hasPaidAmount = Schema::hasColumn('orders', 'paid_amount');
        } catch (Throwable) {
        }

        return $table
            ->query(
                OrderItem::query()
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('orders.created_at', '>=', now()->subDays(30))
                    ->where(function ($query) use ($hasPaidAmount): void {
                        $query->whereNotNull('orders.paid_at');
                        if ($hasPaidAmount) $query->orWhere('orders.paid_amount', '>', 0);
                    })
                    ->select('order_items.title')
                    ->selectRaw('SUM(order_items.quantity) as sold_quantity')
                    ->selectRaw('SUM(order_items.total) as sold_total')
                    ->groupBy('order_items.title')
                    ->orderByDesc('sold_quantity')
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('محصول'),
                Tables\Columns\TextColumn::make('sold_quantity')->label('تعداد فروخته‌شده')
                    ->formatStateUsing(fn ($s) => Persian::digits($s ?? 0)),
                Tables\Columns\TextColumn::make('sold_total')->label('مبلغ فروش')
                    ->formatStateUsing(fn ($s) => Persian::price($s ?? 0)),
            ])
            ->paginated(false);
    }
}
