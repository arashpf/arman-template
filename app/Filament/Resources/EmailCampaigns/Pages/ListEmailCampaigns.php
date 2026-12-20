<?php
namespace App\Filament\Resources\EmailCampaigns\Pages;
use App\Filament\Resources\EmailCampaigns\EmailCampaignResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListEmailCampaigns extends ListRecords
{
    protected static string $resource = EmailCampaignResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
