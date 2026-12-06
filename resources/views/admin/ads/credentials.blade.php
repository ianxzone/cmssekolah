@extends('admin.layouts.app')

@section('title', 'Setup Kredensial Iklan (Superadmin)')

@section('content')
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
        <h1 style="margin: 0; font-size: 1.5rem; font-weight: 700;">Setup Kredensial API Periklanan</h1>
        <p style="margin: 0.25rem 0 0; color: #64748b; font-size: 0.9rem;">
            Khusus <strong>Superadmin</strong>. Token rahasia disembunyikan setelah disimpan dan tidak ditampilkan kembali ke browser.
        </p>
    </div>
    <a href="{{ route('admin.ads.performance') }}" class="btn btn-secondary" style="text-decoration: none;">
        &larr; Kembali ke Performa Iklan
    </a>
</div>

@if(session('success'))
    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.875rem 1rem; border-radius: 8px; margin-bottom: 1.25rem;">
        {{ session('success') }}
    </div>
@endif

<form method="POST" action="{{ route('admin.ads.credentials.update') }}">
    @csrf

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem;">
        {{-- Meta Ads Card --}}
        <div class="card" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.5rem;">
            <h2 style="margin: 0 0 0.25rem; font-size: 1.125rem; font-weight: 700;">Meta Marketing API (FB & IG Ads)</h2>
            <p style="margin: 0 0 1.25rem; color: #64748b; font-size: 0.85rem;">
                Gunakan System User Access Token dari Meta Business Manager dengan izin <code>ads_read</code>.
            </p>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">Meta Ad Account ID</label>
                <input type="text" name="meta_ads_account_id" value="{{ old('meta_ads_account_id', $plain['meta_ads_account_id']) }}"
                       placeholder="contoh: act_1234567890 atau 1234567890"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">
                    Meta Access Token
                    @if($secretSet['meta_ads_access_token'])
                        <span style="color: #059669; font-weight: 600; font-size: 0.78rem;">(Tersimpan)</span>
                    @endif
                </label>
                <input type="password" name="meta_ads_access_token" autocomplete="new-password"
                       placeholder="{{ $secretSet['meta_ads_access_token'] ? '•••••••• (kosongkan jika tidak ingin mengubah)' : 'Masukkan System User Access Token' }}"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
                @if($secretSet['meta_ads_access_token'])
                    <label style="display: inline-flex; align-items: center; gap: 6px; margin-top: 0.4rem; font-size: 0.8rem; color: #dc2626;">
                        <input type="checkbox" name="clear_meta_ads_access_token" value="1"> Hapus token tersimpan
                    </label>
                @endif
            </div>
        </div>

        {{-- Google Ads Card --}}
        <div class="card" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.5rem;">
            <h2 style="margin: 0 0 0.25rem; font-size: 1.125rem; font-weight: 700;">Google Ads API</h2>
            <p style="margin: 0 0 1.25rem; color: #64748b; font-size: 0.85rem;">
                Diperlukan untuk menarik data biaya, klik, dan konversi kampanye Search/YouTube/Display.
            </p>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">Customer ID (tanpa atau dengan strip)</label>
                <input type="text" name="google_ads_customer_id" value="{{ old('google_ads_customer_id', $plain['google_ads_customer_id']) }}"
                       placeholder="contoh: 123-456-7890"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">Login Customer ID / MCC (opsional)</label>
                <input type="text" name="google_ads_login_customer_id" value="{{ old('google_ads_login_customer_id', $plain['google_ads_login_customer_id']) }}"
                       placeholder="Isi jika akun di bawah MCC"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">OAuth Client ID</label>
                <input type="text" name="google_ads_client_id" value="{{ old('google_ads_client_id', $plain['google_ads_client_id']) }}"
                       placeholder="xxxxx.apps.googleusercontent.com"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">
                    Developer Token
                    @if($secretSet['google_ads_developer_token'])
                        <span style="color: #059669; font-weight: 600; font-size: 0.78rem;">(Tersimpan)</span>
                    @endif
                </label>
                <input type="password" name="google_ads_developer_token" autocomplete="new-password"
                       placeholder="{{ $secretSet['google_ads_developer_token'] ? '•••••••• (kosongkan jika tidak diubah)' : 'Masukkan Developer Token' }}"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">
                    OAuth Client Secret
                    @if($secretSet['google_ads_client_secret'])
                        <span style="color: #059669; font-weight: 600; font-size: 0.78rem;">(Tersimpan)</span>
                    @endif
                </label>
                <input type="password" name="google_ads_client_secret" autocomplete="new-password"
                       placeholder="{{ $secretSet['google_ads_client_secret'] ? '•••••••• (kosongkan jika tidak diubah)' : 'Masukkan OAuth Client Secret' }}"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <div style="margin-bottom: 0.5rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">
                    OAuth Refresh Token
                    @if($secretSet['google_ads_refresh_token'])
                        <span style="color: #059669; font-weight: 600; font-size: 0.78rem;">(Tersimpan)</span>
                    @endif
                </label>
                <input type="password" name="google_ads_refresh_token" autocomplete="new-password"
                       placeholder="{{ $secretSet['google_ads_refresh_token'] ? '•••••••• (kosongkan jika tidak diubah)' : 'Masukkan OAuth Refresh Token' }}"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>
        </div>

        {{-- Telegram Lead Notification Card --}}
        <div class="card" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.5rem;">
            <h2 style="margin: 0 0 0.25rem; font-size: 1.125rem; font-weight: 700;">Notifikasi Telegram (Lead PPDB)</h2>
            <p style="margin: 0 0 1.25rem; color: #64748b; font-size: 0.85rem;">
                Kirim pesan otomatis ke grup panitia saat Grok/WA Bot mencatat prospek baru ke Buku Tamu.
            </p>

            <div style="margin-bottom: 1rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">Telegram Chat / Group ID</label>
                <input type="text" name="telegram_chat_id" value="{{ old('telegram_chat_id', $plain['telegram_chat_id']) }}"
                       placeholder="contoh: -1001234567890"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <div style="margin-bottom: 0.5rem;">
                <label style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem;">
                    Telegram Bot Token
                    @if($secretSet['telegram_bot_token'])
                        <span style="color: #059669; font-weight: 600; font-size: 0.78rem;">(Tersimpan)</span>
                    @endif
                </label>
                <input type="password" name="telegram_bot_token" autocomplete="new-password"
                       placeholder="{{ $secretSet['telegram_bot_token'] ? '•••••••• (kosongkan jika tidak diubah)' : 'Masukkan Bot Token dari @BotFather' }}"
                       style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>
        </div>
    </div>

    <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end;">
        <button type="submit" class="btn btn-primary" style="padding: 0.7rem 1.5rem; font-weight: 700;">
            Simpan Kredensial Iklan
        </button>
    </div>
</form>
@endsection
