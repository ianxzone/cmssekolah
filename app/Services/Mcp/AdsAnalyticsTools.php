<?php

namespace App\Services\Mcp;

use App\Models\AdCampaignMetric;
use App\Models\PpdbEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdsAnalyticsTools
{
    /**
     * Return JSON Schema definitions for Meta Ads & Google Ads MCP tools.
     */
    public static function definitions(): array
    {
        return [
            [
                'name' => 'get_ads_performance',
                'description' => 'Get Meta Ads and Google Ads campaign spend, impressions, clicks, CTR, CPC, and platform-reported conversions for a date range.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'platform' => [
                            'type' => 'string',
                            'enum' => ['all', 'meta_ads', 'google_ads'],
                            'description' => 'Ad platform filter (default: all).',
                        ],
                        'days' => [
                            'type' => 'integer',
                            'description' => 'Recent days to query (1-365, default 7). Ignored if start_date and end_date are set.',
                        ],
                        'start_date' => ['type' => 'string', 'description' => 'Optional start date (YYYY-MM-DD).'],
                        'end_date' => ['type' => 'string', 'description' => 'Optional end date (YYYY-MM-DD).'],
                    ],
                ],
            ],
            [
                'name' => 'get_campaign_roi',
                'description' => 'Combine Meta/Google Ads spend with real website PPDB conversions (WhatsApp clicks, SPMB portal clicks, brochure downloads) matched by utm_campaign to calculate Cost Per Lead (CPL).',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'days' => [
                            'type' => 'integer',
                            'description' => 'Recent days to analyze (1-365, default 30). Ignored if start_date and end_date are set.',
                        ],
                        'start_date' => ['type' => 'string', 'description' => 'Optional start date (YYYY-MM-DD).'],
                        'end_date' => ['type' => 'string', 'description' => 'Optional end date (YYYY-MM-DD).'],
                    ],
                ],
            ],
        ];
    }

    public function getAdsPerformance(array $args): array
    {
        [$start, $end] = $this->resolvePeriod($args, 7);
        $platform = $args['platform'] ?? 'all';

        if (!Schema::hasTable('ad_campaign_metrics')) {
            return [
                'period' => ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()],
                'note' => 'ad_campaign_metrics table is not migrated yet.',
                'by_platform' => [],
                'campaigns' => [],
            ];
        }

        $query = AdCampaignMetric::whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString());
        if (in_array($platform, [AdCampaignMetric::PLATFORM_META, AdCampaignMetric::PLATFORM_GOOGLE], true)) {
            $query->where('platform', $platform);
        }

        $rows = $query->get();

        $byPlatform = $rows->groupBy('platform')->map(function ($group, $plat) {
            $impressions = (int) $group->sum('impressions');
            $clicks = (int) $group->sum('clicks');
            $spend = round((float) $group->sum('spend'), 2);
            $conversions = (int) $group->sum('conversions');

            return [
                'platform' => $plat,
                'currency' => $group->first()?->currency ?? 'IDR',
                'impressions' => $impressions,
                'clicks' => $clicks,
                'ctr_percent' => $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0,
                'cpc' => $clicks > 0 ? round($spend / $clicks, 2) : 0.0,
                'spend' => $spend,
                'platform_conversions' => $conversions,
            ];
        })->values()->all();

        $campaigns = $rows->groupBy(fn (AdCampaignMetric $m) => $m->platform . '|' . $m->campaign_id)
            ->map(function ($group) {
                $first = $group->first();
                $impressions = (int) $group->sum('impressions');
                $clicks = (int) $group->sum('clicks');
                $spend = round((float) $group->sum('spend'), 2);

                return [
                    'platform' => $first->platform,
                    'campaign_id' => $first->campaign_id,
                    'campaign_name' => $first->campaign_name,
                    'utm_campaign' => $first->utm_campaign,
                    'impressions' => $impressions,
                    'clicks' => $clicks,
                    'ctr_percent' => $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0,
                    'spend' => $spend,
                    'currency' => $first->currency,
                    'platform_conversions' => (int) $group->sum('conversions'),
                ];
            })
            ->sortByDesc('spend')
            ->values()
            ->all();

        return [
            'period' => ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()],
            'by_platform' => $byPlatform,
            'campaigns' => $campaigns,
        ];
    }

    public function getCampaignRoi(array $args): array
    {
        [$start, $end] = $this->resolvePeriod($args, 30);

        $adRows = Schema::hasTable('ad_campaign_metrics')
            ? AdCampaignMetric::whereDate('date', '>=', $start->toDateString())
                ->whereDate('date', '<=', $end->toDateString())
                ->get()
            : collect();

        $ppdbEvents = Schema::hasTable('ppdb_events')
            ? PpdbEvent::whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
                ->get(['event_name', 'url'])
            : collect();

        // Index PPDB events by normalized utm_campaign
        $leadsByCampaign = [];
        foreach ($ppdbEvents as $event) {
            $utmCampaign = $this->extractUtmCampaign($event->url);
            if ($utmCampaign === null) {
                continue;
            }
            $key = Str::lower($utmCampaign);
            if (!isset($leadsByCampaign[$key])) {
                $leadsByCampaign[$key] = ['wa_clicks' => 0, 'spmb_clicks' => 0, 'brochure_downloads' => 0, 'total_leads' => 0];
            }
            $leadsByCampaign[$key]['total_leads']++;
            if ($event->event_name === 'click_wa_ppdb') {
                $leadsByCampaign[$key]['wa_clicks']++;
            } elseif ($event->event_name === 'click_spmb_portal') {
                $leadsByCampaign[$key]['spmb_clicks']++;
            } elseif ($event->event_name === 'download_brosur') {
                $leadsByCampaign[$key]['brochure_downloads']++;
            }
        }

        $roiRows = $adRows->groupBy(fn (AdCampaignMetric $m) => $m->platform . '|' . $m->campaign_id)
            ->map(function ($group) use ($leadsByCampaign) {
                $first = $group->first();
                $spend = round((float) $group->sum('spend'), 2);
                $clicks = (int) $group->sum('clicks');

                $matchKeys = array_unique(array_filter([
                    $first->utm_campaign ? Str::lower($first->utm_campaign) : null,
                    Str::lower(Str::slug($first->campaign_name, '_')),
                    Str::lower(Str::slug($first->campaign_name, '-')),
                ]));

                $matched = ['wa_clicks' => 0, 'spmb_clicks' => 0, 'brochure_downloads' => 0, 'total_leads' => 0];
                foreach ($matchKeys as $k) {
                    if (isset($leadsByCampaign[$k])) {
                        $matched = $leadsByCampaign[$k];
                        break;
                    }
                }

                return [
                    'platform' => $first->platform,
                    'campaign_name' => $first->campaign_name,
                    'utm_campaign' => $first->utm_campaign,
                    'spend' => $spend,
                    'currency' => $first->currency,
                    'ad_clicks' => $clicks,
                    'website_wa_clicks' => $matched['wa_clicks'],
                    'website_spmb_clicks' => $matched['spmb_clicks'],
                    'website_brochure_downloads' => $matched['brochure_downloads'],
                    'website_total_leads' => $matched['total_leads'],
                    'cost_per_wa_lead' => $matched['wa_clicks'] > 0 ? round($spend / $matched['wa_clicks'], 2) : null,
                    'cost_per_total_lead' => $matched['total_leads'] > 0 ? round($spend / $matched['total_leads'], 2) : null,
                ];
            })
            ->sortByDesc('spend')
            ->values()
            ->all();

        $totalSpend = round((float) $adRows->sum('spend'), 2);
        $totalWebsiteWa = $ppdbEvents->where('event_name', 'click_wa_ppdb')->count();

        return [
            'period' => ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()],
            'summary' => [
                'total_ad_spend' => $totalSpend,
                'total_website_wa_clicks' => $totalWebsiteWa,
                'total_website_spmb_clicks' => $ppdbEvents->where('event_name', 'click_spmb_portal')->count(),
                'blended_cost_per_wa_click' => $totalWebsiteWa > 0 ? round($totalSpend / $totalWebsiteWa, 2) : null,
            ],
            'campaigns' => $roiRows,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolvePeriod(array $args, int $defaultDays): array
    {
        if (!empty($args['start_date']) && !empty($args['end_date'])) {
            return [
                Carbon::parse($args['start_date'])->startOfDay(),
                Carbon::parse($args['end_date'])->endOfDay(),
            ];
        }

        $days = max(1, min(365, (int) ($args['days'] ?? $defaultDays)));

        return [
            Carbon::now()->subDays($days - 1)->startOfDay(),
            Carbon::now()->endOfDay(),
        ];
    }

    protected function extractUtmCampaign(?string $url): ?string
    {
        if (!$url) {
            return null;
        }
        $queryString = parse_url($url, PHP_URL_QUERY);
        if (!$queryString) {
            return null;
        }
        parse_str($queryString, $params);
        $campaign = trim((string) ($params['utm_campaign'] ?? ''));

        return $campaign !== '' ? $campaign : null;
    }
}
