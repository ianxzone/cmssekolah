@extends('frontend.layouts.app')

@section('title', $unit['seo_title'] ?? $unit['name'])
@section('meta_description', $unit['seo_description'] ?? $unit['summary'])
@section('meta_type', 'website')
@if(isset($settings['site_logo']))
@section('meta_image', asset('storage/' . $settings['site_logo']))
@endif

@push('scripts')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "School",
  "name": {!! json_encode($unit['name']) !!},
  "description": {!! json_encode($unit['summary']) !!},
  "url": "{{ url()->current() }}",
  "telephone": "{{ $settings['contact_phone'] ?? '+62 895-7083-51313' }}",
  "address": {
    "@@type": "PostalAddress",
    "addressLocality": "Karawang",
    "addressRegion": "Jawa Barat",
    "addressCountry": "ID"
  }
}
</script>
@if(!empty($unit['faqs']))
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "FAQPage",
  "mainEntity": [
    @foreach($unit['faqs'] as $idx => $faq)
    {
      "@@type": "Question",
      "name": {!! json_encode($faq['q'] ?? '') !!},
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": {!! json_encode($faq['a'] ?? '') !!}
      }
    }@if(!$loop->last),@endif
    @endforeach
  ]
}
</script>
@endif
@endpush

@section('content')
<div class="bg-slate-50 min-h-screen pb-24 md:pb-16">
    <!-- Hero Section -->
    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 text-white py-14 md:py-20 overflow-hidden">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 relative z-10">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-amber-400/20 border border-amber-300/30 text-amber-200 text-xs font-bold tracking-wide uppercase mb-4">
                    {{ $unit['badge'] ?? 'SPMB 2027/2028' }}
                </span>
                <h1 class="text-3xl md:text-5xl font-extrabold tracking-tight text-white leading-tight mb-4">
                    {{ $unit['name'] }}
                </h1>
                <p class="text-lg md:text-xl text-emerald-100 font-semibold mb-3">
                    {{ $unit['tagline'] }}
                </p>
                <p class="text-sm md:text-base text-emerald-100/85 leading-relaxed mb-8">
                    {{ $unit['summary'] }}
                </p>

                <!-- 3 Primary Conversion CTAs -->
                <div class="flex flex-col sm:flex-row gap-3.5">
                    <a href="{{ $smartUrlHero }}"
                       class="btn-track-ppdb-spmb inline-flex items-center justify-center gap-2.5 px-7 py-4 rounded-xl bg-amber-400 hover:bg-amber-300 text-emerald-950 font-extrabold text-base shadow-lg shadow-amber-500/25 transition-all">
                        <i class="fas fa-user-plus"></i>
                        <span>Daftar di SMART</span>
                    </a>
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                       class="btn-track-ppdb-wa inline-flex items-center justify-center gap-2.5 px-6 py-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-base border border-emerald-400/30 transition-all">
                        <i class="fab fa-whatsapp text-lg"></i>
                        <span>Tanya via WhatsApp</span>
                    </a>
                    <a href="{{ $guestbookUrl }}"
                       class="inline-flex items-center justify-center gap-2.5 px-6 py-4 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-base border border-white/20 transition-all">
                        <i class="fas fa-book-open"></i>
                        <span>Isi Buku Tamu</span>
                    </a>
                </div>
            </div>

            <!-- Unit Quick Switcher -->
            <div class="mt-10 pt-6 border-t border-white/15 flex flex-wrap items-center gap-2">
                <span class="text-xs uppercase tracking-wider text-emerald-200/80 font-semibold mr-2">Unit Lainnya:</span>
                @foreach($allUnits as $uSlug => $uItem)
                    <a href="{{ url('/' . $uSlug) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors {{ $uSlug === $unit['slug'] ? 'bg-white text-emerald-950' : 'bg-white/10 text-emerald-100 hover:bg-white/20' }}">
                        {{ $uItem['short_name'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 mt-10 space-y-12">
        <!-- Quick Facts -->
        @if(!empty($unit['facts']))
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($unit['facts'] as $fact)
                <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                    <div class="text-xs font-bold uppercase tracking-wider text-emerald-700 mb-1">{{ $fact['label'] ?? '' }}</div>
                    <div class="text-sm font-bold text-slate-900">{{ $fact['value'] ?? '' }}</div>
                </div>
            @endforeach
        </section>
        @endif

        <!-- Highlights / Keunggulan -->
        @if(!empty($unit['highlights']))
        <section>
            <div class="mb-6">
                <h2 class="text-2xl font-extrabold text-slate-900">Keunggulan {{ $unit['short_name'] }} Al Irsyad</h2>
                <p class="text-sm text-slate-600 mt-1">Program unggulan dan pembinaan karakter untuk tumbuh kembang optimal peserta didik.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($unit['highlights'] as $hl)
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex gap-4">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 font-bold">
                            <i class="fas fa-check"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-base mb-1">{{ $hl['title'] ?? '' }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ $hl['desc'] ?? '' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        @endif

        <!-- Jadwal Gelombang & Rincian Biaya 2027/2028 -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Jadwal Gelombang -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <h2 class="text-xl font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-calendar-alt text-emerald-600"></i>
                    <span>Jadwal Gelombang SPMB 2027/2028</span>
                </h2>
                <div class="space-y-3">
                    @foreach($unit['waves'] ?? [] as $wave)
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-slate-900 text-sm">{{ $wave['name'] ?? '' }}</div>
                                <div class="text-xs text-slate-600 mt-0.5">{{ $wave['period'] ?? '' }}</div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 shrink-0">
                                {{ $wave['status'] ?? '' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Rincian Biaya -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <h2 class="text-xl font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-wallet text-emerald-600"></i>
                    <span>Rincian Biaya 2027/2028</span>
                </h2>
                @if(!empty($unit['fees_note']))
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs leading-relaxed mb-4">
                        {{ $unit['fees_note'] }}
                    </div>
                @endif
                <div class="divide-y divide-slate-200 border border-slate-200 rounded-xl overflow-hidden">
                    @foreach($unit['fees'] ?? [] as $fee)
                        <div class="px-4 py-3 flex items-center justify-between gap-4 bg-white text-sm">
                            <span class="text-slate-700 font-medium">{{ $fee['item'] ?? '' }}</span>
                            <span class="font-bold text-slate-900">{{ $fee['amount'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- FAQ -->
        @if(!empty($unit['faqs']))
        <section class="bg-white rounded-2xl p-6 md:p-8 border border-slate-200 shadow-sm">
            <h2 class="text-2xl font-extrabold text-slate-900 mb-5">Pertanyaan yang Sering Diajukan ({{ $unit['short_name'] }})</h2>
            <div class="space-y-4">
                @foreach($unit['faqs'] as $faq)
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <h3 class="font-bold text-slate-900 text-sm md:text-base mb-1.5">{{ $faq['q'] ?? '' }}</h3>
                        <p class="text-sm text-slate-600 leading-relaxed">{{ $faq['a'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
        @endif

        <!-- Bottom CTA Box -->
        <section class="bg-emerald-900 text-white rounded-2xl p-6 md:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div>
                <h2 class="text-xl md:text-2xl font-extrabold mb-1">Siap Bergabung di {{ $unit['short_name'] }} Al Irsyad?</h2>
                <p class="text-sm text-emerald-100">Pilih jalur pendaftaran online SMART, konsultasi WhatsApp, atau jadwalkan kunjungan lewat Buku Tamu.</p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                <a href="{{ $smartUrlHero }}" class="btn-track-ppdb-spmb px-5 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-emerald-950 font-extrabold text-sm">
                    Daftar di SMART
                </a>
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn-track-ppdb-wa px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm">
                    Tanya WhatsApp
                </a>
                <a href="{{ $guestbookUrl }}" class="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-sm border border-white/20">
                    Isi Buku Tamu
                </a>
            </div>
        </section>
    </div>

    <!-- Mobile Sticky Bottom CTA Bar -->
    <div class="fixed bottom-0 inset-x-0 z-40 md:hidden bg-white border-t border-slate-200 px-3 py-2.5 flex gap-2 shadow-lg">
        <a href="{{ $smartUrlHero }}" class="btn-track-ppdb-spmb flex-1 py-3 rounded-xl bg-amber-400 text-emerald-950 font-extrabold text-sm text-center">
            Daftar di SMART
        </a>
        <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn-track-ppdb-wa flex-1 py-3 rounded-xl bg-emerald-700 text-white font-bold text-sm text-center">
            <i class="fab fa-whatsapp mr-1"></i> Chat WA
        </a>
    </div>
</div>
@endsection
