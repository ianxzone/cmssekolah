@extends('admin.layouts.app')

@section('title', 'Homepage & System Settings')

@push('styles')
    <link rel="stylesheet" type="text/css" href="https://unpkg.com/trix@2.0.8/dist/trix.css">
    <script type="text/javascript" src="https://unpkg.com/trix@2.0.8/dist/trix.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <style>
        .setting-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid var(--border-color);
        }

        .setting-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
            font-size: 0.875rem;
        }

        .form-control {
            width: 100%;
            padding: 0.85rem 1rem; /* Lebih lega */
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.15s ease;
            box-sizing: border-box;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15); /* Focus state lebih jelas */
        }

        .form-text {
            font-size: 0.75rem;
            color: #6b7280; /* Warna lebih lembut */
            font-weight: 400;
            margin-top: 0.35rem;
            display: block;
        }

        .toggle-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            background: var(--bg-body);
            border-radius: 8px;
            margin-bottom: 0.75rem;
        }

        .toggle-label {
            font-weight: 600; /* Sedikit lebih tegas untuk bedakan dgn desc */
            color: var(--text-primary);
        }

        .toggle-desc {
            font-size: 0.75rem;
            color: #6b7280; /* Warna lebih lembut */
            font-weight: 400;
            display: block;
            margin-top: 0.25rem;
        }

        /* Custom Switch */
        .switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: var(--primary-color);
        }

        input:checked+.slider:before {
            transform: translateX(20px);
        }

        trix-editor {
            min-height: 150px;
            background: #fff;
            border-radius: 8px;
            border-color: var(--border-color);
            padding: 1rem;
        }

        /* Tabs Styling */
        .tabs-nav {
            display: flex;
            gap: 0.5rem;
            border-bottom: 2px solid var(--border-color);
            margin-bottom: 2rem;
            flex-wrap: wrap; /* Hilangkan scroll horizontal */
        }

        .tab-btn {
            padding: 0.75rem 1.25rem;
            background: transparent;
            border: none;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--text-secondary);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            white-space: nowrap;
            transition: all 0.2s;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }

        .tab-btn:hover {
            color: var(--primary-color);
            background: rgba(79, 70, 229, 0.03);
        }

        .tab-btn.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
            background: rgba(79, 70, 229, 0.08); /* Indikator aktif lebih jelas */
        }

        /* Dynamic Row Styling */
        .dynamic-row {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
            margin-bottom: 1rem;
            padding: 1rem;
            background: var(--bg-body);
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }

        .dynamic-row-content {
            flex-grow: 1;
            display: grid;
            gap: 0.75rem;
        }

        .unit-card-editor {
            background: var(--bg-body);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
            position: relative;
        }

        .unit-card-editor-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px dashed var(--border-color);
        }
    </style>
@endpush

