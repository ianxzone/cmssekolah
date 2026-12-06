<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\UnitPageService;
use Illuminate\View\View;

class UnitPageController extends Controller
{
    public function show(string $slug): View
    {
        if (!UnitPageService::isValidSlug($slug)) {
            abort(404);
        }

        $settings = Setting::pluck('value', 'key')->toArray();
        $unit = UnitPageService::get($slug);
        $allUnits = UnitPageService::all();

        $waNumber = preg_replace('/[^0-9]/', '', (string) ($unit['whatsapp_number'] ?? $settings['contact_whatsapp'] ?? '62895708351313'));
        if (str_starts_with($waNumber, '0')) {
            $waNumber = '62' . substr($waNumber, 1);
        }

        $waUrl = 'https://api.whatsapp.com/send?phone=' . $waNumber . '&text=' . urlencode((string) ($unit['whatsapp_text'] ?? ''));

        $smartBase = (string) ($unit['smart_url'] ?? '/smart');
        $smartUrlHero = $smartBase . (str_contains($smartBase, '?') ? '&' : '?') . http_build_query([
            'utm_source' => request('utm_source', 'website'),
            'utm_medium' => request('utm_medium', 'unit_page'),
            'utm_campaign' => request('utm_campaign', 'spmb_2027_2028'),
            'utm_content' => $slug . '_hero',
        ]);

        $guestbookUrl = route('guestbook.index', ['unit' => $unit['short_name'] ?? strtoupper($slug)]);

        return view('frontend.unit', compact(
            'settings',
            'unit',
            'allUnits',
            'waUrl',
            'smartUrlHero',
            'guestbookUrl'
        ));
    }
}
