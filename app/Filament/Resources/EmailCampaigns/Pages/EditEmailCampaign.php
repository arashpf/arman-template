<?php
namespace App\Filament\Resources\EmailCampaigns\Pages;
use App\Filament\Resources\EmailCampaigns\EmailCampaignResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditEmailCampaign extends EditRecord
{
    protected static string $resource = EmailCampaignResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
