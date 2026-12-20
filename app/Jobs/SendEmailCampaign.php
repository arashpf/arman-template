<?php
namespace App\Jobs;

use App\Models\EmailCampaign;
use App\Services\CampaignService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Queued campaign send; per-recipient state lives on the recipient rows. */
class SendEmailCampaign implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 600;

    public int $uniqueFor = 3600;

    public function __construct(public int $campaignId) {}

    public function uniqueId(): string { return 'campaign-'.$this->campaignId; }

    public function handle(): void
    {
        $campaign = EmailCampaign::withoutGlobalScopes()->find($this->campaignId);
        if (!$campaign || in_array($campaign->status, ['sent', 'cancelled'], true)) return;
        CampaignService::sendPending($campaign);
    }
}
