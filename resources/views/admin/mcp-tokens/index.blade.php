@extends('admin.layouts.app')

@section('title', 'Manajemen Token MCP AI (Superadmin)')

@section('content')
<div class="page-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
        <h1 style="margin: 0; font-size: 1.5rem; font-weight: 700;">Manajemen Token MCP AI</h1>
        <p style="margin: 0.25rem 0 0; color: #64748b; font-size: 0.9rem;">
            Kelola akses AI (Claude, ChatGPT, Gemini, Grok Bot) ke endpoint <code>{{ url('/mcp') }}</code> berdasarkan user &amp; hak akses.
        </p>
    </div>
</div>

@if(isset($tableReady) && !$tableReady)
    <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.9rem 1rem; border-radius: 8px; margin-bottom: 1.25rem;">
        Tabel <code>mcp_tokens</code> belum ada di database server ini. Silakan jalankan <code>php artisan migrate --force</code> atau buka <code>/dev/sync</code> terlebih dahulu.
    </div>
@endif

@if(session('success'))
    <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.875rem 1rem; border-radius: 8px; margin-bottom: 1.25rem;">
        {{ session('success') }}
    </div>
@endif

@if(session('new_mcp_token'))
    <div style="background: #eff6ff; border: 2px solid #3b82f6; color: #1e3a8a; padding: 1rem 1.25rem; border-radius: 10px; margin-bottom: 1.5rem;">
        <div style="font-weight: 700; margin-bottom: 0.4rem;">
            Token Baru untuk "{{ session('new_mcp_token_name') }}" (Salin Sekarang):
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
            <code id="new-mcp-token-value" style="background: #fff; border: 1px solid #bfdbfe; padding: 0.5rem 0.75rem; border-radius: 6px; font-size: 0.95rem; word-break: break-all;">{{ session('new_mcp_token') }}</code>
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('new-mcp-token-value').innerText)" class="btn btn-primary" style="padding: 0.45rem 0.9rem;">
                Salin Token
            </button>
        </div>
    </div>
@endif

<div style="display: grid; grid-template-columns: minmax(300px, 380px) 1fr; gap: 1.5rem; align-items: start;">
    {{-- Create Token Form --}}
    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem;">
        <h2 style="margin: 0 0 1rem; font-size: 1.1rem; font-weight: 700;">Buat Token Baru</h2>

        <form method="POST" action="{{ route('admin.mcp-tokens.store') }}">
            @csrf

            <div style="margin-bottom: 0.9rem;">
                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem;">Nama / Label Klien AI</label>
                <input type="text" name="name" required placeholder="contoh: Claude Humas / Grok Bot CS"
                       style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <div style="margin-bottom: 0.9rem;">
                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem;">Ikat ke Akun User (Opsional)</label>
                <select name="user_id" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
                    <option value="">— Tanpa User (Bot Publik / Custom Scope) —</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>
                    @endforeach
                </select>
                <small style="color: #64748b; display: block; margin-top: 0.25rem;">
                    Jika scope dikosongkan, hak akses mengikuti role user tersebut.
                </small>
            </div>

            <div style="margin-bottom: 0.9rem;">
                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.35rem;">Override Scopes (Opsional)</label>
                <div style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.85rem;">
                    <label style="display: flex; align-items: center; gap: 6px;">
                        <input type="checkbox" name="scopes[]" value="public_read"> <code>public_read</code> (baca artikel tayang &amp; kategori)
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px;">
                        <input type="checkbox" name="scopes[]" value="articles_write"> <code>articles_write</code> (buat &amp; edit draft artikel)
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px;">
                        <input type="checkbox" name="scopes[]" value="analytics_read"> <code>analytics_read</code> (PPDB, Meta Ads, Google Ads, ROI)
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px;">
                        <input type="checkbox" name="scopes[]" value="*"> <code>*</code> (akses penuh semua tools)
                    </label>
                </div>
            </div>

            <div style="margin-bottom: 1.1rem;">
                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem;">Masa Berlaku (Hari, Opsional)</label>
                <input type="number" name="days" min="1" max="3650" placeholder="Kosongkan = tidak kadaluarsa"
                       style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px;">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.65rem; font-weight: 700;">
                Generate Token MCP
            </button>
        </form>
    </div>

    {{-- Tokens Table --}}
    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.25rem; overflow-x: auto;">
        <h2 style="margin: 0 0 1rem; font-size: 1.1rem; font-weight: 700;">Daftar Token Aktif &amp; Riwayat</h2>

        @if($tokens->isEmpty())
            <p style="margin: 0; color: #64748b; font-size: 0.9rem;">Belum ada token MCP di database.</p>
        @else
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                <thead>
                    <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; color: #475569;">
                        <th style="padding: 0.6rem 0.5rem;">Label</th>
                        <th style="padding: 0.6rem 0.5rem;">User / Role</th>
                        <th style="padding: 0.6rem 0.5rem;">Scopes</th>
                        <th style="padding: 0.6rem 0.5rem;">Terakhir Dipakai</th>
                        <th style="padding: 0.6rem 0.5rem;">Status</th>
                        <th style="padding: 0.6rem 0.5rem; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tokens as $tok)
                        @php
                            $isRevoked = $tok->revoked_at !== null;
                            $isExpired = $tok->expires_at !== null && $tok->expires_at->isPast();
                        @endphp
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.6rem 0.5rem; font-weight: 600;">{{ $tok->name }}</td>
                            <td style="padding: 0.6rem 0.5rem;">
                                @if($tok->user)
                                    {{ $tok->user->name }} <span style="color: #64748b;">({{ $tok->user->role }})</span>
                                @else
                                    <span style="color: #64748b;">Bot / Service</span>
                                @endif
                            </td>
                            <td style="padding: 0.6rem 0.5rem;">
                                @foreach($tok->effectiveScopes() as $sc)
                                    <code style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 0.78rem;">{{ $sc }}</code>
                                @endforeach
                            </td>
                            <td style="padding: 0.6rem 0.5rem; color: #64748b;">
                                {{ $tok->last_used_at ? $tok->last_used_at->diffForHumans() : 'Belum pernah' }}
                            </td>
                            <td style="padding: 0.6rem 0.5rem;">
                                @if($isRevoked)
                                    <span style="color: #dc2626; font-weight: 700;">Dicabut</span>
                                @elseif($isExpired)
                                    <span style="color: #d97706; font-weight: 700;">Kadaluarsa</span>
                                @else
                                    <span style="color: #059669; font-weight: 700;">Aktif</span>
                                @endif
                            </td>
                            <td style="padding: 0.6rem 0.5rem; text-align: right; white-space: nowrap;">
                                @if(!$isRevoked)
                                    <form method="POST" action="{{ route('admin.mcp-tokens.revoke', $tok) }}" style="display: inline;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" style="background: #fef3c7; border: 1px solid #fcd34d; color: #92400e; padding: 3px 8px; border-radius: 5px; cursor: pointer; font-size: 0.78rem; font-weight: 600;">
                                            Revoke
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.mcp-tokens.destroy', $tok) }}" style="display: inline;" onsubmit="return confirm('Hapus token ini permanen?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="background: #fee2e2; border: 1px solid #fecaca; color: #991b1b; padding: 3px 8px; border-radius: 5px; cursor: pointer; font-size: 0.78rem; font-weight: 600;">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
