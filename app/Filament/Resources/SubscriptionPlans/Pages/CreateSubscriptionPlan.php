<?php
namespace App\Filament\Resources\SubscriptionPlans\Pages;
use App\Filament\Resources\SubscriptionPlans\SubscriptionPlanResource;
use Filament\Resources\Pages\CreateRecord;
class CreateSubscriptionPlan extends CreateRecord
{
    protected static string $resource = SubscriptionPlanResource::class;
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('index'); }
}
