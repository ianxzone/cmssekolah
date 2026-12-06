<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Ads\AdsCredentialStore;
use App\Services\Ads\GoogleAdsSyncService;
use App\Services\Ads\MetaAdsSyncService;
use App\Services\Mcp\AdsAnalyticsTools;
use App\Services\SecurityService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdsPerformanceController extends Controller
{
    protected const SECRET_KEYS = [
        'meta_ads_access_token',
        'google_ads_developer_token',
        'google_ads_client_secret',
        'google_ads_refresh_token',
        'telegram_bot_token',
    ];

    protected const PLAIN_KEYS = [
        'meta_ads_account_id',
        'google_ads_customer_id',
        'google_ads_login_customer_id',
        'google_ads_client_id',
        'telegram_chat_id',
    ];

    public function __construct(
        protected AdsAnalyticsTools $adsTools,
        protected MetaAdsSyncService $metaAds,
        protected GoogleAdsSyncService $googleAds,
    ) {
    }

    /**
     * Dedicated Ads Performance & Closed-Loop ROI page (Admin & Superadmin).
     */
    public function index(Request $request): View
    {
        $days = in_array((int) $request->input('days', 30), [7, 14, 30, 90], true)
            ? (int) $request->input('days', 30)
            : 30;
        $platform = in_array($request->input('platform'), ['all', 'meta_ads', 'google_ads'], true)
            ? (string) $request->input('platform')
            : 'all';

        $args = ['days' => $days, 'platform' => $platform];
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $args['start_date'] = $request->input('start_date');
            $args['end_date'] = $request->input('end_date');
        }

        $performance = $this->adsTools->getAdsPerformance($args);
        $roi = $this->adsTools->getCampaignRoi($args);

        $metaConfigured = $this->hasCredential('meta_ads_access_token', 'META_ADS_ACCESS_TOKEN')
            && $this->hasCredential('meta_ads_account_id', 'META_ADS_ACCOUNT_ID');
        $googleConfigured = $this->hasCredential('google_ads_developer_token', 'GOOGLE_ADS_DEVELOPER_TOKEN')
            && $this->hasCredential('google_ads_customer_id', 'GOOGLE_ADS_CUSTOMER_ID')
            && $this->hasCredential('google_ads_refresh_token', 'GOOGLE_ADS_REFRESH_TOKEN');

        return view('admin.ads.performance', compact(
            'performance',
            'roi',
            'days',
            'platform',
            'metaConfigured',
            'googleConfigured'
        ));
    }

    /**
     * Trigger manual sync of Meta Ads & Google Ads metrics.
     */
    public function syncNow(Request $request): RedirectResponse
    {
        $days = max(1, min(90, (int) $request->input('days', 7)));
        $end = Carbon::today();
        $start = Carbon::today()->subDays($days - 1);

        $messages = [];
        try {
            $meta = $this->metaAds->sync($start, $end);
            $messages[] = $meta['skipped'] ? 'Meta Ads: dilewati (belum dikonfigurasi)' : "Meta Ads: {$meta['synced']} baris disinkronkan";
        } catch (\Throwable $e) {
            $messages[] = 'Meta Ads gagal: ' . $e->getMessage();
        }

        try {
            $google = $this->googleAds->sync($start, $end);
            $messages[] = $google['skipped'] ? 'Google Ads: dilewati (belum dikonfigurasi)' : "Google Ads: {$google['synced']} baris disinkronkan";
        } catch (\Throwable $e) {
            $messages[] = 'Google Ads gagal: ' . $e->getMessage();
        }

        return redirect()
            ->route('admin.ads.performance', ['days' => $days])
            ->with('success', implode(' | ', $messages));
    }

    /**
     * Superadmin-only Ads API credentials setup page.
     */
    public function credentials(): View
    {
        $plain = [];
        foreach (self::PLAIN_KEYS as $key) {
            $plain[$key] = (string) Setting::get($key, '');
        }

        $secretSet = [];
        foreach (self::SECRET_KEYS as $key) {
            $secretSet[$key] = trim((string) Setting::get($key, '')) !== '';
        }

        return view('admin.ads.credentials', compact('plain', 'secretSet'));
    }

    /**
     * Save Meta Ads & Google Ads credentials (Superadmin only).
     */
    public function updateCredentials(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (self::PLAIN_KEYS as $key) {
            $rules[$key] = 'nullable|string|max:255';
        }
        foreach (self::SECRET_KEYS as $key) {
            $rules[$key] = 'nullable|string|max:2000';
        }

        $validated = $request->validate($rules);

        foreach (self::PLAIN_KEYS as $key) {
            Setting::set($key, trim((string) ($validated[$key] ?? '')), 'text');
        }

        foreach (self::SECRET_KEYS as $key) {
            $newVal = trim((string) ($validated[$key] ?? ''));
            if ($newVal !== '') {
                AdsCredentialStore::setSecret($key, $newVal);
            }
            if ($request->boolean("clear_{$key}")) {
                AdsCredentialStore::setSecret($key, '');
            }
        }

        SecurityService::logAudit(
            'ads_credentials_updated',
            'security',
            'Superadmin memperbarui konfigurasi kredensial API Meta Ads / Google Ads.',
            (string) auth()->id()
        );

        return redirect()
            ->route('admin.ads.credentials')
            ->with('success', 'Kredensial API Periklanan berhasil disimpan secara aman.');
    }

    protected function hasCredential(string $settingKey, string $envKey): bool
    {
        return AdsCredentialStore::hasSecret($settingKey, $envKey);
    }
}
