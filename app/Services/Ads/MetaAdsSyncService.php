<?php

namespace App\Services\Ads;

use App\Models\AdCampaignMetric;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MetaAdsSyncService
{
    /**
     * Sync daily campaign insights from Meta Marketing API into ad_campaign_metrics.
     *
     * @return array{synced: int, skipped: bool, reason?: string}
     */
    public function sync(Carbon $startDate, Carbon $endDate): array
    {
        $accessToken = trim((string) (Setting::get('meta_ads_access_token') ?: env('META_ADS_ACCESS_TOKEN', '')));
        $adAccountId = trim((string) (Setting::get('meta_ads_account_id') ?: env('META_ADS_ACCOUNT_ID', '')));

        if ($accessToken === '' || $adAccountId === '') {
            return [
                'synced' => 0,
                'skipped' => true,
                'reason' => 'Meta Ads credentials (meta_ads_access_token / meta_ads_account_id) are not configured.',
            ];
        }

        $accountNode = str_starts_with($adAccountId, 'act_') ? $adAccountId : 'act_' . $adAccountId;
        $endpoint = "https://graph.facebook.com/v21.0/{$accountNode}/insights";

        $response = Http::timeout(30)
            ->withToken($accessToken)
            ->get($endpoint, [
                'level' => 'campaign',
                'time_increment' => 1,
                'time_range' => json_encode([
                    'since' => $startDate->toDateString(),
                    'until' => $endDate->toDateString(),
                ]),
                'fields' => 'campaign_id,campaign_name,impressions,clicks,spend,actions,account_currency',
                'limit' => 500,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('Meta Marketing API error: ' . $response->body());
        }

        $rows = $response->json('data', []);
        $synced = 0;

        foreach ($rows as $row) {
            $campaignId = (string) ($row['campaign_id'] ?? '');
            $date = (string) ($row['date_start'] ?? '');
            if ($campaignId === '' || $date === '') {
                continue;
            }

            $leadActions = 0;
            foreach ($row['actions'] ?? [] as $action) {
                if (in_array($action['action_type'] ?? '', ['lead', 'onsite_conversion.lead_grouped', 'contact_total'], true)) {
                    $leadActions += (int) ($action['value'] ?? 0);
                }
            }

            $campaignName = (string) ($row['campaign_name'] ?? 'Meta Campaign');

            AdCampaignMetric::updateOrCreate(
                [
                    'platform' => AdCampaignMetric::PLATFORM_META,
                    'campaign_id' => $campaignId,
                    'date' => $date,
                ],
                [
                    'account_id' => $accountNode,
                    'campaign_name' => $campaignName,
                    'utm_campaign' => Str::slug($campaignName, '_'),
                    'impressions' => (int) ($row['impressions'] ?? 0),
                    'clicks' => (int) ($row['clicks'] ?? 0),
                    'spend' => (float) ($row['spend'] ?? 0),
                    'currency' => (string) ($row['account_currency'] ?? 'IDR'),
                    'conversions' => $leadActions,
                    'raw_metrics' => $row,
                ]
            );
            $synced++;
        }

        return ['synced' => $synced, 'skipped' => false];
    }
}
