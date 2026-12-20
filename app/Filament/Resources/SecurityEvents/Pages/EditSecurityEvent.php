<?php
namespace App\Filament\Resources\SecurityEvents\Pages;
use App\Filament\Resources\SecurityEvents\SecurityEventResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditSecurityEvent extends EditRecord
{
    protected static string $resource = SecurityEventResource::class;
    protected function getHeaderActions(): array { return []; }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
