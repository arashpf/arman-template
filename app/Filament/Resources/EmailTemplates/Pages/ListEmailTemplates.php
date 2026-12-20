<?php
namespace App\Filament\Resources\EmailTemplates\Pages;
use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListEmailTemplates extends ListRecords
{
    protected static string $resource = EmailTemplateResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
