<?php
namespace App\Filament\Resources\GiftCards\Pages;
use App\Filament\Resources\GiftCards\GiftCardResource;
use App\Services\Commerce\GiftCardService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateGiftCard extends CreateRecord
{
    protected static string $resource = GiftCardResource::class;

    /** Issue through the service so code generation/normalisation is central. */
    protected function handleRecordCreation(array $data): Model
    {
        $card = GiftCardService::issue((int) $data['initial_amount'], [
            'code' => $data['code'] ?? null,
            'site_id' => $data['site_id'] ?? null,
            'recipient_name' => $data['recipient_name'] ?? null,
            'recipient_email' => $data['recipient_email'] ?? null,
            'message' => $data['message'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'purchaser_user_id' => auth()->id(),
        ]);
        if (($data['status'] ?? 'active') !== 'active') {
            GiftCardService::setStatus($card, (string) $data['status']);
        }
        Notification::make()->title('کارت هدیه صادر شد: '.$card->displayCode())->success()->send();
        return $card;
    }

    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
