<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GuestBookSetting;
use App\Models\GuestBookService;
use App\Models\GuestBookEntry;

class GuestBookController extends Controller
{
    /**
     * Display the public Buku Tamu Portal page.
     */
    public function index()
    {
        $settings = GuestBookSetting::getSettings();
        $services = GuestBookService::active()->get();

        $captchaEnabled = \App\Services\CaptchaService::isEnabledFor('guestbook');
        $captchaProvider = \App\Services\CaptchaService::getProvider();
        $mathCaptcha = null;

        if ($captchaEnabled && $captchaProvider === 'builtin') {
            $mathCaptcha = \App\Services\CaptchaService::generateMathCaptcha();
        }

        $turnstileSiteKey = \App\Models\Setting::get('security_turnstile_site_key', '');
        $recaptchaSiteKey = \App\Models\Setting::get('security_recaptcha_site_key', '');

        return view('guestbook.index', compact(
            'settings',
            'services',
            'captchaEnabled',
            'captchaProvider',
            'mathCaptcha',
            'turnstileSiteKey',
            'recaptchaSiteKey'
        ));
    }

    /**
     * Track click on a service and redirect to its target URL.
     */
    public function click($id)
    {
        $service = GuestBookService::findOrFail($id);
        $service->increment('clicks_count');

        if (!empty($service->url)) {
            return redirect()->away($service->url);
        }

        return redirect()->route('guestbook.index');
    }

    /**
     * Store visitor check-in entry.
     */
    public function store(Request $request)
    {
        // CAPTCHA & Honeypot Verification
        $captchaResult = \App\Services\CaptchaService::verify($request->all(), 'guestbook');
        if (!$captchaResult['success']) {
            \App\Services\SecurityService::logThreat('spam_bot', 'low', "Spam bot tertangkap di Buku Tamu: " . $captchaResult['message']);

            $newCaptcha = null;
            if (\App\Services\CaptchaService::isEnabledFor('guestbook') && \App\Services\CaptchaService::getProvider() === 'builtin') {
                $newCaptcha = \App\Services\CaptchaService::generateMathCaptcha();
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $captchaResult['message'],
                    'new_captcha' => $newCaptcha ? $newCaptcha['question'] : null,
                ], 422);
            }
            return back()->withInput()->withErrors(['captcha' => $captchaResult['message']]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'unit' => 'nullable|string|max:50',
            'institution' => 'nullable|string|max:255',
            'phone' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = preg_replace('/[\s\-\(\)]+/', '', (string) $value);
                    if (!preg_match('/^(?:\+?62|0)8[1-9][0-9]{6,11}$/', $normalized)) {
                        $fail('Nomor WhatsApp tidak valid. Gunakan format Indonesia, contoh: 081234567890.');
                    }
                },
            ],
            'email' => 'nullable|email|max:255',
            'meet_with' => 'nullable|string|max:255',
            'purpose' => 'required|string|max:1000',
            'signature' => 'nullable|string',
        ]);

        // Normalize phone to digits-only 08... / 628...
        $validated['phone'] = preg_replace('/[\s\-\(\)]+/', '', $validated['phone']);

        if (!empty($validated['unit']) && empty($validated['institution'])) {
            $validated['institution'] = 'Unit ' . $validated['unit'];
        }
        unset($validated['unit']);

        $validated['status'] = 'pending';
        $validated['check_in_at'] = now();

        $entry = GuestBookEntry::create($validated);

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('ppdb_events')) {
                \App\Models\PpdbEvent::create([
                    'event_name' => 'guestbook_submitted',
                    'category' => 'Guestbook',
                    'label' => $entry->name . ' (' . $entry->category . ')',
                    'url' => $request->getRequestUri(),
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string)$request->userAgent(), 0, 255),
                ]);
            }
        } catch (\Throwable $e) {}

        $settings = GuestBookSetting::getSettings();
        $waTarget = $settings->wa_notification_number ?: \App\Models\Setting::get('contact_whatsapp', '62895708351313');
        $waUrl = null;
        if (!empty($waTarget)) {
            $phoneClean = preg_replace('/[^0-9]/', '', (string) $waTarget);
            if (str_starts_with($phoneClean, '0')) {
                $phoneClean = '62' . substr($phoneClean, 1);
            }
            $msg = urlencode("Halo Admin Al Irsyad, saya baru saja mengisi Buku Tamu:\n"
                . "Nama: {$entry->name}\n"
                . "Unit/Instansi: " . ($entry->institution ?: '-') . "\n"
                . "Kategori: {$entry->category}\n"
                . "Keperluan/Pertanyaan: {$entry->purpose}");
            $waUrl = "https://api.whatsapp.com/send?phone={$phoneClean}&text={$msg}";
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Alhamdulillah, data kunjungan Anda berhasil dicatat. Terima kasih telah berkunjung ke SDIT Al Irsyad.',
                'entry_id' => $entry->id,
                'wa_url' => $waUrl,
            ]);
        }

        return redirect()->route('guestbook.index')->with('success', 'Alhamdulillah, data kunjungan Anda berhasil dicatat. Terima kasih telah berkunjung ke SDIT Al Irsyad.');
    }
}
