<?php
namespace App\Filament\Resources\NewsletterSubscribers\Pages;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use Filament\Resources\Pages\EditRecord;
class EditNewsletterSubscriber extends EditRecord
{
    protected static string $resource = NewsletterSubscriberResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
