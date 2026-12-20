<?php
namespace App\Filament\Resources\UserSubscriptions\Pages;
use App\Filament\Resources\UserSubscriptions\UserSubscriptionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditUserSubscription extends EditRecord
{
    protected static string $resource = UserSubscriptionResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
