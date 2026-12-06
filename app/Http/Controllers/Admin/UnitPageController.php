<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\UnitPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitPageController extends Controller
{
    public function index(Request $request): View
    {
        $units = UnitPageService::all();
        $activeSlug = (string) $request->query('unit', 'sdit');
        if (!UnitPageService::isValidSlug($activeSlug)) {
            $activeSlug = 'sdit';
        }

        return view('admin.unit-pages.index', [
            'units' => $units,
            'activeSlug' => $activeSlug,
            'activeUnit' => $units[$activeSlug],
        ]);
    }

    public function update(Request $request, string $slug): RedirectResponse
    {
        if (!UnitPageService::isValidSlug($slug)) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:160',
            'badge' => 'nullable|string|max:120',
            'tagline' => 'required|string|max:255',
            'summary' => 'required|string|max:1000',
            'seo_title' => 'required|string|max:160',
            'seo_description' => 'required|string|max:320',
            'whatsapp_number' => 'required|string|max:30',
            'whatsapp_text' => 'required|string|max:500',
            'smart_url' => 'required|string|max:255',
            'fees_note' => 'nullable|string|max:1000',
            'facts_json' => 'required|string',
            'highlights_json' => 'required|string',
            'waves_json' => 'required|string',
            'fees_json' => 'required|string',
            'faqs_json' => 'required|string',
        ]);

        $decodedLists = [];
        foreach (['facts' => 'facts_json', 'highlights' => 'highlights_json', 'waves' => 'waves_json', 'fees' => 'fees_json', 'faqs' => 'faqs_json'] as $key => $field) {
            $parsed = json_decode($validated[$field], true);
            if (!is_array($parsed)) {
                return back()->withInput()->withErrors([$field => "Format JSON untuk {$key} tidak valid."]);
            }
            $decodedLists[$key] = $parsed;
            unset($validated[$field]);
        }

        $current = UnitPageService::get($slug);
        $payload = array_merge($current, $validated, $decodedLists);

        UnitPageService::save($slug, $payload);

        return redirect()
            ->route('admin.unit-pages.index', ['unit' => $slug])
            ->with('success', "Halaman unit {$current['short_name']} berhasil diperbarui.");
    }
}
