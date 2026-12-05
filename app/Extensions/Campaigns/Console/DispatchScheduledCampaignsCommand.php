<?php

declare(strict_types=1);

namespace App\Extensions\Campaigns\Console;

use App\Extensions\Campaigns\CampaignService;
use App\Models\NotificationCampaign;
use Illuminate\Console\Command;

class DispatchScheduledCampaignsCommand extends Command
{
    protected $signature = 'campaigns:dispatch';

    protected $description = 'Dispatch scheduled notification campaigns that are due';

    public function handle(CampaignService $campaignService): int
    {
        if (! $campaignService->isModuleEnabled()) {
            $this->info('Module campaigns is disabled (module.campaigns). Skipping dispatch.');

            return self::SUCCESS;
        }

        $dueCampaigns = NotificationCampaign::query()
            ->where('status', NotificationCampaign::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->get();

        $dispatched = 0;

        foreach ($dueCampaigns as $campaign) {
            $campaignService->dispatchCampaign($campaign);
            $dispatched++;
        }

        $this->info("Dispatched {$dispatched} scheduled campaign(s).");

        return self::SUCCESS;
    }
}