@section('content')
    <div class="panel" style="max-width: 1040px; margin: 0 auto;" x-data="{ activeTab: 'identity' }">
        <div class="panel-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h2 class="panel-title">Pengaturan Beranda & Sistem</h2>
            <a href="{{ url('/') }}" target="_blank" class="btn" style="background: var(--bg-body); border-color: var(--border-color); font-size: 0.85rem;">
                <i data-feather="external-link"></i> Lihat Website
            </a>
        </div>

        <div class="panel-body">
            @if(session('success'))
                <div style="background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 500; display: flex; align-items: center; gap: 8px;">
                    <i data-feather="check-circle" style="width: 18px; height: 18px;"></i> {{ session('success') }}
                </div>
            @endif

            <!-- Tabs Navigation (8 Tabs) -->
            <div class="tabs-nav">
                <button type="button" class="tab-btn" :class="{ 'active': activeTab === 'identity' }" @click="activeTab = 'identity'">1. Identitas & Kontak</button>
                <button type="button" class="tab-btn" :class="{ 'active': activeTab === 'nav' }" @click="activeTab = 'nav'">2. Navigasi & Hero</button>
                <button type="button" class="tab-btn" :class="{ 'active': activeTab === 'ppdb' }" @click="activeTab = 'ppdb'">3. PPDB & Banner</button>
                <button type="button" class="tab-btn" :class="{ 'active': activeTab === 'profile' }" @click="activeTab = 'profile'">4. Profil & Visi Misi</button>
                <button type="button" class="tab-btn" :class="{ 'active': activeTab === 'units' }" @click="activeTab = 'units'">5. Unit Pendidikan</button>
                <button type="button" class="tab-btn" :class="{ 'active': activeTab === 'curriculum' }" @click="activeTab = 'curriculum'">6. Kurikulum & Program</button>
                <button type="button" class="tab-btn" :class="{ 'active': activeTab === 'layout' }" @click="activeTab = 'layout'">7. Widget & Statistik</button>
                <button type="button" class="tab-btn" :class="{ 'active': activeTab === 'data2' }" @click="activeTab = 'data2'">8. Fasilitas & Ekskul</button>
                <button type="button" class="tab-btn" :class="{ 'active': activeTab === 'seo' }" @click="activeTab = 'seo'">9. SEO & Analytics</button>
            </div>

            <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- TAB 1: IDENTITAS & KONTAK -->
                <div x-show="activeTab === 'identity'" style="display: none;" x-transition>
                    <!-- BRANDING: LOGO, FAVICON & IDENTITAS LEMBAGA -->
                    <div class="setting-section" style="border: 2px solid var(--border-color); background: #ffffff; border-radius: 12px; padding: 1.5rem; margin-bottom: 2rem;">
                        <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem; color: var(--primary-color); display: flex; align-items: center; gap: 8px;">
                            <i data-feather="image"></i> Branding, Logo & Favicon Website
                        </h3>
                        <p class="form-text" style="margin-bottom: 1.5rem;">
                            Atur logo utama sekolah, favicon tab browser, dan identitas nama lembaga yang tampil pada header dan footer website.
                        </p>

                        <!-- Nama & Tagline Lembaga -->
                        <div style="display: grid; grid-template-columns: 1.2fr 1.8fr; gap: 1.25rem; margin-bottom: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Nama Lembaga / Sekolah <span style="color:red;">*</span></label>
                                <input type="text" name="site_name" class="form-control" value="{{ $settings['site_name'] ?? 'LPP AL IRSYAD' }}" required placeholder="Contoh: LPP AL IRSYAD">
                                <span class="form-text">Nama utama lembaga pada header, navbar, dan judul halaman.</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Slogan / Tagline Lembaga</label>
                                <input type="text" name="site_tagline" class="form-control" value="{{ $settings['site_tagline'] ?? 'LAJNAH PENDIDIKAN & PENGAJARAN' }}" placeholder="Contoh: LAJNAH PENDIDIKAN & PENGAJARAN">
                                <span class="form-text">Sub-judul / teks pelengkap di bawah nama lembaga.</span>
                            </div>
                        </div>

                        <!-- Logo, Favicon & Icon Grid -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; background: var(--bg-body); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--border-color);">
                            <!-- 1. Logo Utama -->
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" style="font-weight: 700; display: flex; align-items: center; gap: 6px;">
                                    <i data-feather="layout" style="width: 16px; height: 16px;"></i> Logo Utama Website
                                </label>
                                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
                                    <div style="width: 60px; height: 60px; border-radius: 10px; border: 1px dashed var(--border-color); background: #ffffff; display: flex; align-items: center; justify-content: center; padding: 4px; overflow: hidden; flex-shrink: 0;">
                                        @if(!empty($settings['site_logo']))
                                            <img src="{{ \App\Models\Setting::logoUrl() }}" alt="Logo Preview" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                                        @else
                                            <span style="font-size: 0.75rem; color: #94a3b8;">No Logo</span>
                                        @endif
                                    </div>
                                    <div style="flex-grow: 1;">
                                        <input type="file" name="site_logo_file" class="form-control" accept="image/png,image/jpeg,image/svg+xml,image/webp" style="font-size: 0.8rem; padding: 6px 10px;">
                                        <span class="form-text" style="margin-top: 2px;">Upload file logo (PNG transparan/SVG). Max 4MB.</span>
                                    </div>
                                </div>
                                <input type="text" name="site_logo_url" class="form-control" value="{{ \Illuminate\Support\Str::startsWith($settings['site_logo'] ?? '', ['http://', 'https://']) ? $settings['site_logo'] : '' }}" placeholder="Atau ketik URL gambar (https://...)" style="font-size: 0.8rem;">
                            </div>

                            <!-- 2. Favicon Browser -->
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" style="font-weight: 700; display: flex; align-items: center; gap: 6px;">
                                    <i data-feather="globe" style="width: 16px; height: 16px;"></i> Favicon Tab Browser
                                </label>
                                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
                                    <div style="width: 48px; height: 48px; border-radius: 10px; border: 1px dashed var(--border-color); background: #ffffff; display: flex; align-items: center; justify-content: center; padding: 4px; overflow: hidden; flex-shrink: 0;">
                                        @if(!empty($settings['site_favicon']))
                                            <img src="{{ \App\Models\Setting::faviconUrl() }}" alt="Favicon Preview" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                                        @else
                                            <span style="font-size: 0.7rem; color: #94a3b8;">No Icon</span>
                                        @endif
                                    </div>
                                    <div style="flex-grow: 1;">
                                        <input type="file" name="site_favicon_file" class="form-control" accept="image/x-icon,image/png,image/svg+xml,image/jpeg" style="font-size: 0.8rem; padding: 6px 10px;">
                                        <span class="form-text" style="margin-top: 2px;">Upload file favicon (ICO/PNG/SVG). 32x32px.</span>
                                    </div>
                                </div>
                                <input type="text" name="site_favicon_url" class="form-control" value="{{ \Illuminate\Support\Str::startsWith($settings['site_favicon'] ?? '', ['http://', 'https://']) ? $settings['site_favicon'] : '' }}" placeholder="Atau ketik URL icon (https://...)" style="font-size: 0.8rem;">
                            </div>

                            <!-- 3. Icon / Emblem Brand -->
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" style="font-weight: 700; display: flex; align-items: center; gap: 6px;">
                                    <i data-feather="bookmark" style="width: 16px; height: 16px;"></i> Icon / Emblem Website
                                </label>
                                <div style="display: flex; gap: 12px; align-items: center; margin-bottom: 8px;">
                                    <div style="width: 48px; height: 48px; border-radius: 10px; background: linear-gradient(135deg, var(--primary-color) 0%, #064e3b 100%); display: flex; align-items: center; justify-content: center; color: #fbbf24; font-weight: 800; font-size: 0.9rem; flex-shrink: 0; border: 1px solid var(--border-color); overflow: hidden;">
                                        @if(!empty($settings['site_icon']))
                                            <img src="{{ \App\Models\Setting::urlFor('site_icon', '') }}" alt="Icon Preview" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                                        @else
                                            <span>{{ $settings['site_icon_text'] ?? 'LPP' }}</span>
                                        @endif
                                    </div>
                                    <div style="flex: 1;">
                                        <input type="file" name="site_icon_file" class="form-control" accept="image/*" style="font-size: 0.8rem; padding: 6px 10px;">
                                        <span class="form-text" style="margin-top: 2px;">Upload file icon kotak/badge (PNG/SVG, 1:1).</span>
                                    </div>
                                </div>
                                <div style="display: flex; gap: 8px;">
                                    <input type="text" name="site_icon_text" class="form-control" value="{{ $settings['site_icon_text'] ?? 'LPP' }}" placeholder="Singkatan (mis: LPP)" title="Singkatan Emblem Teks" style="font-weight: 800; letter-spacing: 1px; font-size: 0.8rem; max-width: 140px;">
                                    <input type="text" name="site_icon_url" class="form-control" value="{{ \Illuminate\Support\Str::startsWith($settings['site_icon'] ?? '', ['http://', 'https://']) ? $settings['site_icon'] : '' }}" placeholder="Atau ketik URL icon (https://...)" style="font-size: 0.8rem; flex: 1;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            Informasi Kontak (Top Bar, Footer & Chat)
                        </h3>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Telepon Kantor / Utama</label>
                                <input type="text" name="contact_phone" class="form-control" value="{{ $settings['contact_phone'] ?? '(0267) 1234-567' }}">
                                <span class="form-text">Ditampilkan di bar paling atas dan footer.</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nomor WhatsApp Utama (Chat Floating)</label>
                                <input type="text" name="whatsapp_number" class="form-control" value="{{ $settings['whatsapp_number'] ?? ($settings['contact_phone'] ?? '6281234567890') }}" placeholder="Contoh: 6281234567890">
                                <span class="form-text">Gunakan format internasional diawali 62 (contoh: 6281234567890).</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email Utama</label>
                                <input type="email" name="contact_email" class="form-control" value="{{ $settings['contact_email'] ?? 'info@alirsyadkarawang.sch.id' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Jam Operasional</label>
                                <input type="text" name="contact_hours" class="form-control" value="{{ $settings['contact_hours'] ?? 'Senin - Jumat (07:00 - 15:30)' }}">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Tautan Website SPMB / PPDB Online Global</label>
                                <input type="text" name="contact_ppdb_link" class="form-control" value="{{ $settings['contact_ppdb_link'] ?? '#' }}" placeholder="https://spmb.alirsyadkarawang.sch.id">
                                <span class="form-text">Tautan default tombol SPMB pada menu navbar dan footer.</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Alamat Lengkap Lembaga</label>
                            <textarea name="contact_address" class="form-control" rows="2">{{ $settings['contact_address'] ?? 'Jl. Raya Telukjambe, Sukaluyu, Telukjambe Timur, Karawang, Jawa Barat 41361' }}</textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Deskripsi Singkat Lembaga di Footer</label>
                            <textarea name="footer_desc" class="form-control" rows="3">{{ $settings['footer_desc'] ?? 'LPP (Lajnah Pendidikan dan Pengajaran) Al Irsyad Al Islamiyyah Karawang menaungi dan mengelola seluruh unit pendidikan Islam terpadu (KB-TK, SDIT, SMPIT, SMAIT) yang berlandaskan Al-Qur\'an, As-Sunnah, dan keunggulan sains-teknologi global.' }}</textarea>
                            <span class="form-text">Ditampilkan di kolom kiri bawah pada footer website.</span>
                        </div>
                    </div>

                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            Media Sosial Resmi Lembaga
                        </h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Facebook URL</label>
                                <input type="text" name="social_facebook" class="form-control" value="{{ $settings['social_facebook'] ?? '#' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Instagram URL</label>
                                <input type="text" name="social_instagram" class="form-control" value="{{ $settings['social_instagram'] ?? '#' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">YouTube URL</label>
                                <input type="text" name="social_youtube" class="form-control" value="{{ $settings['social_youtube'] ?? '#' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Twitter / X URL</label>
                                <input type="text" name="social_twitter" class="form-control" value="{{ $settings['social_twitter'] ?? '#' }}">
                            </div>
                        </div>
                    </div>
                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            Pengaturan Keamanan & Sistem
                        </h3>
                        <div class="form-group" style="background: #fff3cd; padding: 1.5rem; border-radius: 8px; border: 1px solid #ffeeba;">
                            <label class="form-label" style="color: #856404; font-weight: 700;">URL Login Admin (Custom Path)</label>
                            <input type="text" name="admin_path" class="form-control" value="{{ $settings['admin_path'] ?? env('ADMIN_PATH', 'admin') }}" placeholder="Contoh: panel-rahasia" style="border-color: #ffeeba; max-width: 400px;">
                            <span class="form-text" style="color: #856404;">
                                <strong>PERHATIAN:</strong> Mengubah URL ini akan langsung mengganti URL halaman login dan dashboard Anda (contoh default: <code>admin</code>). Harap ingat URL baru yang Anda masukkan di sini agar tidak terkunci dari sistem.
                            </span>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: NAVIGASI & HERO -->
                <div x-show="activeTab === 'nav'" style="display: none;" x-transition>
                    <div class="setting-section"
                        x-data="dynamicList({{ $settings['navbar_links'] ?? "[{'label':'Beranda', 'url':'/'}, {'label':'Unit Pendidikan', 'url':'#unit-pendidikan'}, {'label':'Kurikulum Khas', 'url':'#kurikulum-khas'}, {'label':'Fasilitas', 'url':'#programs'}, {'label':'Berita', 'url':'/berita'}]" }})">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--primary-color);">
                            Menu Navigasi Website
                        </h3>
                        <span class="form-text" style="margin-bottom: 1rem;">Atur item menu pada header website. Tombol 'SPMB Online' diatur otomatis di sebelah kanan menu.</span>

                        <template x-for="(item, index) in items" :key="index">
                            <div class="dynamic-row">
                                <div class="dynamic-row-content" style="grid-template-columns: 1fr 1.5fr;">
                                    <input type="text" x-model="item.label" :name="`navbar_links[${index}][label]`" class="form-control" placeholder="Label Menu (ex: Profil)">
                                    <input type="text" x-model="item.url" :name="`navbar_links[${index}][url]`" class="form-control" placeholder="URL atau Anchor (ex: #unit-pendidikan atau /berita)">
                                </div>
                                <button type="button" @click="removeItem(index)" class="btn btn-danger" style="padding: 0.75rem; background: #fee2e2; color: #dc2626; border: none; border-radius: 8px;">
                                    <i data-feather="trash-2"></i>
                                </button>
                            </div>
                        </template>
                        <button type="button" @click="addItem({label: '', url: ''})" class="btn" style="background: var(--bg-body); border: 1px dashed var(--border-color); width: 100%;">
                            <i data-feather="plus"></i> Tambah Menu Navigasi
                        </button>
                    </div>

                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            Slide Utama Beranda (Hero Slide 1)
                        </h3>
                        <div class="form-group">
                            <label class="form-label">Headline (Judul Utama Slide 1)</label>
                            <input type="text" name="hero_title" class="form-control" value="{{ $settings['hero_title'] ?? "Pendidikan Islam Terpadu & Rabbani\nLPP Al Irsyad Al Islamiyyah" }}">
                            <span class="form-text">Gunakan Enter / baris baru jika ingin teks judul bertingkat 2 baris.</span>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Sub-Headline (Deskripsi Pengantar Slide 1)</label>
                            <textarea name="hero_subtitle" class="form-control" rows="3">{{ $settings['hero_subtitle'] ?? 'Lajnah Pendidikan dan Pengajaran (LPP) Al Irsyad Karawang mengelola dan membina jenjang KB-TK, SDIT, SMPIT, hingga SMAIT dengan perpaduan nilai tauhid, adab nabawiyah, dan sains teknologi modern.' }}</textarea>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Teks Tombol Aksi Utama</label>
                                <input type="text" name="hero_btn_text" class="form-control" value="{{ $settings['hero_btn_text'] ?? 'Daftar SPMB Online' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Tautan Tombol Aksi Utama</label>
                                <input type="text" name="hero_btn_link" class="form-control" value="{{ $settings['hero_btn_link'] ?? '#' }}">
                            </div>
                        </div>

                        <div class="form-group" style="padding: 1rem; border: 1px dashed var(--border-color); border-radius: 8px;">
                            <label class="form-label">Tipe Background Slide 1</label>
                            <select name="hero_bg_type" class="form-control" style="margin-bottom: 1rem;">
                                <option value="image" {{ ($settings['hero_bg_type'] ?? 'image') == 'image' ? 'selected' : '' }}>Gambar Latar (Image)</option>
                                <option value="color" {{ ($settings['hero_bg_type'] ?? '') == 'color' ? 'selected' : '' }}>Warna Gradasi Solid Bawaan Tema</option>
                            </select>
                            <label class="form-label">URL Gambar Latar Slide 1</label>
                            <input type="text" name="hero_bg_image" class="form-control" value="{{ $settings['hero_bg_image'] ?? 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&q=80&w=1920' }}">
                            <br><label class="form-label">URL Gambar Ilustrasi Kanan (Slide 1)</label>
                            <input type="text" name="hero_side_image" class="form-control" value="{{ $settings['hero_side_image'] ?? '' }}" placeholder="Biarkan kosong untuk default...">
                            <span class="form-text">Bisa menggunakan link gambar online (Unsplash/CDN) atau path file lokal.</span>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: PPDB & BANNER -->
                <div x-show="activeTab === 'ppdb'" style="display: none;" x-transition>
                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            Pengaturan Konten Banner Pendaftaran (SPMB / PPDB)
                        </h3>

                        <div class="form-group">
                            <label class="form-label">Label / Tagline Badge PPDB di Beranda</label>
                            <input type="text" name="ppdb_badge" class="form-control" value="{{ $settings['ppdb_badge'] ?? 'SPMB TA 2025/2026 - LPP Al Irsyad Karawang' }}" placeholder="Contoh: SPMB TA 2025/2026 - LPP Al Irsyad Karawang">
                            <span class="form-text">Muncul pada badge animasi di bagian atas hero slide utama.</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Judul Utama Banner PPDB (Tengah Beranda)</label>
                            <input type="text" name="ppdb_title" class="form-control" value="{{ $settings['ppdb_title'] ?? 'Pendaftaran Santri Baru (SPMB) Telah Dibuka!' }}" placeholder="Pendaftaran Santri Baru (SPMB) Telah Dibuka!">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Deskripsi Lengkap Banner PPDB</label>
                            <textarea name="ppdb_desc" class="form-control" rows="3" placeholder="Deskripsi informasi pendaftaran...">{{ $settings['ppdb_desc'] ?? 'Raih kesempatan emas mendaftarkan putra-putri tercinta di unit pendidikan unggulan LPP Al Irsyad Karawang (KB-TK, SDIT, SMPIT, SMAIT).' }}</textarea>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Teks Tombol Banner PPDB</label>
                                <input type="text" name="ppdb_btn_text" class="form-control" value="{{ $settings['ppdb_btn_text'] ?? 'Daftar Sekarang' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nomor WhatsApp Khusus Konsultasi SPMB</label>
                                <input type="text" name="ppdb_wa_number" class="form-control" value="{{ $settings['ppdb_wa_number'] ?? ($settings['whatsapp_number'] ?? ($settings['contact_phone'] ?? '6281234567890')) }}" placeholder="Contoh: 6281234567890">
                                <span class="form-text">Nomor yang dihubungi calon orang tua saat menekan tombol Chat SPMB.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: PROFIL & VISI MISI -->
                <div x-show="activeTab === 'profile'" style="display: none;" x-transition>
                    <div class="setting-section">
                        <div class="toggle-wrap" style="margin-bottom: 1.5rem;">
                            <div>
                                <span class="toggle-label">Tampilkan Seksi Sambutan Ketua LPP</span>
                                <span class="toggle-desc">Menampilkan foto dan sambutan pimpinan lembaga di beranda</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="home_show_headmaster" value="1" {{ ($settings['home_show_headmaster'] ?? '1') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="home_headmaster_name">Nama Lengkap & Gelar Ketua LPP</label>
                            <input type="text" id="home_headmaster_name" name="home_headmaster_name" class="form-control" value="{{ $settings['home_headmaster_name'] ?? 'Ketua LPP Al Irsyad Karawang' }}">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="home_headmaster_image">Foto Ketua LPP <small>(Disarankan foto vertikal/kotak jernih, JPG/PNG)</small></label>
                            @if(isset($settings['home_headmaster_image']) && $settings['home_headmaster_image'])
                                <div style="margin-bottom: 1rem; display: flex; align-items: center; gap: 12px;">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($settings['home_headmaster_image']) }}" alt="Ketua LPP" style="height: 100px; border-radius: 8px; border: 1px solid var(--border-color); object-fit: cover;">
                                    <span class="form-text">Foto saat ini terpasang. Pilih file di bawah jika ingin mengganti.</span>
                                </div>
                            @endif
                            <input type="file" id="home_headmaster_image" name="home_headmaster_image" class="form-control" accept="image/*">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="home_headmaster_welcome">Isi Sambutan Ketua LPP</label>
                            <input id="home_headmaster_welcome" type="hidden" name="home_headmaster_welcome" value="{{ $settings['home_headmaster_welcome'] ?? '' }}">
                            <trix-editor input="home_headmaster_welcome" class="trix-content"></trix-editor>
                            <span class="form-text">Jika dikosongkan, teks sambutan standar Lembaga Al Irsyad akan otomatis digunakan.</span>
                        </div>
                    </div>

                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            Visi & Misi Lembaga (LPP)
                        </h3>
                        <div class="form-group">
                            <label class="form-label">Pernyataan Visi Lembaga</label>
                            <textarea name="school_vision" class="form-control" rows="3">{{ $settings['school_vision'] ?? 'Menjadi Lembaga Dakwah Pendidikan Terdepan Dalam Akhlak & Prestasi Serta Menjadi Teladan Bagi Lembaga Lain' }}</textarea>
                        </div>

                        @php
                            $defaultMissionsJson = json_encode([
                                ['text' => 'Menjalankan pendidikan terbaik dalam Akhlak, Al quran, Bahasa Arab dan Bahasa Inggris'],
                                ['text' => 'Menciptakan lingkungan yang mendukung LPP, guru dan siswa untuk berprestasi ditingkat Nasional maupun Internasional'],
                                ['text' => 'Memiliki lembaga training yang mensupport pendidikan di internal maupun eksternal'],
                                ['text' => 'Meningkatkan kualifikasi dan kompetensi SDM dan memiliki karakter da\'i dibidang pendidikan'],
                                ['text' => 'Meningkatkan system pendidikan hingga bertaraf Internasional'],
                                ['text' => 'Melakukan pengembangan lembaga untuk meningkatkan layanan pendidikan kepada masyarakat luas'],
                                ['text' => 'Menyiapkan sarana prasarana pendidikan yang memadai'],
                                ['text' => 'Layak menjadi teladan bagi lembaga lain']
                            ]);
                        @endphp
                        <div class="form-group" x-data="dynamicList({{ !empty($settings['school_missions']) ? $settings['school_missions'] : $defaultMissionsJson }})">
                            <label class="form-label">Poin-Poin Misi Lembaga</label>
                            <template x-for="(item, index) in items" :key="index">
                                <div class="dynamic-row">
                                    <div style="font-weight: 700; color: var(--primary-color); min-width: 24px; padding-top: 0.75rem;" x-text="index + 1 + '.'"></div>
                                    <div class="dynamic-row-content" style="grid-template-columns: 1fr;">
                                        <input type="text" x-model="item.text" :name="`school_missions[${index}][text]`" class="form-control" placeholder="Pernyataan Misi...">
                                    </div>
                                    <button type="button" @click="removeItem(index)" class="btn btn-danger" style="padding: 0.75rem; background: #fee2e2; color: #dc2626; border: none; border-radius: 8px;">
                                        <i data-feather="trash-2"></i>
                                    </button>
                                </div>
                            </template>
                            <button type="button" @click="addItem({text: ''})" class="btn" style="background: var(--bg-body); border: 1px dashed var(--border-color); width: 100%;">
                                <i data-feather="plus"></i> Tambah Poin Misi
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TAB 5: UNIT PENDIDIKAN -->
                <div x-show="activeTab === 'units'" style="display: none;" x-transition>
                    <div class="setting-section">
                        <div class="toggle-wrap" style="margin-bottom: 1.5rem;">
                            <div>
                                <span class="toggle-label">Tampilkan Seksi Unit Pendidikan</span>
                                <span class="toggle-desc">Menampilkan kartu jenjang pendidikan terpadu (KB-TK, SDIT, SMPIT, SMAIT)</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="home_show_units" value="1" {{ ($settings['home_show_units'] ?? '1') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Judul Seksi Unit Pendidikan</label>
                                <input type="text" name="units_section_title" class="form-control" value="{{ $settings['units_section_title'] ?? 'Unit Pendidikan LPP Al Irsyad' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Tagline Kecil di Atas Judul</label>
                                <input type="text" name="units_section_tag" class="form-control" value="{{ $settings['units_section_tag'] ?? 'JENJANG PENDIDIKAN TERPADU' }}">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Deskripsi Pengantar Seksi Unit</label>
                                <textarea name="units_section_desc" class="form-control" rows="2">{{ $settings['units_section_desc'] ?? 'LPP Al Irsyad Al Islamiyyah Karawang menyelenggarakan pendidikan berjenjang dan berkelanjutan dari usia emas anak (PAUD) hingga kematangan akademik tingkat menengah atas.' }}</textarea>
                            </div>
                        </div>

                        @php
                            $defaultUnitsJson = json_encode([
                                [
                                    'badge' => 'DAYCARE, KB & TK',
                                    'age' => 'Usia 0 - 6 Thn (Sejak Lahir)',
                                    'title' => 'Daycare, Playgroup & TK Islam Al Irsyad',
                                    'desc' => 'Layanan terpadu pengasuhan & pendidikan usia emas anak dalam 1 unit: Daycare sejak bayi (newborn/brojol), Playgroup, dan TK Islam berbasis metode Montessori Islami, stimulasi sensori motorik, serta adab nabawiyah sejak dini.',
                                    'image' => 'https://images.unsplash.com/photo-1587654780291-39c9404d746b?auto=format&fit=crop&q=80&w=600',
                                    'pills' => 'Daycare Sejak Bayi, Metode Montessori, Playgroup & TK, Tahfidz Balita',
                                    'spmb_link' => ''
                                ],
                                [
                                    'badge' => 'SEKOLAH DASAR',
                                    'age' => 'Kelas 1 - 6 SD',
                                    'title' => 'SDIT Al Irsyad 01 & 02',
                                    'desc' => 'Sekolah Dasar Islam Terpadu berakreditasi A (Unggul), mengintegrasikan kurikulum nasional, tahfidz intensif, dan pembelajaran sains aplikatif.',
                                    'image' => 'https://images.unsplash.com/photo-1719804320342-b7ebb6bc0ecb?q=80&w=600&auto=format&fit=crop',
                                    'pills' => 'Akreditasi A Unggul, Tahfidz 2-3 Juz, Kelas Internasional (ICP)',
                                    'spmb_link' => ''
                                ],
                                [
                                    'badge' => 'MENENGAH PERTAMA',
                                    'age' => 'Kelas 7 - 9 SMP',
                                    'title' => 'SMPIT Al Irsyad Karawang',
                                    'desc' => 'Pembinaan karakter pemuda Rabbani melalui program Bina Pribadi Islami (BPI), bilingual habit aktif, bimbingan tahfidz, dan eksplorasi STEAM.',
                                    'image' => 'https://plus.unsplash.com/premium_photo-1661331705504-7a513e8b3266?q=80&w=600&auto=format&fit=crop',
                                    'pills' => 'Bina Pribadi Islami, Bilingual Arab & Inggris, Kelas Internasional (ICP)',
                                    'spmb_link' => ''
                                ],
                                [
                                    'badge' => 'MENENGAH ATAS',
                                    'age' => 'Kelas 10 - 12 SMA',
                                    'title' => 'SMAIT Al Irsyad Karawang',
                                    'desc' => 'Mencetak kader pemimpin dan da\'i berprestasi tinggi yang siap menembus PTN favorit, kedinasan, kampus Timur Tengah, maupun perguruan tinggi dunia.',
                                    'image' => 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=600',
                                    'pills' => 'Lulusan PTN & Kedinasan, Sanad Tahfidz Lanjutan, Riset & Kelas Internasional',
                                    'spmb_link' => ''
                                ]
                            ]);
                        @endphp

                        <div x-data="dynamicList({{ !empty($settings['units_data']) ? $settings['units_data'] : $defaultUnitsJson }})">
                            <h4 style="font-size: 1rem; font-weight: 700; margin-bottom: 1rem; color: var(--text-primary);">
                                Daftar Kartu Unit Pendidikan
                            </h4>

                            <template x-for="(item, index) in items" :key="index">
                                <div class="unit-card-editor">
                                    <div class="unit-card-editor-header">
                                        <strong style="color: var(--primary-color); font-size: 0.95rem;">
                                            Unit #<span x-text="index + 1"></span>: <span x-text="item.title || 'Unit Baru'"></span>
                                        </strong>
                                        <button type="button" @click="removeItem(index)" class="btn btn-danger" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; background: #fee2e2; color: #dc2626; border: none; border-radius: 6px;">
                                            <i data-feather="trash-2" style="width: 14px; height: 14px;"></i> Hapus Unit
                                        </button>
                                    </div>

                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 0.75rem;">
                                        <div>
                                            <label class="form-label" style="font-size: 0.8rem;">Nama Unit</label>
                                            <input type="text" x-model="item.title" :name="`units_data[${index}][title]`" class="form-control" placeholder="Contoh: SDIT Al Irsyad 01 & 02" required>
                                        </div>
                                        <div>
                                            <label class="form-label" style="font-size: 0.8rem;">Badge Jenjang</label>
                                            <input type="text" x-model="item.badge" :name="`units_data[${index}][badge]`" class="form-control" placeholder="Contoh: SEKOLAH DASAR">
                                        </div>
                                    </div>

                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 0.75rem;">
                                        <div>
                                            <label class="form-label" style="font-size: 0.8rem;">Rentang Usia / Kelas</label>
                                            <input type="text" x-model="item.age" :name="`units_data[${index}][age]`" class="form-control" placeholder="Contoh: Kelas 1 - 6 SD">
                                        </div>
                                        <div>
                                            <label class="form-label" style="font-size: 0.8rem;">URL Foto Cover Unit</label>
                                            <input type="text" x-model="item.image" :name="`units_data[${index}][image]`" class="form-control" placeholder="https://...">
                                        </div>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 0.75rem;">
                                        <label class="form-label" style="font-size: 0.8rem;">Deskripsi Singkat Keunggulan Unit</label>
                                        <textarea x-model="item.desc" :name="`units_data[${index}][desc]`" class="form-control" rows="2" placeholder="Deskripsi ringkas unit..."></textarea>
                                    </div>

                                    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 1rem;">
                                        <div>
                                            <label class="form-label" style="font-size: 0.8rem;">Poin-Poin Tag Keunggulan (Pisahkan dengan koma)</label>
                                            <input type="text" x-model="item.pills" :name="`units_data[${index}][pills]`" class="form-control" placeholder="Akreditasi A Unggul, Tahfidz 2 Juz, Smart Class">
                                        </div>
                                        <div>
                                            <label class="form-label" style="font-size: 0.8rem;">Link SPMB Unit (Opsional)</label>
                                            <input type="text" x-model="item.spmb_link" :name="`units_data[${index}][spmb_link]`" class="form-control" placeholder="Kosongkan jika pakai default">
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <button type="button" @click="addItem({title: '', badge: '', age: '', desc: '', image: '', pills: '', spmb_link: ''})" class="btn" style="background: var(--bg-body); border: 1px dashed var(--border-color); width: 100%;">
                                <i data-feather="plus"></i> Tambah Kartu Unit Pendidikan
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TAB 6: KURIKULUM & PROGRAM -->
                <div x-show="activeTab === 'curriculum'" style="display: none;" x-transition>
                    <!-- Pearson Partnership Hero Slide Configuration -->
                    <div class="setting-section" style="border-left: 4px solid #f59e0b; padding-left: 1.5rem;">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--primary-color); display: flex; align-items: center; gap: 8px;">
                            <i data-feather="globe" style="color: #f59e0b;"></i> Slide Kerjasama Kurikulum Pearson (Hero Slider)
                        </h3>
                        <span class="form-text" style="margin-bottom: 1.25rem;">Pengaturan slide khusus program Sekolah Internasional / Pearson International Curriculum pada banner slider beranda.</span>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1rem;">
                            <div class="form-group">
                                <label class="form-label">Badge Label Slide</label>
                                <input type="text" name="pearson_slide_badge" class="form-control" value="{{ $settings['pearson_slide_badge'] ?? 'OFFICIAL PEARSON EDEXCEL PARTNER' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Link Tombol Slide</label>
                                <input type="text" name="pearson_slide_link" class="form-control" value="{{ $settings['pearson_slide_link'] ?? 'https://www.pearson.com' }}">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label class="form-label">Judul Besar Slide</label>
                            <input type="text" name="pearson_slide_title" class="form-control" value="{{ $settings['pearson_slide_title'] ?? 'Sekolah Internasional & Kurikulum Pearson (UK)' }}">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Deskripsi / Subtitle Slide</label>
                            <textarea name="pearson_slide_subtitle" class="form-control" rows="2">{{ $settings['pearson_slide_subtitle'] ?? 'LPP Al Irsyad Al Islamiyyah Karawang menyelenggarakan International Class Program (ICP) yang mengadopsi kurikulum internasional Pearson Edexcel, memadukan standar akademik dunia, bilingual aktif (Inggris & Arab), serta adab tauhid Rabbani.' }}</textarea>
                        </div>
                    </div>

                    <div class="setting-section">
                        <div class="toggle-wrap" style="margin-bottom: 1.5rem;">
                            <div>
                                <span class="toggle-label">Tampilkan Seksi Kurikulum Khas & Program Unggulan</span>
                                <span class="toggle-desc">Menampilkan showcase pilar kurikulum khas dan kartu program unggulan</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="home_show_curriculum" value="1" {{ ($settings['home_show_curriculum'] ?? '1') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>

                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            Showcase Kurikulum Khas Terpadu Al Irsyad
                        </h3>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Tagline Showcase</label>
                                <input type="text" name="curriculum_tag" class="form-control" value="{{ $settings['curriculum_tag'] ?? 'KURIKULUM KHAS TERPADU' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Judul Besar Showcase</label>
                                <input type="text" name="curriculum_headline" class="form-control" value="{{ $settings['curriculum_headline'] ?? 'Fondasi Adab Qur\'ani & Keunggulan Intelektual' }}">
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Deskripsi Showcase Kurikulum</label>
                                <textarea name="curriculum_desc" class="form-control" rows="3">{{ $settings['curriculum_desc'] ?? 'Kurikulum Khas dirancang secara komprehensif memadukan Kurikulum Merdeka Nasional dengan Kurikulum Internasional Pearson (UK), hafalan Al-Qur\'an bersanad, kemampuan bilingual aktif (Arab & Inggris), serta adab luhur sesuai teladan Rasulullah ﷺ.' }}</textarea>
                            </div>
                        </div>

                        @php
                            $defaultPillarsJson = json_encode([
                                [
                                    'icon' => 'book-open',
                                    'title' => '1. Tahfidz & Tahsin Bersanad',
                                    'desc' => 'Bimbingan talaqqi intensif, munaqosyah bersanad, tasmi\' berkala, dan sertifikasi tahfidz mutqin.'
                                ],
                                [
                                    'icon' => 'heart',
                                    'title' => '2. Bina Pribadi Islami (BPI)',
                                    'desc' => 'Pembiasaan adab nabawiyah, sholat fardhu & dhuha berjamaah, dzikir matsurat, serta adab birrul walidain.'
                                ],
                                [
                                    'icon' => 'globe',
                                    'title' => '3. Pearson Curriculum & Bilingual',
                                    'desc' => 'Adopsi kurikulum internasional Pearson (UK), daily immersion bahasa Inggris & Arab, dan persiapan kualifikasi global.'
                                ],
                                [
                                    'icon' => 'cpu',
                                    'title' => '4. STEAM & Coding Literacy',
                                    'desc' => 'Eksperimen sains aplikatif, nalar berpikir komputasi, robotic dasar, dan literasi teknologi era digital.'
                                ]
                            ]);
                        @endphp

                        <div x-data="dynamicList({{ !empty($settings['curriculum_pillars']) ? $settings['curriculum_pillars'] : $defaultPillarsJson }})" style="margin-bottom: 2rem;">
                            <label class="form-label" style="font-weight: 700; color: var(--primary-color);">4 Pilar Utama Kurikulum Khas</label>
                            <span class="form-text" style="margin-bottom: 1rem;">Gunakan nama icon dari <a href="https://feathericons.com/" target="_blank">Feather Icons</a> (misal: book-open, heart, globe, cpu, code, award).</span>

                            <template x-for="(item, index) in items" :key="index">
                                <div class="dynamic-row">
                                    <div class="dynamic-row-content" style="grid-template-columns: 100px 1.5fr 2.5fr;">
                                        <input type="text" x-model="item.icon" :name="`curriculum_pillars[${index}][icon]`" class="form-control" placeholder="Icon">
                                        <input type="text" x-model="item.title" :name="`curriculum_pillars[${index}][title]`" class="form-control" placeholder="Judul Pilar">
                                        <input type="text" x-model="item.desc" :name="`curriculum_pillars[${index}][desc]`" class="form-control" placeholder="Keterangan Pilar">
                                    </div>
                                    <button type="button" @click="removeItem(index)" class="btn btn-danger" style="padding: 0.75rem; background: #fee2e2; color: #dc2626; border: none; border-radius: 8px;">
                                        <i data-feather="trash-2"></i>
                                    </button>
                                </div>
                            </template>
                            <button type="button" @click="addItem({icon: 'star', title: '', desc: ''})" class="btn" style="background: var(--bg-body); border: 1px dashed var(--border-color); width: 100%;">
                                <i data-feather="plus"></i> Tambah Pilar Kurikulum
                            </button>
                        </div>
                    </div>

                    <div class="setting-section" x-data="dynamicList({{ $settings['superior_programs'] ?? "[{'icon':'globe', 'title':'Pearson International Curriculum', 'desc':'Kurikulum internasional Pearson (UK) untuk penguasaan bahasa Inggris, matematika, dan sains global.'}, {'icon':'book', 'title':'Kurikulum Khas Al Irsyad', 'desc':'Kurikulum khusus Al Irsyad menyeimbangkan dunia dan akhirat berakar adab Qur\'ani.'}, {'icon':'heart', 'title':'Tahsin & Tahfidz Bersanad', 'desc':'Program talaqqi intensif dan munaqosyah hafalan Al-Qur\'an hingga bersanad mutqin.'}, {'icon':'monitor', 'title':'STEAM & Coding Dev', 'desc':'Pelatihan logika pemrograman dasar, eksperimen sains, dan robotika.'}]" }})">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--primary-color);">
                            Fokus Pengembangan & Program Unggulan (Grid Kartu)
                        </h3>
                        <span class="form-text" style="margin-bottom: 1rem;">Gunakan nama icon dari <a href="https://feathericons.com/" target="_blank">Feather Icons</a> (ex: globe, book, heart, monitor, star, shield)</span>

                        <template x-for="(item, index) in items" :key="index">
                            <div class="dynamic-row">
                                <div class="dynamic-row-content" style="grid-template-columns: 100px 1.5fr 2.5fr;">
                                    <input type="text" x-model="item.icon" :name="`superior_programs[${index}][icon]`" class="form-control" placeholder="Icon">
                                    <input type="text" x-model="item.title" :name="`superior_programs[${index}][title]`" class="form-control" placeholder="Judul Program">
                                    <input type="text" x-model="item.desc" :name="`superior_programs[${index}][desc]`" class="form-control" placeholder="Deskripsi Singkat">
                                </div>
                                <button type="button" @click="removeItem(index)" class="btn btn-danger" style="padding: 0.75rem; background: #fee2e2; color: #dc2626; border: none; border-radius: 8px;">
                                    <i data-feather="trash-2"></i>
                                </button>
                            </div>
                        </template>
                        <button type="button" @click="addItem({icon: 'award', title: '', desc: ''})" class="btn" style="background: var(--bg-body); border: 1px dashed var(--border-color); width: 100%;">
                            <i data-feather="plus"></i> Tambah Program Unggulan
                        </button>
                    </div>
                </div>

                <!-- TAB 7: WIDGET & STATISTIK -->
                <div x-show="activeTab === 'layout'" style="display: none;" x-transition>
                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            Widget Jadwal Sholat (Aladhan API)
                        </h3>

                        <div class="toggle-wrap">
                            <div>
                                <span class="toggle-label">Tampilkan Widget Jadwal Sholat</span>
                                <span class="toggle-desc">Menghitung otomatis jadwal 5 waktu sholat berdasarkan koordinat lokasi</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="home_show_prayer" value="1" {{ ($settings['home_show_prayer'] ?? '1') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1rem;">
                            <div class="form-group">
                                <label class="form-label">Koordinat Latitude (Karawang: -6.3227)</label>
                                <input type="text" name="prayer_lat" class="form-control" value="{{ $settings['prayer_lat'] ?? '-6.3227' }}">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Koordinat Longitude (Karawang: 107.3075)</label>
                                <input type="text" name="prayer_lon" class="form-control" value="{{ $settings['prayer_lon'] ?? '107.3075' }}">
                            </div>
                        </div>
                    </div>

                    <div class="setting-section" x-data="dynamicList({{ $settings['stats_data'] ?? "[{'num':'4', 'label':'Unit Pendidikan (TK-SMA)'}, {'num':'1.500+', 'label':'Santri & Siswa Aktif'}, {'num':'120+', 'label':'Asatidz & Pendidik'}, {'num':'A', 'label':'Akreditasi Unggul'}, {'num':'300+', 'label':'Prestasi & Penghargaan'}]" }})">
                        <div class="toggle-wrap" style="margin-bottom: 1.5rem;">
                            <div>
                                <span class="toggle-label">Tampilkan Baris Angka Statistik</span>
                                <span class="toggle-desc">Menampilkan banner angka prestasi dan statistik lembaga</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="home_show_stats" value="1" {{ ($settings['home_show_stats'] ?? '1') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>

                        <h4 style="font-size: 1rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--primary-color);">Data Angka Statistik</h4>
                        <span class="form-text" style="margin-bottom: 1rem;">Maksimal 5 item untuk tampilan optimal di layar desktop.</span>

                        <template x-for="(item, index) in items" :key="index">
                            <div class="dynamic-row">
                                <div class="dynamic-row-content" style="grid-template-columns: 1fr 2fr;">
                                    <input type="text" x-model="item.num" :name="`stats_data[${index}][num]`" class="form-control" placeholder="Angka (ex: 1.500+)">
                                    <input type="text" x-model="item.label" :name="`stats_data[${index}][label]`" class="form-control" placeholder="Label Keterangan (ex: Santri & Siswa Aktif)">
                                </div>
                                <button type="button" @click="removeItem(index)" class="btn btn-danger" style="padding: 0.75rem; background: #fee2e2; color: #dc2626; border: none; border-radius: 8px;">
                                    <i data-feather="trash-2"></i>
                                </button>
                            </div>
                        </template>
                        <button type="button" @click="addItem({num: '', label: ''})" class="btn" style="background: var(--bg-body); border: 1px dashed var(--border-color); width: 100%;">
                            <i data-feather="plus"></i> Tambah Angka Statistik
                        </button>
                    </div>

                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            Gaya Tampilan & Saklar Seksi Lainnya
                        </h3>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                            <div class="form-group">
                                <label class="form-label">Style Tampilan Agenda Kegiatan</label>
                                <select name="agenda_style" class="form-control">
                                    <option value="grid" {{ ($settings['agenda_style'] ?? 'grid') == 'grid' ? 'selected' : '' }}>Grid Kotak Besar (2 Kolom)</option>
                                    <option value="list" {{ ($settings['agenda_style'] ?? '') == 'list' ? 'selected' : '' }}>List Vertikal Minimalis</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Style Tampilan Berita Terkini</label>
                                <select name="news_style" class="form-control">
                                    <option value="grid3" {{ ($settings['news_style'] ?? 'grid3') == 'grid3' ? 'selected' : '' }}>Grid 3 Kolom</option>
                                    <option value="slider" {{ ($settings['news_style'] ?? '') == 'slider' ? 'selected' : '' }}>Carousel Slider Berita (Bisa Digeser)</option>
                                </select>
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label class="form-label">Jumlah Maksimal Testimoni di Slider Beranda</label>
                                <input type="number" name="home_testimonials_limit" class="form-control" min="1" max="20" value="{{ $settings['home_testimonials_limit'] ?? '5' }}" placeholder="5">
                                <span class="form-text">Berapa banyak kartu testimoni yang dimuat di carousel beranda sebelum pengunjung mengklik tombol 'Lihat Semua Testimoni' (disarankan: 4 - 6).</span>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            @php
                                $toggles = [
                                    'home_show_news' => ['Tampilkan Seksi Berita Terkini', 'Berita & pengumuman dari database posts'],
                                    'home_show_events' => ['Tampilkan Seksi Agenda Kegiatan', 'Kalender kegiatan sekolah terdekat (otomatis disembunyikan jika belum ada agenda)'],
                                    'home_show_testimonials' => ['Tampilkan Seksi Testimonial', 'Kutipan apresiasi orang tua, siswa, dan alumni'],
                                    'home_show_teachers' => ['Tampilkan Pimpinan & SDM', 'Daftar pendidik dari menu Data SDM & Pimpinan (otomatis disembunyikan jika kosong)'],
                                    'home_show_partnership' => ['Tampilkan Seksi Kemitraan (Partnership)', 'Baris logo mitra resmi (GSE, Pearson, Mustaqili, Komite, Code.org, Perpusnas)'],
                                ];
                            @endphp
                            @foreach($toggles as $key => $info)
                                <div class="toggle-wrap" style="margin-bottom: 0;">
                                    <div>
                                        <span class="toggle-label" style="font-size: 0.875rem;">{{ $info[0] }}</span>
                                        <span class="toggle-desc">{{ $info[1] }}</span>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" name="{{ $key }}" value="1" {{ ($settings[$key] ?? '1') == '1' ? 'checked' : '' }}>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- PARTNERSHIP SETTINGS -->
                    <div class="setting-section" x-data="dynamicList({{ json_encode(\App\Models\Setting::getPartners()) }})">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--primary-color);">
                            <i data-feather="link" style="width: 18px; height: 18px; margin-right: 6px; vertical-align: middle;"></i>
                            Kemitraan & Mitra Resmi (Partnership)
                        </h3>
                        <span class="form-text" style="margin-bottom: 1.5rem;">
                            Kelola logo mitra, nama lembaga, dan tautan kerjasama yang tampil pada seksi Partnership di beranda.
                        </span>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">Judul Seksi Partnership</label>
                                <input type="text" name="partnership_title" class="form-control" value="{{ $settings['partnership_title'] ?? 'PARTNERSHIP' }}" placeholder="PARTNERSHIP">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">Sub-Judul / Label Atas</label>
                                <input type="text" name="partnership_subtitle" class="form-control" value="{{ $settings['partnership_subtitle'] ?? 'Jaringan Kemitraan Strategis' }}" placeholder="Jaringan Kemitraan Strategis">
                            </div>
                        </div>

                        <h4 style="font-size: 1rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--primary-color);">Daftar Mitra / Logo Partner</h4>
                        <span class="form-text" style="margin-bottom: 1rem;">Logo dapat berupa path lokal (contoh: <code>images/partners/gse.png</code>) atau link gambar URL lengkap.</span>

                        <template x-for="(item, index) in items" :key="index">
                            <div class="dynamic-row" style="background: var(--bg-body, #f8fafc); border: 1px solid var(--border-color, #e2e8f0); border-radius: 12px; padding: 14px; margin-bottom: 12px;">
                                <div class="dynamic-row-content" style="display: grid; grid-template-columns: 2fr 3fr 3fr 1fr; gap: 12px; align-items: flex-end;">
                                    <div>
                                        <label style="font-size: 0.78rem; color: #475569; font-weight: 600; display: block; margin-bottom: 4px;">Nama Mitra</label>
                                        <input type="text" x-model="item.name" :name="`partners_list[${index}][name]`" class="form-control" placeholder="Nama (ex: GSE, Pearson)">
                                    </div>
                                    <div>
                                        <label style="font-size: 0.78rem; color: #475569; font-weight: 600; display: block; margin-bottom: 4px;">Path / URL Logo</label>
                                        <input type="text" x-model="item.logo" :name="`partners_list[${index}][logo]`" class="form-control" placeholder="images/partners/... atau https://...">
                                    </div>
                                    <div>
                                        <label style="font-size: 0.78rem; color: #475569; font-weight: 600; display: block; margin-bottom: 4px;">Tautan Tujuan (URL)</label>
                                        <input type="text" x-model="item.url" :name="`partners_list[${index}][url]`" class="form-control" placeholder="/pearson-icp atau https://...">
                                    </div>
                                    <div>
                                        <button type="button" @click="removeItem(index)" class="btn btn-danger" title="Hapus Mitra" style="padding: 0.65rem 0.85rem; background: #fee2e2; color: #dc2626; border: none; border-radius: 8px; width: 100%; display: flex; align-items: center; justify-content: center;">
                                            <i data-feather="trash-2" style="width: 16px; height: 16px;"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <button type="button" @click="addItem({name: '', logo: '', url: '', desc: ''})" class="btn" style="background: var(--bg-body, #f8fafc); border: 1px dashed var(--border-color, #cbd5e1); width: 100%; padding: 12px; font-weight: 600; color: var(--primary-color);">
                            <i data-feather="plus" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"></i> Tambah Mitra / Logo Baru
                        </button>
                    </div>
                </div>

                <!-- TAB 8: FASILITAS & EKSKUL -->
                <div x-show="activeTab === 'data2'" style="display: none;" x-transition>
                    <div class="setting-section">
                        <div class="toggle-wrap" style="margin-bottom: 1.5rem;">
                            <div>
                                <span class="toggle-label">Tampilkan Seksi Fasilitas & Ekstrakurikuler</span>
                                <span class="toggle-desc">Menampilkan daftar sarana kampus modern dan kegiatan ekstrakurikuler santri</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="home_show_facilities" value="1" {{ ($settings['home_show_facilities'] ?? '1') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="setting-section" x-data="dynamicList({{ $settings['facilities_list'] ?? "[{'name':'Masjid Jami Al Irsyad'}, {'name':'Lab Komputer (iMac & PC)'}, {'name':'Perpustakaan Digital & E-Library'}, {'name':'Laboratorium Sains IPA & Fisika'}, {'name':'Sport Center (Futsal, Basket, Panahan)'}, {'name':'Ruang Kelas Smart AC & Proyektor'}]" }})">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--primary-color);">
                            Daftar Fasilitas Utama Sekolah
                        </h3>
                        <span class="form-text" style="margin-bottom: 1rem;">Daftar sarana penunjang yang tampil pada seksi Fasilitas Sekolah.</span>

                        <template x-for="(item, index) in items" :key="index">
                            <div class="dynamic-row">
                                <div class="dynamic-row-content" style="grid-template-columns: 1fr;">
                                    <input type="text" x-model="item.name" :name="`facilities_list[${index}][name]`" class="form-control" placeholder="Nama Fasilitas...">
                                </div>
                                <button type="button" @click="removeItem(index)" class="btn btn-danger" style="padding: 0.75rem; background: #fee2e2; color: #dc2626; border: none; border-radius: 8px;">
                                    <i data-feather="trash-2"></i>
                                </button>
                            </div>
                        </template>
                        <button type="button" @click="addItem({name: ''})" class="btn" style="background: var(--bg-body); border: 1px dashed var(--border-color); width: 100%;">
                            <i data-feather="plus"></i> Tambah Fasilitas
                        </button>
                    </div>

                    <div class="setting-section" x-data="dynamicList({{ $settings['extracurriculars_list'] ?? "[{'name':'Coding & Robotik', 'highlight':'1'}, {'name':'Tahfidz Club', 'highlight':'1'}, {'name':'Panahan Tradisional', 'highlight':'1'}, {'name':'Desain Grafis & Multimedia', 'highlight':'1'}, {'name':'Basket & Futsal', 'highlight':'0'}, {'name':'Pramuka SIT', 'highlight':'0'}, {'name':'English Club & Muhadhoroh', 'highlight':'0'}, {'name':'Pencak Silat', 'highlight':'0'}]" }})">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--primary-color);">
                            Daftar Ekstrakurikuler
                        </h3>
                        <span class="form-text" style="margin-bottom: 1rem;">Tandai 'Di-Highlight' untuk memberi lencana warna emas/hijau khusus.</span>

                        <template x-for="(item, index) in items" :key="index">
                            <div class="dynamic-row">
                                <div class="dynamic-row-content" style="grid-template-columns: 3fr 1fr;">
                                    <input type="text" x-model="item.name" :name="`extracurriculars_list[${index}][name]`" class="form-control" placeholder="Nama Ekskul (ex: Robotik, Panahan)">
                                    <select x-model="item.highlight" :name="`extracurriculars_list[${index}][highlight]`" class="form-control">
                                        <option value="0">Normal</option>
                                        <option value="1">Di-Highlight (Lencana Unggulan)</option>
                                    </select>
                                </div>
                                <button type="button" @click="removeItem(index)" class="btn btn-danger" style="padding: 0.75rem; background: #fee2e2; color: #dc2626; border: none; border-radius: 8px;">
                                    <i data-feather="trash-2"></i>
                                </button>
                            </div>
                        </template>
                        <button type="button" @click="addItem({name: '', highlight: '0'})" class="btn" style="background: var(--bg-body); border: 1px dashed var(--border-color); width: 100%;">
                            <i data-feather="plus"></i> Tambah Ekstrakurikuler
                        </button>
                    </div>
                </div>

                <!-- Sticky Submit Button -->
                <!-- SEO & ANALYTICS TAB -->
                <div x-show="activeTab === 'seo'" style="display: none;" x-transition>
                    
                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            <i data-feather="search" style="width: 18px; height: 18px; margin-right: 6px; vertical-align: middle;"></i> Meta & Judul (Title & Meta)
                        </h3>
                        
                        <div class="form-group">
                            <label class="form-label" for="seo_homepage_title">Judul Beranda (Homepage Title)</label>
                            <input type="text" id="seo_homepage_title" name="seo_homepage_title" class="form-control"
                                value="{{ old('seo_homepage_title', $settings['seo_homepage_title'] ?? '') }}" placeholder="Contoh: SDIT Al Irsyad - Cerdas, Sholeh, Berprestasi">
                            <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Kosongkan jika ingin mengikuti format default situs.</small>
                        </div>

                        <div style="display: grid; grid-template-columns: 3fr 1fr; gap: 1rem;">
                            <div class="form-group">
                                <label class="form-label" for="seo_default_title_format">Format Judul Default (Title Format)</label>
                                <input type="text" id="seo_default_title_format" name="seo_default_title_format" class="form-control"
                                    value="{{ old('seo_default_title_format', $settings['seo_default_title_format'] ?? '%title% - SDIT Al Irsyad') }}">
                                <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Variabel didukung: <code>%title%</code></small>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="seo_title_separator">Pemisah Judul</label>
                                <input type="text" id="seo_title_separator" name="seo_title_separator" class="form-control"
                                    value="{{ old('seo_title_separator', $settings['seo_title_separator'] ?? '-') }}" placeholder="-" style="text-align: center;">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="seo_default_description">Default Meta Description</label>
                            <textarea id="seo_default_description" name="seo_default_description" class="form-control" rows="3">{{ old('seo_default_description', $settings['seo_default_description'] ?? '') }}</textarea>
                            <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Digunakan sebagai cadangan jika berita/halaman tidak punya deskripsi tersendiri.</small>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="seo_default_keywords">Default Meta Keywords</label>
                            <input type="text" id="seo_default_keywords" name="seo_default_keywords" class="form-control"
                                value="{{ old('seo_default_keywords', $settings['seo_default_keywords'] ?? '') }}" placeholder="sekolah, islam, sdit">
                            <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Pisahkan dengan koma.</small>
                        </div>
                    </div>

                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            <i data-feather="cpu" style="width: 18px; height: 18px; margin-right: 6px; vertical-align: middle;"></i> Pengaturan Robot (Crawler Meta)
                        </h3>
                        
                        @php 
                            $globalRobots = json_decode($settings['seo_robots_global'] ?? '["index"]', true);
                            if (!is_array($globalRobots)) $globalRobots = ['index'];
                        @endphp
                        <div class="form-group">
                            <label class="form-label">Global Robots Meta</label>
                            <div style="display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 0.5rem;">
                                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                    <input type="checkbox" name="seo_robots_global[]" value="index" {{ in_array('index', $globalRobots) ? 'checked' : '' }}> Index
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                    <input type="checkbox" name="seo_robots_global[]" value="noindex" {{ in_array('noindex', $globalRobots) ? 'checked' : '' }}> No Index
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                    <input type="checkbox" name="seo_robots_global[]" value="follow" {{ in_array('follow', $globalRobots) ? 'checked' : '' }}> Follow
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                    <input type="checkbox" name="seo_robots_global[]" value="nofollow" {{ in_array('nofollow', $globalRobots) ? 'checked' : '' }}> No Follow
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                    <input type="checkbox" name="seo_robots_global[]" value="noarchive" {{ in_array('noarchive', $globalRobots) ? 'checked' : '' }}> No Archive
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                    <input type="checkbox" name="seo_robots_global[]" value="noimageindex" {{ in_array('noimageindex', $globalRobots) ? 'checked' : '' }}> No Image Index
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                                    <input type="checkbox" name="seo_robots_global[]" value="nosnippet" {{ in_array('nosnippet', $globalRobots) ? 'checked' : '' }}> No Snippet
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            <i data-feather="link" style="width: 18px; height: 18px; margin-right: 6px; vertical-align: middle;"></i> Breadcrumbs & Link Eksternal
                        </h3>

                        <div class="toggle-wrap" style="margin-bottom: 1rem;">
                            <div>
                                <span class="toggle-label">Aktifkan Breadcrumbs (Navigasi Berjejak)</span>
                                <span class="toggle-desc">Menampilkan jalur navigasi halaman saat ini (ex: Beranda &raquo; Berita &raquo; Prestasi).</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="seo_breadcrumbs_enabled" value="1" {{ ($settings['seo_breadcrumbs_enabled'] ?? '0') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 1.5rem;">
                            <label class="form-label" for="seo_breadcrumbs_separator">Pemisah Breadcrumbs</label>
                            <input type="text" id="seo_breadcrumbs_separator" name="seo_breadcrumbs_separator" class="form-control" style="width: 150px; text-align: center;"
                                value="{{ old('seo_breadcrumbs_separator', $settings['seo_breadcrumbs_separator'] ?? '-') }}">
                        </div>

                        <div class="toggle-wrap" style="margin-bottom: 1rem;">
                            <div>
                                <span class="toggle-label">Nofollow Link Eksternal</span>
                                <span class="toggle-desc">Menambahkan rel="nofollow" secara otomatis ke tautan yang mengarah ke luar website.</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="seo_nofollow_external_links" value="1" {{ ($settings['seo_nofollow_external_links'] ?? '0') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>

                        <div class="toggle-wrap">
                            <div>
                                <span class="toggle-label">Buka Tautan Eksternal di Tab Baru</span>
                                <span class="toggle-desc">Menambahkan target="_blank" secara otomatis pada tautan eksternal.</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="seo_new_window_external_links" value="1" {{ ($settings['seo_new_window_external_links'] ?? '0') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            <i data-feather="share-2" style="width: 18px; height: 18px; margin-right: 6px; vertical-align: middle;"></i> Open Graph (Sosial Media)
                        </h3>
                        <p style="color: var(--text-secondary); font-size: 0.875rem; margin-bottom: 1rem;">Gambar default yang akan muncul saat link dibagikan (WhatsApp, FB) jika halaman tidak punya gambar.</p>

                        <div class="form-group">
                            @if(!empty($settings['seo_default_image']))
                                <div style="margin-bottom: 1rem;">
                                    <img src="{{ Str::startsWith($settings['seo_default_image'], 'http') ? $settings['seo_default_image'] : Storage::url($settings['seo_default_image']) }}" alt="Default OG Image" style="max-width: 300px; border-radius: 8px; border: 1px solid var(--border-color);">
                                </div>
                            @elseif(!empty($settings['seo_default_og_image_url']))
                                <div style="margin-bottom: 1rem;">
                                    <img src="{{ $settings['seo_default_og_image_url'] }}" alt="Default OG Image (Rank Math)" style="max-width: 300px; border-radius: 8px; border: 1px solid var(--border-color);">
                                </div>
                            @endif
                            <input type="file" name="seo_default_image" class="form-control" accept="image/*">
                            <input type="hidden" name="seo_default_og_image_url" value="{{ $settings['seo_default_og_image_url'] ?? '' }}">
                            <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Disarankan ukuran 1200x630 pixels.</small>
                        </div>
                    </div>

                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            <i data-feather="bar-chart-2" style="width: 18px; height: 18px; margin-right: 6px; vertical-align: middle;"></i> Webmaster Tools & Analytics
                        </h3>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="form-group">
                                <label class="form-label" for="seo_google_site_verification">Google Site Verification Code</label>
                                <input type="text" id="seo_google_site_verification" name="seo_google_site_verification" class="form-control"
                                    value="{{ old('seo_google_site_verification', $settings['seo_google_site_verification'] ?? '') }}">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="seo_bing_site_verification">Bing Site Verification Code</label>
                                <input type="text" id="seo_bing_site_verification" name="seo_bing_site_verification" class="form-control"
                                    value="{{ old('seo_bing_site_verification', $settings['seo_bing_site_verification'] ?? '') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="seo_google_analytics">Google Analytics 4 Measurement ID</label>
                            <input type="text" id="seo_google_analytics" name="seo_google_analytics" class="form-control"
                                value="{{ old('seo_google_analytics', $settings['seo_google_analytics'] ?? '') }}" placeholder="Contoh: G-XXXXXXXXXX">
                        </div>
                    </div>

                    <div class="setting-section">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <h3 style="font-size: 1.125rem; font-weight: 600; color: var(--primary-color); margin: 0;">
                                <i data-feather="activity" style="width: 18px; height: 18px; margin-right: 6px; vertical-align: middle;"></i> Matomo Analytics (Self-Hosted & Cloud)
                            </h3>
                            <span style="background: #e0e7ff; color: #3730a3; padding: 2px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">Multi-Tracker Supported</span>
                        </div>
                        <p style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 1.25rem;">
                            Anda dapat mengaktifkan <strong>Matomo Self-Hosted</strong>, <strong>Matomo Cloud</strong>, atau <strong>keduanya sekaligus</strong>. Jika keduanya diisi, sistem secara otomatis menerapkan multi-tracking resmi Matomo tanpa memperlambat website.
                        </p>

                        <!-- Matomo Self-Hosted Box -->
                        <div style="background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem;">
                            <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.75rem; display: flex; align-items: center; gap: 6px;">
                                <i data-feather="server" style="width: 16px; height: 16px; color: #0284c7;"></i> 1. Matomo Self-Hosted (Server Sendiri / VPS)
                            </h4>
                            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem;">
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="matomo_self_hosted_url">URL Server Matomo Self-Hosted</label>
                                    <input type="text" id="matomo_self_hosted_url" name="matomo_self_hosted_url" class="form-control"
                                        value="{{ old('matomo_self_hosted_url', $settings['matomo_self_hosted_url'] ?? '') }}" placeholder="https://matomo.domain-sekolah.sch.id">
                                    <span class="form-text">URL instalasi Matomo di server Anda (bisa tanpa atau dengan slash di akhir).</span>
                                </div>
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="matomo_self_hosted_site_id">Site ID Matomo</label>
                                    <input type="text" id="matomo_self_hosted_site_id" name="matomo_self_hosted_site_id" class="form-control"
                                        value="{{ old('matomo_self_hosted_site_id', $settings['matomo_self_hosted_site_id'] ?? '') }}" placeholder="1">
                                    <span class="form-text">Nomor ID situs (biasanya angka, misal: 1).</span>
                                </div>
                            </div>
                        </div>

                        <!-- Matomo Cloud Box -->
                        <div style="background: var(--bg-body); border: 1px solid var(--border-color); border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem;">
                            <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.75rem; display: flex; align-items: center; gap: 6px;">
                                <i data-feather="cloud" style="width: 16px; height: 16px; color: #8b5cf6;"></i> 2. Matomo Cloud (Akun Resmi Cloud)
                            </h4>
                            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem;">
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="matomo_cloud_url">URL Subdomain Matomo Cloud</label>
                                    <input type="text" id="matomo_cloud_url" name="matomo_cloud_url" class="form-control"
                                        value="{{ old('matomo_cloud_url', $settings['matomo_cloud_url'] ?? '') }}" placeholder="https://namaorganisasi.matomo.cloud">
                                    <span class="form-text">URL instans Cloud Anda (contoh: https://namasekolah.matomo.cloud).</span>
                                </div>
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="matomo_cloud_site_id">Site ID Matomo Cloud</label>
                                    <input type="text" id="matomo_cloud_site_id" name="matomo_cloud_site_id" class="form-control"
                                        value="{{ old('matomo_cloud_site_id', $settings['matomo_cloud_site_id'] ?? '') }}" placeholder="1">
                                    <span class="form-text">Nomor ID situs di Matomo Cloud (misal: 1).</span>
                                </div>
                            </div>
                        </div>

                        <!-- Matomo Reporting API Token (Fase 3) -->
                        <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem;">
                            <h4 style="font-size: 0.95rem; font-weight: 700; color: #166534; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 6px;">
                                <i data-feather="key" style="width: 16px; height: 16px; color: #16a34a;"></i> 3. Matomo Reporting API Token (Untuk Tarik Data ke Dashboard Admin)
                            </h4>
                            <p style="font-size: 0.8rem; color: #15803d; margin-bottom: 1rem;">
                                Opsional: Masukkan <code>token_auth</code> jika Anda ingin sistem Laravel menarik data statistik pengunjung resmi dari server Matomo ke Dashboard Admin CMS.
                            </p>
                            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1rem;">
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="matomo_api_source">Sumber Data API</label>
                                    <select id="matomo_api_source" name="matomo_api_source" class="form-control">
                                        <option value="self_hosted" {{ ($settings['matomo_api_source'] ?? 'self_hosted') === 'self_hosted' ? 'selected' : '' }}>Gunakan Matomo Self-Hosted</option>
                                        <option value="cloud" {{ ($settings['matomo_api_source'] ?? '') === 'cloud' ? 'selected' : '' }}>Gunakan Matomo Cloud</option>
                                    </select>
                                    <span class="form-text">Pilih instans Matomo mana yang akan ditarik datanya ke dashboard admin.</span>
                                </div>
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="matomo_api_token">Matomo Auth Token (token_auth)</label>
                                    <input type="password" id="matomo_api_token" name="matomo_api_token" class="form-control"
                                        value="{{ old('matomo_api_token', $settings['matomo_api_token'] ?? '') }}" placeholder="Contoh: 0123456789abcdef0123456789abcdef">
                                    <span class="form-text">Dapatkan di Matomo: <em>Settings ➔ Personal ➔ Security ➔ Auth Tokens</em>.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Hotstat Analytics (Self-Hosted SaaS Analitik) -->
                        <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <h4 style="font-size: 0.95rem; font-weight: 700; color: #0369a1; margin: 0; display: flex; align-items: center; gap: 6px;">
                                    <i data-feather="bar-chart-2" style="width: 16px; height: 16px; color: #0284c7;"></i> 4. Hotstat Analytics (hotstat.my.id)
                                </h4>
                                <span style="background: #e0f2fe; color: #0369a1; padding: 2px 10px; border-radius: 20px; font-size: 0.72rem; font-weight: 600;">Auto PPDB & Funnel Ready</span>
                            </div>
                            <p style="font-size: 0.8rem; color: #0c4a6e; margin-bottom: 1rem;">
                                Cukup isi URL server Hotstat dan Website API Key. Sistem otomatis melacak pageview, sumber traffic (Search/Ads/Direct/Sosmed), serta konversi PPDB (klik WA, portal SPMB, unduh brosur).
                            </p>
                            <div style="display: grid; grid-template-columns: 1.5fr 1.5fr; gap: 1rem;">
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="hotstat_url">URL Server Hotstat</label>
                                    <input type="text" id="hotstat_url" name="hotstat_url" class="form-control"
                                        value="{{ old('hotstat_url', $settings['hotstat_url'] ?? '') }}" placeholder="https://hotstat.my.id">
                                    <span class="form-text">Domain dashboard/API Hotstat Anda (tanpa slash di akhir).</span>
                                </div>
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" for="hotstat_api_key">Website API Key Hotstat</label>
                                    <input type="text" id="hotstat_api_key" name="hotstat_api_key" class="form-control"
                                        value="{{ old('hotstat_api_key', $settings['hotstat_api_key'] ?? '') }}" placeholder="Contoh: hst_live_xxxxxxxxxxxx">
                                    <span class="form-text">Salin dari menu <em>Websites / Settings</em> di dashboard Hotstat.</span>
                                </div>
                            </div>
                        </div>

                        <!-- UTM Link Generator Helper for PPDB with 1-Click Templates -->
                        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 1.35rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04);"
                            x-data="{
                                baseUrl: '{{ url('/') }}',
                                targetPage: 'home',
                                utmSource: 'instagram',
                                utmMedium: 'bio',
                                utmCampaign: 'ppdb2026',
                                utmContent: 'linkinbio',
                                activePreset: 'ig_bio',
                                copied: false,
                                showQr: false,

                                setTargetPage(type) {
                                    this.targetPage = type;
                                    if (type === 'home') this.baseUrl = '{{ url('/') }}';
                                    else if (type === 'form') this.baseUrl = '{{ url('/form/pendaftaran') }}';
                                    else if (type === 'links') this.baseUrl = '{{ url('/links') }}';
                                    else if (type === 'kontak') this.baseUrl = '{{ url('/kontak') }}';
                                },

                                applyPreset(presetKey, source, medium, defaultContent) {
                                    this.activePreset = presetKey;
                                    this.utmSource = source;
                                    this.utmMedium = medium;
                                    this.utmContent = defaultContent;
                                },

                                setCampaign(name) {
                                    this.utmCampaign = name;
                                },

                                get generatedUrl() {
                                    let url = (this.baseUrl || '').trim();
                                    if (!url) url = '{{ url('/') }}';

                                    const params = new URLSearchParams();
                                    if (this.utmSource) params.append('utm_source', this.utmSource.trim());
                                    if (this.utmMedium) params.append('utm_medium', this.utmMedium.trim());
                                    if (this.utmCampaign) params.append('utm_campaign', this.utmCampaign.trim());
                                    if (this.utmContent) params.append('utm_content', this.utmContent.trim());

                                    const qs = params.toString();
                                    return qs ? (url.includes('?') ? `${url}&${qs}` : `${url}?${qs}`) : url;
                                },

                                get qrCodeUrl() {
                                    return `https://api.qrserver.com/v1/create-qr-code/?size=300x300&margin=10&data=${encodeURIComponent(this.generatedUrl)}`;
                                },

                                copy() {
                                    navigator.clipboard.writeText(this.generatedUrl);
                                    this.copied = true;
                                    setTimeout(() => { this.copied = false; }, 2500);
                                }
                            }">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 8px;">
                                <div>
                                    <h4 style="font-size: 0.95rem; font-weight: 700; color: #1e293b; margin-bottom: 0.25rem; display: flex; align-items: center; gap: 6px;">
                                        <i data-feather="link" style="width: 16px; height: 16px; color: #2563eb;"></i> Generator Link Kampanye & Iklan PPDB (UTM Builder)
                                    </h4>
                                    <p style="font-size: 0.8rem; color: #64748b; margin-bottom: 0;">
                                        Pilih template di bawah untuk membuat tautan promosi otomatis. Sumber calon wali santri akan terlacak rapi di Google Analytics & Matomo.
                                    </p>
                                </div>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <a href="{{ route('admin.analytics.report') }}" class="btn btn-sm" style="background: #ffffff; border: 1px solid #cbd5e1; color: #1e293b; font-size: 0.75rem; padding: 0.3rem 0.65rem; border-radius: 6px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                        <i data-feather="printer" style="width: 12px; height: 12px; color: #2563eb;"></i> Cetak Laporan PPDB
                                    </a>
                                    <span style="background: #e0e7ff; color: #3730a3; font-size: 0.72rem; font-weight: 600; padding: 0.25rem 0.6rem; border-radius: 9999px;">
                                        Preset 1-Klik Siap Pakai
                                    </span>
                                </div>
                            </div>

                            <!-- 1-Click Preset Buttons -->
                            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem; margin-bottom: 1rem;">
                                <div style="font-size: 0.73rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                                    <span>⚡ Template Saluran Promosi (Klik untuk pasang):</span>
                                    <span style="font-size: 0.7rem; color: #94a3b8; font-weight: normal;">Source & Medium otomatis terisi</span>
                                </div>
                                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                    <button type="button" @click="applyPreset('ig_bio', 'instagram', 'bio', 'linkinbio')"
                                        :style="activePreset === 'ig_bio' ? 'background: #2563eb; color: #fff; border-color: #1d4ed8; font-weight: 600;' : 'background: #f8fafc; color: #334155; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 6px; padding: 0.35rem 0.65rem; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.15s ease;">
                                        📱 Bio Instagram
                                    </button>
                                    <button type="button" @click="applyPreset('ig_story', 'instagram', 'story', 'promo_story')"
                                        :style="activePreset === 'ig_story' ? 'background: #2563eb; color: #fff; border-color: #1d4ed8; font-weight: 600;' : 'background: #f8fafc; color: #334155; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 6px; padding: 0.35rem 0.65rem; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.15s ease;">
                                        📸 Story Instagram
                                    </button>
                                    <button type="button" @click="applyPreset('wa_broadcast', 'whatsapp', 'broadcast', 'pesan_wali')"
                                        :style="activePreset === 'wa_broadcast' ? 'background: #16a34a; color: #fff; border-color: #15803d; font-weight: 600;' : 'background: #f8fafc; color: #334155; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 6px; padding: 0.35rem 0.65rem; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.15s ease;">
                                        💬 WhatsApp Broadcast
                                    </button>
                                    <button type="button" @click="applyPreset('meta_ads', 'facebook', 'ads', 'feed_video')"
                                        :style="activePreset === 'meta_ads' ? 'background: #0284c7; color: #fff; border-color: #0369a1; font-weight: 600;' : 'background: #f8fafc; color: #334155; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 6px; padding: 0.35rem 0.65rem; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.15s ease;">
                                        📣 Meta Ads (FB/IG)
                                    </button>
                                    <button type="button" @click="applyPreset('tiktok', 'tiktok', 'bio', 'profil_vt')"
                                        :style="activePreset === 'tiktok' ? 'background: #0f172a; color: #fff; border-color: #020617; font-weight: 600;' : 'background: #f8fafc; color: #334155; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 6px; padding: 0.35rem 0.65rem; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.15s ease;">
                                        🎵 TikTok Bio
                                    </button>
                                    <button type="button" @click="applyPreset('brosur_qr', 'brosur_cetak', 'qrcode', 'banner_gerbang')"
                                        :style="activePreset === 'brosur_qr' ? 'background: #d97706; color: #fff; border-color: #b45309; font-weight: 600;' : 'background: #f8fafc; color: #334155; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 6px; padding: 0.35rem 0.65rem; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.15s ease;">
                                        📄 Brosur & Spanduk (QR)
                                    </button>
                                    <button type="button" @click="applyPreset('edufair', 'edufair', 'booth_qr', 'stand_mall')"
                                        :style="activePreset === 'edufair' ? 'background: #7c3aed; color: #fff; border-color: #6d28d9; font-weight: 600;' : 'background: #f8fafc; color: #334155; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 6px; padding: 0.35rem 0.65rem; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.15s ease;">
                                        🏫 Pameran / Edufair
                                    </button>
                                    <button type="button" @click="applyPreset('alumni', 'alumni', 'referral', 'wali_santri')"
                                        :style="activePreset === 'alumni' ? 'background: #059669; color: #fff; border-color: #047857; font-weight: 600;' : 'background: #f8fafc; color: #334155; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 6px; padding: 0.35rem 0.65rem; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.15s ease;">
                                        🤝 Rekomendasi Alumni/Wali
                                    </button>
                                </div>
                            </div>

                            <!-- Target Page Selection Chips -->
                            <div style="margin-bottom: 0.85rem;">
                                <div style="font-size: 0.75rem; font-weight: 600; color: #475569; margin-bottom: 0.35rem;">
                                    🎯 Pilih Halaman Tujuan (Landing Page):
                                </div>
                                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                    <button type="button" @click="setTargetPage('home')"
                                        :style="targetPage === 'home' ? 'background: #e0f2fe; color: #0369a1; border-color: #38bdf8; font-weight: 600;' : 'background: #ffffff; color: #475569; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 4px; padding: 0.25rem 0.55rem; font-size: 0.75rem; cursor: pointer;">
                                        🏠 Beranda Utama
                                    </button>
                                    <button type="button" @click="setTargetPage('form')"
                                        :style="targetPage === 'form' ? 'background: #e0f2fe; color: #0369a1; border-color: #38bdf8; font-weight: 600;' : 'background: #ffffff; color: #475569; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 4px; padding: 0.25rem 0.55rem; font-size: 0.75rem; cursor: pointer;">
                                        📝 Formulir Pendaftaran (SPMB)
                                    </button>
                                    <button type="button" @click="setTargetPage('links')"
                                        :style="targetPage === 'links' ? 'background: #e0f2fe; color: #0369a1; border-color: #38bdf8; font-weight: 600;' : 'background: #ffffff; color: #475569; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 4px; padding: 0.25rem 0.55rem; font-size: 0.75rem; cursor: pointer;">
                                        🔗 Biolink Sekolah (/links)
                                    </button>
                                    <button type="button" @click="setTargetPage('kontak')"
                                        :style="targetPage === 'kontak' ? 'background: #e0f2fe; color: #0369a1; border-color: #38bdf8; font-weight: 600;' : 'background: #ffffff; color: #475569; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 4px; padding: 0.25rem 0.55rem; font-size: 0.75rem; cursor: pointer;">
                                        📞 Kontak WhatsApp (/kontak)
                                    </button>
                                    <button type="button" @click="targetPage = 'custom'"
                                        :style="targetPage === 'custom' ? 'background: #e0f2fe; color: #0369a1; border-color: #38bdf8; font-weight: 600;' : 'background: #ffffff; color: #475569; border-color: #cbd5e1;'"
                                        style="border: 1px solid; border-radius: 4px; padding: 0.25rem 0.55rem; font-size: 0.75rem; cursor: pointer;">
                                        ✏️ Artikel / URL Kustom
                                    </button>
                                </div>
                            </div>

                            <!-- Parameter Grid -->
                            <div style="display: grid; grid-template-columns: 2fr 1.2fr 1fr 1.2fr 1fr; gap: 0.75rem; margin-bottom: 0.85rem;">
                                <div>
                                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 3px;">URL Target</label>
                                    <input type="text" x-model="baseUrl" class="form-control" style="font-size: 0.8rem; height: 36px;" placeholder="https://...">
                                </div>
                                <div>
                                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 3px;">Source (Asal)</label>
                                    <input type="text" x-model="utmSource" class="form-control" style="font-size: 0.8rem; height: 36px;" placeholder="instagram / whatsapp">
                                </div>
                                <div>
                                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 3px;">Medium (Media)</label>
                                    <input type="text" x-model="utmMedium" class="form-control" style="font-size: 0.8rem; height: 36px;" placeholder="bio / broadcast">
                                </div>
                                <div>
                                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 3px;">
                                        Campaign (Nama)
                                    </label>
                                    <input type="text" x-model="utmCampaign" class="form-control" style="font-size: 0.8rem; height: 36px;" placeholder="ppdb2026">
                                </div>
                                <div>
                                    <label class="form-label" style="font-size: 0.75rem; margin-bottom: 3px;">Content (Variasi)</label>
                                    <input type="text" x-model="utmContent" class="form-control" style="font-size: 0.8rem; height: 36px;" placeholder="linkinbio / flyer">
                                </div>
                            </div>

                            <!-- Quick Campaign Periods -->
                            <div style="display: flex; gap: 6px; align-items: center; margin-bottom: 1rem; flex-wrap: wrap;">
                                <span style="font-size: 0.72rem; color: #64748b; font-weight: 600;">🏷️ Pilih Cepat Gelombang:</span>
                                <button type="button" @click="setCampaign('ppdb2026_gel1')" style="background: none; border: none; font-size: 0.72rem; color: #2563eb; cursor: pointer; text-decoration: underline; padding: 0;">Gelombang 1</button>
                                <span style="color: #cbd5e1; font-size: 0.72rem;">•</span>
                                <button type="button" @click="setCampaign('ppdb2026_gel2')" style="background: none; border: none; font-size: 0.72rem; color: #2563eb; cursor: pointer; text-decoration: underline; padding: 0;">Gelombang 2</button>
                                <span style="color: #cbd5e1; font-size: 0.72rem;">•</span>
                                <button type="button" @click="setCampaign('ppdb2026_earlybird')" style="background: none; border: none; font-size: 0.72rem; color: #2563eb; cursor: pointer; text-decoration: underline; padding: 0;">Early Bird</button>
                                <span style="color: #cbd5e1; font-size: 0.72rem;">•</span>
                                <button type="button" @click="setCampaign('openhouse2026')" style="background: none; border: none; font-size: 0.72rem; color: #2563eb; cursor: pointer; text-decoration: underline; padding: 0;">Open House</button>
                            </div>

                            <!-- Generated URL & Actions -->
                            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.5rem; display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                <input type="text" :value="generatedUrl" readonly class="form-control"
                                    style="flex: 1; min-width: 250px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.8rem; background: #f8fafc; border: 1px solid #e2e8f0; height: 38px; color: #0f172a;">

                                <button type="button" @click="copy()" class="btn btn-primary"
                                    style="white-space: nowrap; font-size: 0.82rem; height: 38px; padding: 0 1rem; display: inline-flex; align-items: center; gap: 6px; font-weight: 600;">
                                    <span x-show="!copied" style="display: inline-flex; align-items: center; gap: 4px;">
                                        <i data-feather="copy" style="width: 14px; height: 14px;"></i> Salin Link
                                    </span>
                                    <span x-show="copied" style="display: inline-flex; align-items: center; gap: 4px; color: #bbf7d0;">
                                        <i data-feather="check" style="width: 14px; height: 14px;"></i> Tersalin!
                                    </span>
                                </button>

                                <a :href="generatedUrl" target="_blank" rel="noopener noreferrer" class="btn btn-outline"
                                    style="white-space: nowrap; font-size: 0.82rem; height: 38px; padding: 0 0.85rem; display: inline-flex; align-items: center; gap: 5px; border: 1px solid #cbd5e1; color: #334155; text-decoration: none; border-radius: 6px;">
                                    <i data-feather="external-link" style="width: 13px; height: 13px;"></i> Uji Buka
                                </a>

                                <button type="button" @click="showQr = !showQr" class="btn"
                                    :style="showQr ? 'background: #0f172a; color: #fff;' : 'background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;'"
                                    style="white-space: nowrap; font-size: 0.82rem; height: 38px; padding: 0 0.85rem; display: inline-flex; align-items: center; gap: 5px; border-radius: 6px; cursor: pointer;">
                                    <i data-feather="grid" style="width: 14px; height: 14px;"></i>
                                    <span x-text="showQr ? 'Tutup QR' : 'Lihat QR Code'"></span>
                                </button>
                            </div>

                            <!-- QR Code Preview Box -->
                            <div x-show="showQr" x-cloak style="margin-top: 1rem; padding: 1rem; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap;">
                                <div style="background: #ffffff; padding: 6px; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                                    <img :src="qrCodeUrl" alt="QR Code Kampanye PPDB" style="width: 130px; height: 130px; display: block;">
                                </div>
                                <div style="flex: 1; min-width: 220px;">
                                    <h5 style="font-size: 0.88rem; font-weight: 700; color: #1e293b; margin-bottom: 0.25rem;">
                                        QR Code Kampanye Siap Cetak
                                    </h5>
                                    <p style="font-size: 0.78rem; color: #64748b; margin-bottom: 0.75rem; line-height: 1.4;">
                                        QR Code ini mengarah langsung ke link kampanye di atas. Sangat cocok ditempel pada desain Canva/Photoshop brosur PPDB, spanduk jalan, x-banner, atau stand pameran.
                                    </p>
                                    <div style="display: flex; gap: 8px;">
                                        <a :href="qrCodeUrl" download="qrcode-ppdb.png" target="_blank" class="btn btn-sm btn-primary"
                                            style="font-size: 0.78rem; padding: 0.4rem 0.8rem; display: inline-flex; align-items: center; gap: 5px; text-decoration: none;">
                                            <i data-feather="download" style="width: 13px; height: 13px;"></i> Unduh Gambar QR
                                        </a>
                                        <button type="button" @click="window.open(qrCodeUrl, '_blank')" class="btn btn-sm btn-outline"
                                            style="font-size: 0.78rem; padding: 0.4rem 0.8rem; border: 1px solid #cbd5e1; color: #334155;">
                                            Buka Resolusi Penuh
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Matomo Privacy Setting -->
                        <div class="toggle-wrap">
                            <div>
                                <span class="toggle-label">Mode Tanpa Cookie / Cookieless Tracking (GDPR / Privasi)</span>
                                <span class="toggle-desc">Mengaktifkan <code>_paq.push(['disableCookies']);</code> sehingga website tidak menanam cookie analitik di browser dan tidak memerlukan pop-up persetujuan cookie.</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="matomo_disable_cookies" value="1" {{ ($settings['matomo_disable_cookies'] ?? '0') == '1' ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>

                    <!-- NEW: TRACKING PIXELS & ADS -->
                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            <i data-feather="target" style="width: 18px; height: 18px; margin-right: 6px; vertical-align: middle;"></i> Tracking Pixels & Ads (Periklanan)
                        </h3>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="form-group">
                                <label class="form-label" for="seo_meta_pixel_id">Meta Pixel ID (Facebook/Instagram)</label>
                                <input type="text" id="seo_meta_pixel_id" name="seo_meta_pixel_id" class="form-control"
                                    value="{{ old('seo_meta_pixel_id', $settings['seo_meta_pixel_id'] ?? '') }}" placeholder="Contoh: 123456789012345">
                                <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Untuk retargeting & konversi Meta Ads.</small>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="seo_tiktok_pixel_id">TikTok Pixel ID</label>
                                <input type="text" id="seo_tiktok_pixel_id" name="seo_tiktok_pixel_id" class="form-control"
                                    value="{{ old('seo_tiktok_pixel_id', $settings['seo_tiktok_pixel_id'] ?? '') }}" placeholder="Contoh: CXXXXXXXXX">
                                <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Untuk tracking kampanye TikTok Ads.</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="seo_google_ads_id">Google Ads Conversion ID</label>
                                <input type="text" id="seo_google_ads_id" name="seo_google_ads_id" class="form-control"
                                    value="{{ old('seo_google_ads_id', $settings['seo_google_ads_id'] ?? '') }}" placeholder="Contoh: AW-123456789">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="seo_gtm_id">Google Tag Manager ID (GTM)</label>
                                <input type="text" id="seo_gtm_id" name="seo_gtm_id" class="form-control"
                                    value="{{ old('seo_gtm_id', $settings['seo_gtm_id'] ?? '') }}" placeholder="Contoh: GTM-XXXXXXX">
                                <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Opsional. Gunakan jika Anda mengelola tag melalui GTM.</small>
                            </div>
                        </div>
                    </div>

                    <!-- NEW: CUSTOM SCRIPTS -->
                    <div class="setting-section">
                        <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem; color: var(--primary-color);">
                            <i data-feather="code" style="width: 18px; height: 18px; margin-right: 6px; vertical-align: middle;"></i> Custom Scripts (Advanced)
                        </h3>

                        <div class="form-group">
                            <label class="form-label" for="seo_custom_head_scripts">Header Scripts (Sebelum &lt;/head&gt;)</label>
                            <textarea id="seo_custom_head_scripts" name="seo_custom_head_scripts" class="form-control" rows="4" style="font-family: monospace; font-size: 0.85rem;" placeholder="<!-- Paste custom head script here -->">{{ old('seo_custom_head_scripts', $settings['seo_custom_head_scripts'] ?? '') }}</textarea>
                            <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Kode akan dirender di semua halaman. Cocok untuk custom tracking script, site verification, dll.</small>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="seo_custom_footer_scripts">Footer Scripts (Sebelum &lt;/body&gt;)</label>
                            <textarea id="seo_custom_footer_scripts" name="seo_custom_footer_scripts" class="form-control" rows="4" style="font-family: monospace; font-size: 0.85rem;" placeholder="<!-- Paste custom footer script here -->">{{ old('seo_custom_footer_scripts', $settings['seo_custom_footer_scripts'] ?? '') }}</textarea>
                            <small style="color: var(--text-secondary); display: block; margin-top: 4px;">Cocok untuk noscript tag fallback atau script live chat eksternal.</small>
                        </div>
                </div>

                <div style="margin-top: 2rem; padding: 1.25rem; border-top: 1px solid var(--border-color); position: sticky; bottom: 0; background: var(--bg-body, #ffffff); border-radius: 0 0 12px 12px; z-index: 50; display: flex; justify-content: flex-end; box-shadow: 0 -10px 30px rgba(0,0,0,0.03);">
                    <button type="submit" class="btn btn-primary" style="padding: 0.85rem 2rem; font-size: 1rem; font-weight: 600; border-radius: 8px; box-shadow: 0 4px 14px rgba(79, 70, 229, 0.25); display: flex; align-items: center; gap: 8px;">
                        <i data-feather="save"></i> Simpan Semua Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Alpine.js component for dynamic lists
        document.addEventListener('alpine:init', () => {
            Alpine.data('dynamicList', (initialData) => ({
                items: Array.isArray(initialData) && initialData.length > 0 ? initialData : [{}],
                addItem(template) {
                    this.items.push(Object.assign({}, template));
                    this.$nextTick(() => {
                        if (window.feather) feather.replace();
                    });
                },
                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    } else {
                        alert('Minimal harus ada 1 baris data.');
                    }
                }
            }))
        });
    </script>
@endsection
