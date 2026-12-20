<?php
namespace App\Filament\Resources\Orders\Pages;
use App\Filament\Resources\Orders\OrderResource;
use App\Services\OrderService;
use Filament\Resources\Pages\EditRecord;
class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;
    private ?string $originalStatus = null;

    protected function beforeSave(): void
    {
        $this->originalStatus = $this->record->getOriginal('status');
    }

    /** Status edits must run the same side effects as everywhere else. */
    protected function afterSave(): void
    {
        $status = $this->record->status;
        if ($this->originalStatus !== null && $status !== $this->originalStatus) {
            if (in_array($status, ['cancelled', 'refunded'], true)) {
                OrderService::cancelAndRefund($this->record, auth()->user(), 'لغو از پنل مدیریت');
            } elseif ($status === 'paid') {
                OrderService::markPaid($this->record);
            } else {
                $this->record->recordStatusHistory($this->originalStatus, $status, 'تغییر وضعیت از پنل', auth()->id());
            }
        }
    }

    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
