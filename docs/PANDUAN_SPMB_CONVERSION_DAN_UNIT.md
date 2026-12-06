# Panduan Internal: Halaman Unit SPMB, Pelacakan Konversi & Keamanan MCP

Dokumen ini menjadi panduan internal untuk mengelola halaman unit SPMB 2027/2028, pelacakan iklan Google Ads, pengalihan `/smart`, Buku Tamu, dan akses MCP.

---

## 1. Alur Pengunjung & Iklan SPMB 2027/2028

```text
Iklan (Google Ads / Meta Ads / IG / WA)
   └─▶ Halaman Unit (/sdit, /smpit, /smait, /tkit, /daycare)
          ├── 1. Daftar di SMART (Konversi Utama) ──▶ /smart?utm_... ──▶ smart.alirsyad.sch.id/pendaftaran
          ├── 2. Tanya via WhatsApp (Konversi Pendukung)
          └── 3. Isi Buku Tamu (/buku-tamu?unit=...) ──▶ Modal Terima Kasih + Tombol WA (Konversi Pendukung)
```

* **Cookie UTM & `gclid`:** Saat pengunjung pertama kali masuk membawa `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `utm_term`, `utm_id`, atau `gclid`, parameter tersebut otomatis disimpan di cookie `alirsyad_utm` selama 30 hari (`resources/views/partials/analytics.blade.php`).
* **Pengalihan `/smart`:** Middleware `CheckRedirects` dan route fallback `/smart` otomatis meneruskan query string maupun isi cookie `alirsyad_utm` ke `https://smart.alirsyad.sch.id/pendaftaran`.

---

## 2. Cara Mengedit Isi Halaman Unit (Biaya, Jadwal, Keunggulan, FAQ)

Data awal halaman unit berasal dari `config/units.php`, tetapi **dapat diubah kapan saja tanpa edit kode**:

1. Login ke dashboard admin CMS.
2. Buka menu **`/admin/unit-pages`**.
3. Pilih tab unit yang ingin diubah: **TKIT**, **SDIT**, **SMPIT**, **SMAIT**, atau **Daycare**.
4. Sesuaikan data berikut:
   * **Nama Unit, Badge, Tagline, Ringkasan**
   * **Nomor WhatsApp Unit**, **Pesan Otomatis WA**, dan **URL SMART**
   * **SEO Title & Meta Description**
   * **Catatan Biaya 2027/2028**
   * **Data JSON Terstruktur:** Fakta Singkat, Keunggulan, Jadwal Gelombang, Rincian Biaya, dan FAQ.
5. Klik **Simpan Perubahan** — perubahan langsung tampil di `/tkit`, `/sdit`, `/smpit`, `/smait`, atau `/daycare`.

---

## 3. Pengaturan Tag & Label Konversi Google Ads (`AW-17701969562`)

File `resources/views/partials/analytics.blade.php` sudah mengaktifkan tag `AW-17701969562` secara default.
Setelah tim Google Ads memberikan **3 label konversi**, simpan di tabel `settings` (atau lewat Pengaturan SEO CMS / database):

| Setting Key | Event Pemicu | Keterangan |
| --- | --- | --- |
| `seo_google_ads_id` | Global `gtag('config', ...)` | Default: `AW-17701969562` |
| `seo_google_ads_label_smart` | `click_spmb_portal` | Konversi utama (Klik ke SMART) |
| `seo_google_ads_label_wa` | `click_wa_ppdb` | Konversi pendukung (Klik WhatsApp SPMB) |
| `seo_google_ads_label_guestbook` | `guestbook_submitted` | Konversi pendukung (Buku Tamu terkirim) |

---

## 4. Buku Tamu (`/buku-tamu`)

* Validasi nomor HP/WhatsApp menerima format Indonesia (`08...` atau `+628...`).
* Mendukung parameter `?unit=SDIT` (atau `SMPIT`, `SMAIT`, `TKIT`, `Daycare`) agar kategori otomatis mengarah ke *Calon Wali Murid (SPMB)* dan unit tujuan langsung terpilih.
* Setelah berhasil disimpan, modal sukses langsung menampilkan tombol **Hubungi WhatsApp** dan memicu event konversi `guestbook_submitted`.

---

## 5. Daftar Periksa Keamanan Server & MCP

1. **Document Root Server (Prioritas Tinggi):**
   * Pastikan web server (Apache `DocumentRoot` / Nginx `root`) mengarah ke folder **`/public`**, bukan folder root Laravel, agar `composer.json`, `composer.lock`, `artisan`, dan `.env` tidak bisa diakses publik.
2. **Token MCP:**
   * Token disimpan sebagai hash `sha256` di tabel `mcp_tokens` dengan masa berlaku (`expires_at`) dan fitur pencabutan (`/admin/mcp-tokens`).
   * Untuk auditor/reviewer eksternal, berikan token baru dengan scope terbatas **`['public_read']`** (read-only) — jangan berikan token superadmin (`*`) atau `MCP_API_TOKEN` dari `.env`.
   * Segera **revoke** token lama jika pernah dikirim lewat chat.
   * Endpoint `/mcp` sudah dibatasi rate limit `60/menit`, mencatat log pemanggilan tool di `audit_logs`, dan menolak non-HTTPS pada environment `production`.
