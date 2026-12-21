<?php
namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\Commerce\InventoryService;
use App\Services\Shipping\ShipmentService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Shipping + inventory page (v8): shipments, labels, valuation, reorder. */
class Shipping extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationLabel = 'ارسال و انبار';
    protected static ?string $title = 'ارسال حرفه‌ای و انبارداری';
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';
    protected static ?int $navigationSort = 64;
    protected string $view = 'filament.pages.v8-shipping';

    public ?int $orderId = null;
    public string $carrier = 'manual';
    public string $trackingCode = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', Shipment::class) === true;
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); }

    public function getViewData(): array
    {
        return [
            'migrated' => Schema::hasTable('shipments'),
            'shipments' => Schema::hasTable('shipments')
                ? Shipment::withoutGlobalScopes()->with('order')->latest('id')->limit(50)->get()
                : collect(),
            'valuation' => InventoryService::valuation(\App\Support\CurrentSite::id()),
            'profit' => InventoryService::profitReport(30, \App\Support\CurrentSite::id()),
            'reorder' => InventoryService::reorderAlerts(20),
            'statuses' => Shipment::STATUSES,
        ];
    }

    public function createShipment(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'orderId' => ['required', 'integer'],
            'carrier' => ['required', 'string', 'max:40'],
            'trackingCode' => ['nullable', 'string', 'max:120'],
        ]);
        try {
            $order = Order::withoutGlobalScopes()->findOrFail($this->orderId);
            $shipment = ShipmentService::createForOrder($order, $this->carrier,
                $this->trackingCode ?: null, Auth::user());
            Notification::make()->title('مرسوله ساخته شد')
                ->body('کد رهگیری: '.($shipment->tracking_code ?? '—'))->success()->send();
            $this->orderId = null;
            $this->trackingCode = '';
        } catch (Throwable $e) {
            Notification::make()->title('ساخت مرسوله انجام نشد')->body($e->getMessage())->danger()->send();
        }
    }

    public function transitionShipment(int $shipmentId, string $status): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $shipment = Shipment::withoutGlobalScopes()->findOrFail($shipmentId);
            ShipmentService::transition($shipment, $status);
            Notification::make()->title('وضعیت ارسال به‌روز شد و به مشتری اطلاع داده شد')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title('تغییر وضعیت انجام نشد')->body($e->getMessage())->danger()->send();
        }
    }
}
