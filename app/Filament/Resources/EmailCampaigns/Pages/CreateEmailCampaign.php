<?php
namespace App\Filament\Resources\EmailCampaigns\Pages;
use App\Filament\Resources\EmailCampaigns\EmailCampaignResource;
use Filament\Resources\Pages\CreateRecord;
class CreateEmailCampaign extends CreateRecord
{
    protected static string $resource = EmailCampaignResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
