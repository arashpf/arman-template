<?php
namespace App\Filament\Resources\FormSubmissions\Pages;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use Filament\Resources\Pages\EditRecord;
class EditFormSubmission extends EditRecord
{
    protected static string $resource = FormSubmissionResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
