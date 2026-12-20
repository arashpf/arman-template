<?php
namespace App\Filament\Resources\UserSubscriptions\Pages;
use App\Filament\Resources\UserSubscriptions\UserSubscriptionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListUserSubscriptions extends ListRecords
{
    protected static string $resource = UserSubscriptionResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
