@extends('admin.layouts.app')

@section('title', 'Editor Halaman Unit (SPMB)')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h4 mb-1 fw-bold">Editor Halaman Unit Pendidikan</h1>
            <p class="text-muted small mb-0">Sesuaikan konten keunggulan, jadwal gelombang, biaya 2027/2028, dan FAQ untuk setiap unit tanpa mengubah kode.</p>
        </div>
        <a href="{{ url('/' . $activeSlug) }}" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-external-link-alt me-1"></i> Lihat Halaman /{{ $activeSlug }}
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <ul class="nav nav-tabs mb-4">
        @foreach($units as $slug => $u)
            <li class="nav-item">
                <a class="nav-link {{ $slug === $activeSlug ? 'active fw-bold' : '' }}"
                   href="{{ route('admin.unit-pages.index', ['unit' => $slug]) }}">
                    {{ $u['short_name'] }}
                </a>
            </li>
        @endforeach
    </ul>

    <form method="POST" action="{{ route('admin.unit-pages.update', $activeSlug) }}" class="card shadow-sm border-0">
        @csrf
        @method('PUT')
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nama Unit (H1)</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $activeUnit['name']) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Badge Hero</label>
                    <input type="text" name="badge" class="form-control" value="{{ old('badge', $activeUnit['badge'] ?? '') }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Tagline</label>
                    <input type="text" name="tagline" class="form-control" value="{{ old('tagline', $activeUnit['tagline']) }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Ringkasan Unit (2–3 kalimat)</label>
                    <textarea name="summary" rows="3" class="form-control" required>{{ old('summary', $activeUnit['summary']) }}</textarea>
                </div>

                <hr class="my-3">

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nomor WhatsApp Unit</label>
                    <input type="text" name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number', $activeUnit['whatsapp_number']) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">URL Tombol Daftar SMART</label>
                    <input type="text" name="smart_url" class="form-control" value="{{ old('smart_url', $activeUnit['smart_url']) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Pesan Otomatis WhatsApp</label>
                    <input type="text" name="whatsapp_text" class="form-control" value="{{ old('whatsapp_text', $activeUnit['whatsapp_text']) }}" required>
                </div>

                <hr class="my-3">

                <div class="col-md-6">
                    <label class="form-label fw-semibold">SEO Title</label>
                    <input type="text" name="seo_title" class="form-control" value="{{ old('seo_title', $activeUnit['seo_title']) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">SEO Meta Description</label>
                    <input type="text" name="seo_description" class="form-control" value="{{ old('seo_description', $activeUnit['seo_description']) }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Catatan Biaya 2027/2028</label>
                    <textarea name="fees_note" rows="2" class="form-control">{{ old('fees_note', $activeUnit['fees_note'] ?? '') }}</textarea>
                </div>

                <hr class="my-3">
                <p class="text-muted small mb-1">Data terstruktur di bawah ini menggunakan format JSON agar fleksibel menambah/mengurangi baris:</p>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Fakta Singkat (`[{"label":"...","value":"..."}]`)</label>
                    <textarea name="facts_json" rows="6" class="form-control font-monospace small" required>{{ old('facts_json', json_encode($activeUnit['facts'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Keunggulan (`[{"title":"...","desc":"..."}]`)</label>
                    <textarea name="highlights_json" rows="6" class="form-control font-monospace small" required>{{ old('highlights_json', json_encode($activeUnit['highlights'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Jadwal Gelombang (`[{"name":"...","period":"...","status":"..."}]`)</label>
                    <textarea name="waves_json" rows="6" class="form-control font-monospace small" required>{{ old('waves_json', json_encode($activeUnit['waves'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Rincian Biaya (`[{"item":"...","amount":"..."}]`)</label>
                    <textarea name="fees_json" rows="6" class="form-control font-monospace small" required>{{ old('fees_json', json_encode($activeUnit['fees'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">FAQ Unit (`[{"q":"...","a":"..."}]`)</label>
                    <textarea name="faqs_json" rows="6" class="form-control font-monospace small" required>{{ old('faqs_json', json_encode($activeUnit['faqs'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}</textarea>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
            <button type="submit" class="btn btn-primary px-4">
                <i class="fas fa-save me-1"></i> Simpan Perubahan {{ $activeUnit['short_name'] }}
            </button>
        </div>
    </form>
</div>
@endsection
