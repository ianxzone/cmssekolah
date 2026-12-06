<?php

namespace App\Console\Commands;

use App\Services\Ads\GoogleAdsSyncService;
use App\Services\Ads\MetaAdsSyncService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncAdsMetricsCommand extends Command
{
    protected $signature = 'ads:sync
        {--days=7 : Number of days back to sync}
        {--platform=all : Platform to sync (all, meta_ads, google_ads)}';

    protected $description = 'Sync campaign spend and performance metrics from Meta Ads and Google Ads';

    public function handle(MetaAdsSyncService $metaAds, GoogleAdsSyncService $googleAds): int
    {
        $days = max(1, min(90, (int) $this->option('days')));
        $platform = (string) $this->option('platform');
        $end = Carbon::today();
        $start = Carbon::today()->subDays($days - 1);

        $this->info("Syncing ad metrics from {$start->toDateString()} to {$end->toDateString()}...");

        if ($platform === 'all' || $platform === 'meta_ads') {
            $res = $metaAds->sync($start, $end);
            $this->line($res['skipped'] ? "  [Meta Ads] Skipped: {$res['reason']}" : "  [Meta Ads] Synced {$res['synced']} daily campaign rows.");
        }

        if ($platform === 'all' || $platform === 'google_ads') {
            $res = $googleAds->sync($start, $end);
            $this->line($res['skipped'] ? "  [Google Ads] Skipped: {$res['reason']}" : "  [Google Ads] Synced {$res['synced']} daily campaign rows.");
        }

        return self::SUCCESS;
    }
}
