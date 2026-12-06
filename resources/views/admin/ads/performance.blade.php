@extends('admin.layouts.app')

@section('title', 'Performa Iklan & ROI PPDB')

@section('content')
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
        <h1 style="margin: 0; font-size: 1.5rem; font-weight: 700;">Performa Iklan &amp; ROI PPDB</h1>
        <p style="margin: 0.25rem 0 0; color: #64748b; font-size: 0.9rem;">
            Ringkasan biaya &amp; klik Meta Ads / Google Ads digabung dengan konversi nyata website (klik WA PPDB, SPMB, brosur).
        </p>
    </div>

    <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
        <form method="POST" action="{{ route('admin.ads.sync') }}" style="margin: 0;">
            @csrf
            <input type="hidden" name="days" value="{{ $days }}">
            <button type="submit" class="btn btn-primary" style="padding: 0.55rem 1rem; font-weight: 600;">
                Sinkronkan Data Iklan
            </button>
        </form>

        <button type="button" onclick="copyAdsAiPrompt()" class="btn btn-secondary" id="copy-ai-prompt-btn" style="padding: 0.55rem 1rem; font-weight: 600;">
            Salin Prompt Analisa AI
        </button>

        @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('admin.ads.credentials') }}" class="btn btn-secondary" style="text-decoration: none; padding: 0.55rem 1rem;">
                Setup Kredensial Iklan
            </a>
        @endif
    </div>
</div>

@if(session('success'))
    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.875rem 1rem; border-radius: 8px; margin-bottom: 1.25rem;">
        {{ session('success') }}
    </div>
@endif

@if(!$metaConfigured && !$googleConfigured)
    <div style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 0.9rem 1rem; border-radius: 8px; margin-bottom: 1.25rem;">
        Kredensial API Meta Ads &amp; Google Ads belum dikonfigurasi.
        @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('admin.ads.credentials') }}" style="font-weight: 700; color: #92400e; text-decoration: underline;">Atur Kredensial Sekarang &rarr;</a>
        @else
            Hubungi <strong>Superadmin</strong> untuk menghubungkan akun iklan.
        @endif
    </div>
@endif

{{-- Filter Bar --}}
<form method="GET" action="{{ route('admin.ads.performance') }}"
      style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem; margin-bottom: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: end;">
    <div>
        <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.25rem;">Periode</label>
        <select name="days" style="padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            <option value="7" {{ $days === 7 ? 'selected' : '' }}>7 Hari Terakhir</option>
            <option value="14" {{ $days === 14 ? 'selected' : '' }}>14 Hari Terakhir</option>
            <option value="30" {{ $days === 30 ? 'selected' : '' }}>30 Hari Terakhir</option>
            <option value="90" {{ $days === 90 ? 'selected' : '' }}>90 Hari Terakhir</option>
        </select>
    </div>

    <div>
        <label style="display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 0.25rem;">Platform</label>
        <select name="platform" style="padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            <option value="all" {{ $platform === 'all' ? 'selected' : '' }}>Semua Platform</option>
            <option value="meta_ads" {{ $platform === 'meta_ads' ? 'selected' : '' }}>Meta Ads (FB &amp; IG)</option>
            <option value="google_ads" {{ $platform === 'google_ads' ? 'selected' : '' }}>Google Ads</option>
        </select>
    </div>

    <button type="submit" class="btn btn-primary" style="padding: 0.52rem 1rem;">Terapkan</button>

    <span style="margin-left: auto; font-size: 0.85rem; color: #64748b;">
        Rentang: <strong>{{ $roi['period']['start_date'] }}</strong> s/d <strong>{{ $roi['period']['end_date'] }}</strong>
    </span>
</form>

{{-- Summary KPI Cards --}}
@php
    $summary = $roi['summary'];
    $totalImpressions = collect($performance['by_platform'])->sum('impressions');
    $totalClicks = collect($performance['by_platform'])->sum('clicks');
    $blendedCtr = $totalImpressions > 0 ? round(($totalClicks / $totalImpressions) * 100, 2) : 0;
@endphp

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.15rem;">
        <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Total Biaya Iklan</div>
        <div style="font-size: 1.45rem; font-weight: 800; margin-top: 0.35rem; font-variant-numeric: tabular-nums;">
            Rp {{ number_format($summary['total_ad_spend'], 0, ',', '.') }}
        </div>
    </div>

    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.15rem;">
        <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Impressions &amp; CTR</div>
        <div style="font-size: 1.45rem; font-weight: 800; margin-top: 0.35rem; font-variant-numeric: tabular-nums;">
            {{ number_format($totalImpressions) }} <span style="font-size: 0.9rem; font-weight: 600; color: #059669;">({{ $blendedCtr }}%)</span>
        </div>
    </div>

    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.15rem;">
        <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Klik WA PPDB (Website)</div>
        <div style="font-size: 1.45rem; font-weight: 800; margin-top: 0.35rem; font-variant-numeric: tabular-nums;">
            {{ number_format($summary['total_website_wa_clicks']) }}
        </div>
    </div>

    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.15rem;">
        <div style="font-size: 0.8rem; color: #64748b; font-weight: 600;">Biaya per Klik WA (CPL)</div>
        <div style="font-size: 1.45rem; font-weight: 800; margin-top: 0.35rem; font-variant-numeric: tabular-nums;">
            @if($summary['blended_cost_per_wa_click'] !== null)
                Rp {{ number_format($summary['blended_cost_per_wa_click'], 0, ',', '.') }}
            @else
                —
            @endif
        </div>
    </div>
