<?php

namespace App\Console\Commands;

use App\Services\Ads\AdsCredentialStore;
use App\Services\Mcp\AdsAnalyticsTools;
use App\Services\Mcp\PpdbAnalyticsTools;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SendDailyDigestCommand extends Command
{
    protected $signature = 'ads:daily-digest {--date= : Date to summarize (YYYY-MM-DD, defaults to yesterday)}';

    protected $description = 'Send yesterday PPDB & Ads ROI daily digest to Telegram';

    public function handle(PpdbAnalyticsTools $ppdbTools, AdsAnalyticsTools $adsTools): int
    {
        $botToken = AdsCredentialStore::getSecret('telegram_bot_token', 'TELEGRAM_BOT_TOKEN');
        $chatId = trim((string) (Setting::get('telegram_chat_id') ?: env('TELEGRAM_CHAT_ID', '')));

        if ($botToken === '' || $chatId === '') {
            $this->line('Skipped: Telegram credentials are not configured.');
            return self::SUCCESS;
        }

        $targetDate = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))
            : Carbon::yesterday('Asia/Jakarta');

        $dateStr = $targetDate->toDateString();
        $ppdb = $ppdbTools->getPpdbSummary(['start_date' => $dateStr, 'end_date' => $dateStr]);
        $roi = $adsTools->getCampaignRoi(['start_date' => $dateStr, 'end_date' => $dateStr]);

        $totals = $ppdb['totals'];
        $summary = $roi['summary'];
        $cpl = $summary['blended_cost_per_wa_click'] !== null
            ? 'Rp ' . number_format($summary['blended_cost_per_wa_click'], 0, ',', '.')
            : '—';

        $text = implode("\n", [
            "📊 *Laporan Harian PPDB & Iklan ({$dateStr})*",
            "• *Klik WA PPDB:* {$totals['click_wa_ppdb']}",
            "• *Klik Portal SPMB:* {$totals['click_spmb_portal']}",
            "• *Unduh Brosur:* {$totals['download_brosur']}",
            "• *Buku Tamu / Lead:* {$totals['guestbook_entries']}",
            "• *Total Biaya Iklan:* Rp " . number_format($summary['total_ad_spend'], 0, ',', '.'),
            "• *Biaya / Klik WA (CPL):* {$cpl}",
        ]);

        $res = Http::timeout(10)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'Markdown',
        ]);

        if ($res->failed()) {
            $this->error('Telegram API error: ' . $res->body());
            return self::FAILURE;
        }

        $this->info("Daily digest sent for {$dateStr}.");
        return self::SUCCESS;
    }
}
