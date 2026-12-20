<?php
namespace App\Filament\Resources\Doctors\Pages;
use App\Filament\Resources\Doctors\DoctorResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListDoctors extends ListRecords
{
    protected static string $resource = DoctorResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}