</div>

{{-- Platform Breakdown --}}
@if(count($performance['by_platform']) > 0)
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    @foreach($performance['by_platform'] as $plat)
        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem;">
            <div style="font-weight: 700; font-size: 1rem; margin-bottom: 0.75rem;">
                {{ $plat['platform'] === 'meta_ads' ? 'Meta Ads (Facebook & Instagram)' : 'Google Ads' }}
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.5rem; font-size: 0.875rem;">
                <div>Spend: <strong>Rp {{ number_format($plat['spend'], 0, ',', '.') }}</strong></div>
                <div>Klik Iklan: <strong>{{ number_format($plat['clicks']) }}</strong></div>
                <div>Impressions: <strong>{{ number_format($plat['impressions']) }}</strong></div>
                <div>CTR / CPC: <strong>{{ $plat['ctr_percent'] }}% / Rp {{ number_format($plat['cpc'], 0, ',', '.') }}</strong></div>
            </div>
        </div>
    @endforeach
</div>
@endif

{{-- Campaign ROI Table --}}
<div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; overflow-x: auto;">
    <h2 style="margin: 0 0 1rem; font-size: 1.1rem; font-weight: 700;">Rincian Kampanye &amp; Konversi PPDB</h2>

    @if(count($roi['campaigns']) === 0)
        <p style="margin: 0; color: #64748b; font-size: 0.9rem;">
            Belum ada data metrik kampanye pada periode ini. Klik <strong>Sinkronkan Data Iklan</strong> setelah kredensial terpasang.
        </p>
    @else
        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
            <thead>
                <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; color: #475569;">
                    <th style="padding: 0.65rem 0.5rem;">Kampanye</th>
                    <th style="padding: 0.65rem 0.5rem;">Platform</th>
                    <th style="padding: 0.65rem 0.5rem; text-align: right;">Spend</th>
                    <th style="padding: 0.65rem 0.5rem; text-align: right;">Klik Iklan</th>
                    <th style="padding: 0.65rem 0.5rem; text-align: right;">Klik WA</th>
                    <th style="padding: 0.65rem 0.5rem; text-align: right;">Klik SPMB</th>
                    <th style="padding: 0.65rem 0.5rem; text-align: right;">Cost / WA Lead</th>
                </tr>
            </thead>
            <tbody>
                @foreach($roi['campaigns'] as $row)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 0.65rem 0.5rem;">
                            <div style="font-weight: 600;">{{ $row['campaign_name'] }}</div>
                            @if($row['utm_campaign'])
                                <div style="font-size: 0.75rem; color: #64748b;">utm_campaign={{ $row['utm_campaign'] }}</div>
                            @endif
                        </td>
                        <td style="padding: 0.65rem 0.5rem;">
                            {{ $row['platform'] === 'meta_ads' ? 'Meta Ads' : 'Google Ads' }}
                        </td>
                        <td style="padding: 0.65rem 0.5rem; text-align: right; font-variant-numeric: tabular-nums;">
                            Rp {{ number_format($row['spend'], 0, ',', '.') }}
                        </td>
                        <td style="padding: 0.65rem 0.5rem; text-align: right; font-variant-numeric: tabular-nums;">
                            {{ number_format($row['ad_clicks']) }}
                        </td>
                        <td style="padding: 0.65rem 0.5rem; text-align: right; font-weight: 600; font-variant-numeric: tabular-nums;">
                            {{ number_format($row['website_wa_clicks']) }}
                        </td>
                        <td style="padding: 0.65rem 0.5rem; text-align: right; font-variant-numeric: tabular-nums;">
                            {{ number_format($row['website_spmb_clicks']) }}
                        </td>
                        <td style="padding: 0.65rem 0.5rem; text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">
                            {{ $row['cost_per_wa_lead'] !== null ? 'Rp ' . number_format($row['cost_per_wa_lead'], 0, ',', '.') : '—' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@php
    $aiPromptData = [
        'period' => $roi['period'],
        'summary' => $roi['summary'],
        'by_platform' => $performance['by_platform'],
        'campaigns' => $roi['campaigns'],
    ];
@endphp
<script>
function copyAdsAiPrompt() {
    const data = @json($aiPromptData);
    const prompt = "Tolong analisa performa iklan Meta Ads & Google Ads sekolah berikut, bandingkan biaya per klik WA PPDB (CPL), dan berikan 3 rekomendasi optimasi konkrit:\n\n" + JSON.stringify(data, null, 2);
    navigator.clipboard.writeText(prompt).then(() => {
        const btn = document.getElementById('copy-ai-prompt-btn');
        const orig = btn.innerText;
        btn.innerText = 'Prompt Tersalin!';
        setTimeout(() => { btn.innerText = orig; }, 2000);
    });
}
</script>
@endsection
