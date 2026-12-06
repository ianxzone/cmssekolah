<?php

namespace App\Services\Notification;

use App\Models\GuestBookEntry;
use App\Models\Setting;
use App\Services\Ads\AdsCredentialStore;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramLeadNotifier
{
    /**
     * Send a non-blocking Telegram notification when a PPDB lead is captured via MCP/bot.
     */
    public static function notifyNewLead(GuestBookEntry $entry): void
    {
        $botToken = AdsCredentialStore::getSecret('telegram_bot_token', 'TELEGRAM_BOT_TOKEN');
        $chatId = trim((string) (Setting::get('telegram_chat_id') ?: env('TELEGRAM_CHAT_ID', '')));

        if ($botToken === '' || $chatId === '') {
            return;
        }

        $text = implode("\n", array_filter([
            "🔔 *Lead PPDB Baru (via AI/Bot)*",
            "• *Nama:* {$entry->name}",
            "• *No. WA:* {$entry->phone}",
            $entry->institution ? "• *Asal Sekolah:* {$entry->institution}" : null,
            "• *Keperluan:* {$entry->purpose}",
            "• *Waktu:* " . now()->timezone('Asia/Jakarta')->format('d M Y H:i') . " WIB",
        ]));

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Telegram lead notification failed', ['error' => $e->getMessage()]);
        }
    }
}
