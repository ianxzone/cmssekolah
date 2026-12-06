<?php

namespace App\Services\Mcp;

use App\Models\FormSubmission;
use App\Models\GuestBookEntry;
use App\Models\PpdbEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class PpdbAnalyticsTools
{
    /**
     * Return JSON Schema definitions for PPDB analytics MCP tools.
     */
    public static function definitions(): array
    {
        return [
            [
                'name' => 'get_ppdb_summary',
                'description' => 'Get real-time PPDB conversion metrics (WhatsApp clicks, SPMB portal clicks, brochure downloads, form submissions, guestbook visits) with UTM source/campaign breakdown for ad evaluation.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'days' => [
                            'type' => 'integer',
                            'description' => 'Number of recent days to analyze (1-365, default 7). Ignored if start_date and end_date are provided.',
                        ],
                        'start_date' => [
                            'type' => 'string',
                            'description' => 'Optional start date (YYYY-MM-DD).',
                        ],
                        'end_date' => [
                            'type' => 'string',
                            'description' => 'Optional end date (YYYY-MM-DD).',
                        ],
                    ],
                ],
            ],
        ];
    }

    public function getPpdbSummary(array $args): array
    {
        if (!empty($args['start_date']) && !empty($args['end_date'])) {
            $start = Carbon::parse($args['start_date'])->startOfDay();
            $end = Carbon::parse($args['end_date'])->endOfDay();
        } else {
            $days = max(1, min(365, (int) ($args['days'] ?? 7)));
            $end = Carbon::now()->endOfDay();
            $start = Carbon::now()->subDays($days - 1)->startOfDay();
        }

        $totals = [
            'click_wa_ppdb' => 0,
            'click_spmb_portal' => 0,
            'download_brosur' => 0,
            'form_submissions' => 0,
            'guestbook_entries' => 0,
        ];

        $dailyBreakdown = [];
        $utmBreakdown = [];
        $recentLeads = [];

        if (Schema::hasTable('ppdb_events')) {
            $events = PpdbEvent::whereBetween('created_at', [$start, $end])
                ->orderByDesc('created_at')
                ->get(['event_name', 'category', 'label', 'url', 'created_at']);

            $totals['click_wa_ppdb'] = $events->where('event_name', 'click_wa_ppdb')->count();
            $totals['click_spmb_portal'] = $events->where('event_name', 'click_spmb_portal')->count();
            $totals['download_brosur'] = $events->where('event_name', 'download_brosur')->count();

            $dailyBreakdown = $events
                ->groupBy(fn (PpdbEvent $e) => $e->created_at->format('Y-m-d'))
                ->map(fn ($group) => [
                    'click_wa_ppdb' => $group->where('event_name', 'click_wa_ppdb')->count(),
                    'click_spmb_portal' => $group->where('event_name', 'click_spmb_portal')->count(),
                    'download_brosur' => $group->where('event_name', 'download_brosur')->count(),
                ])
                ->sortKeys()
                ->all();

            $utmMap = [];
            foreach ($events as $event) {
                $key = $this->extractUtmKey($event->url);
                if (!isset($utmMap[$key])) {
                    $utmMap[$key] = ['source_campaign' => $key, 'total_events' => 0, 'wa_clicks' => 0, 'spmb_clicks' => 0];
                }
                $utmMap[$key]['total_events']++;
                if ($event->event_name === 'click_wa_ppdb') {
                    $utmMap[$key]['wa_clicks']++;
                } elseif ($event->event_name === 'click_spmb_portal') {
                    $utmMap[$key]['spmb_clicks']++;
                }
            }
            usort($utmMap, fn ($a, $b) => $b['total_events'] <=> $a['total_events']);
            $utmBreakdown = array_slice($utmMap, 0, 15);

            $recentLeads = $events->take(10)->map(fn (PpdbEvent $e) => [
                'event_name' => $e->event_name,
                'label' => $e->label,
                'url' => $e->url,
                'created_at' => $e->created_at->toIso8601String(),
            ])->values()->all();
        }

        if (Schema::hasTable('form_submissions')) {
            $totals['form_submissions'] = FormSubmission::whereBetween('created_at', [$start, $end])->count();
        }

        if (Schema::hasTable('guest_book_entries')) {
            $totals['guestbook_entries'] = GuestBookEntry::whereBetween('created_at', [$start, $end])->count();
        }

        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'totals' => $totals,
            'utm_breakdown' => $utmBreakdown,
            'daily_breakdown' => $dailyBreakdown,
            'recent_leads' => $recentLeads,
        ];
    }

    protected function extractUtmKey(?string $url): string
    {
        if (!$url) {
            return 'direct / unknown';
        }

        $queryString = parse_url($url, PHP_URL_QUERY);
        if (!$queryString) {
            $path = parse_url($url, PHP_URL_PATH) ?: '/';
            return 'organic:' . $path;
        }

        parse_str($queryString, $params);
        $source = $params['utm_source'] ?? null;
        $medium = $params['utm_medium'] ?? null;
        $campaign = $params['utm_campaign'] ?? null;

        if (!$source && !$medium && !$campaign) {
            $path = parse_url($url, PHP_URL_PATH) ?: '/';
            return 'organic:' . $path;
        }

        return sprintf(
            '%s / %s / %s',
            $source ?: '-',
            $medium ?: '-',
            $campaign ?: '-'
        );
    }
}
