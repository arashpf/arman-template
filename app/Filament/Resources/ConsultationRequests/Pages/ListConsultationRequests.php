<?php
namespace App\Filament\Resources\ConsultationRequests\Pages;
use App\Filament\Resources\ConsultationRequests\ConsultationRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListConsultationRequests extends ListRecords
{
    protected static string $resource = ConsultationRequestResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
