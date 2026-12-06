<?php

namespace App\Services\Ads;

use App\Models\AdCampaignMetric;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAdsSyncService
{
    /**
     * Sync daily campaign metrics from Google Ads REST API into ad_campaign_metrics.
     *
     * @return array{synced: int, skipped: bool, reason?: string}
     */
    public function sync(Carbon $startDate, Carbon $endDate): array
    {
        $developerToken = trim((string) (Setting::get('google_ads_developer_token') ?: env('GOOGLE_ADS_DEVELOPER_TOKEN', '')));
        $customerId = preg_replace('/\D+/', '', (string) (Setting::get('google_ads_customer_id') ?: env('GOOGLE_ADS_CUSTOMER_ID', '')));
        $clientId = trim((string) (Setting::get('google_ads_client_id') ?: env('GOOGLE_ADS_CLIENT_ID', '')));
        $clientSecret = trim((string) (Setting::get('google_ads_client_secret') ?: env('GOOGLE_ADS_CLIENT_SECRET', '')));
        $refreshToken = trim((string) (Setting::get('google_ads_refresh_token') ?: env('GOOGLE_ADS_REFRESH_TOKEN', '')));
        $loginCustomerId = preg_replace('/\D+/', '', (string) (Setting::get('google_ads_login_customer_id') ?: env('GOOGLE_ADS_LOGIN_CUSTOMER_ID', '')));

        if ($developerToken === '' || $customerId === '' || $clientId === '' || $clientSecret === '' || $refreshToken === '') {
            return [
                'synced' => 0,
                'skipped' => true,
                'reason' => 'Google Ads credentials are not configured.',
            ];
        }

        $accessToken = $this->fetchAccessToken($clientId, $clientSecret, $refreshToken);

        $query = sprintf(
            "SELECT campaign.id, campaign.name, segments.date, metrics.impressions, metrics.clicks, metrics.cost_micros, metrics.conversions, customer.currency_code " .
            "FROM campaign WHERE segments.date BETWEEN '%s' AND '%s' AND campaign.status != 'REMOVED'",
            $startDate->toDateString(),
            $endDate->toDateString()
        );

        $headers = [
            'developer-token' => $developerToken,
        ];
        if ($loginCustomerId !== '') {
            $headers['login-customer-id'] = $loginCustomerId;
        }

        $response = Http::timeout(30)
            ->withToken($accessToken)
            ->withHeaders($headers)
            ->post("https://googleads.googleapis.com/v18/customers/{$customerId}/googleAds:searchStream", [
                'query' => $query,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('Google Ads API error: ' . $response->body());
        }

        $chunks = $response->json() ?? [];
        $synced = 0;

        foreach ($chunks as $chunk) {
            foreach ($chunk['results'] ?? [] as $row) {
                $campaignId = (string) ($row['campaign']['id'] ?? '');
                $date = (string) ($row['segments']['date'] ?? '');
                if ($campaignId === '' || $date === '') {
                    continue;
                }

                $campaignName = (string) ($row['campaign']['name'] ?? 'Google Campaign');
                $costMicros = (int) ($row['metrics']['costMicros'] ?? 0);

                AdCampaignMetric::updateOrCreate(
                    [
                        'platform' => AdCampaignMetric::PLATFORM_GOOGLE,
                        'campaign_id' => $campaignId,
                        'date' => $date,
                    ],
                    [
                        'account_id' => $customerId,
                        'campaign_name' => $campaignName,
                        'utm_campaign' => Str::slug($campaignName, '_'),
                        'impressions' => (int) ($row['metrics']['impressions'] ?? 0),
                        'clicks' => (int) ($row['metrics']['clicks'] ?? 0),
                        'spend' => round($costMicros / 1_000_000, 2),
                        'currency' => (string) ($row['customer']['currencyCode'] ?? 'IDR'),
                        'conversions' => (int) round((float) ($row['metrics']['conversions'] ?? 0)),
                        'raw_metrics' => $row,
                    ]
                );
                $synced++;
            }
        }

        return ['synced' => $synced, 'skipped' => false];
    }

    protected function fetchAccessToken(string $clientId, string $clientSecret, string $refreshToken): string
    {
        $res = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);

        if ($res->failed() || !$res->json('access_token')) {
            throw new \RuntimeException('Google OAuth token refresh failed: ' . $res->body());
        }

        return (string) $res->json('access_token');
    }
}
