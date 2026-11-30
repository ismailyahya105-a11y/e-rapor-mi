# Project Handoff — RAPORTKU (Sistem E-Rapor Madrasah Ibtidaiyah)

Dokumen ini disusun sebagai panduan serah terima resmi (*Handoff Guide*) bagi pengembang, pengelola sistem madrasah, atau agen AI yang akan melanjutkan pemeliharaan dan pengembangan sistem RAPORTKU.

---

## 1. Prasyarat Sistem & Lingkungan

- **Sistem Operasi**: Windows, macOS, atau Linux
- **PHP**: Versi 8.4+ (dengan ekstensi `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `curl`)
- **Composer**: Versi 2.x+
- **Node.js & NPM**: Node.js 20.x+ & NPM 10.x+
- **Database**: SQLite 3.x+ (bawaan PHP)
- **Local Server**: Disarankan menggunakan [Laravel Herd](https://herd.laravel.com/) untuk Windows/macOS.

---

## 2. Panduan Instalasi Cepat (Quick Start)

Ikuti langkah-langkah berikut untuk menjalankan proyek dari awal di lingkungan lokal:

```bash
# 1. Masuk ke direktori proyek
cd e-rapor-mi

# 2. Pasang dependensi PHP (Composer)
composer install

# 3. Pasang dependensi JavaScript & CSS (NPM)
npm install

# 4. Salin file konfigurasi environment
cp .env.example .env

# 5. Buat kunci aplikasi (Application Key)
php artisan key:generate

# 6. Jalankan migrasi basis data dan seeding data awal madrasah
php artisan migrate --seed

# 7. Kompilasi aset frontend (Tailwind CSS v4 & Vite)
npm run build
```

---

## 3. Menjalankan Aplikasi di Lingkungan Lokal

### Opsi A: Menggunakan Laravel Herd (Rekomendasi)
Jika menggunakan Laravel Herd, aplikasi secara otomatis dapat diakses langsung pada peramban web di:
👉 `http://e-rapor-mi.test`

### Opsi B: Menggunakan Artisan Serve Manual
Jika tidak menggunakan Herd, jalankan server PHP dan Vite secara terpisah:
```bash
# Terminal 1: Jalankan server backend Laravel
php artisan serve

# Terminal 2: Jalankan asset watcher (Vite)
npm run dev
```
Aplikasi akan tersedia di: `http://127.0.0.1:8000`

---

## 4. Konfigurasi Fitur Asisten AI (Opsional)

Jika ingin mengaktifkan fitur tanya-jawab Asisten AI di portal wali murid (`/wali/chatbot`), sesuaikan variabel berikut di file `.env`:

```env
AI_CHAT_ENABLED=true
AI_PROVIDER=openai
AI_API_KEY=sk-proj-isi-api-key-openai-anda-disini
AI_MODEL=gpt-4o-mini
AI_TEMPERATURE=0.2
AI_MAX_TOKENS=1200
AI_TIMEOUT=30
AI_RATE_LIMIT_PER_MINUTE=10
```

*Catatan: Jika `AI_CHAT_ENABLED=false`, antarmuka chatbot akan menampilkan pemberitahuan ramah bahwa asisten AI sedang dalam pemeliharaan berkala.*

---

## 5. Prosedur Pengujian & Kualitas Kode

Sebelum merilis atau melakukan *merge* kode baru, jalankan protokol verifikasi berikut:

```bash
# 1. Jalankan seluruh unit & feature test suite (Pest)
php vendor/bin/pest

# 2. Periksa dan rapikan format kode (Laravel Pint)
php vendor/bin/pint --format agent

# 3. Validasi kompilasi aset frontend tanpa peringatan
npm run build
```

---

## 6. Arsitektur File Inti Proyek

- `app/Models/` — Model Eloquent master data, penilaian akademik, nonakademik, dan relasi perwalian.
- `app/Http/Controllers/Admin/` — Seluruh controller manajemen akademik, komponen bobot, penilaian massal, nonakademik, penerbitan rapor, dan audit AI.
- `app/Http/Controllers/Guardian/` — Controller portal wali (isolasi data santri & riwayat rapor).
- `app/Services/Ai/` — Layanan pengekstraksi konteks live database rapor untuk AI (`StudentReportContextBuilder`, `GuardianAiContextService`, `AiDataContextService`).
- `database/migrations/` — Skema basis data terstruktur dari tahap 1 hingga tahap 6.
- `database/seeders/` — `MasterDataSeeder.php` dan `DemoWaliSeeder.php` untuk populasi data uji siap pakai.
- `resources/views/` — Tampilan Blade layout dashboard, form penilaian massal, kartu nonakademik, dan cetak rapor.

---

## 7. Penanganan Masalah Umum (Troubleshooting)

| Gejala Masalah | Penyebab Umum | Solusi Cepat |
| :--- | :--- | :--- |
| **"Unable to locate file in Vite manifest"** | Aset CSS/JS belum dikompilasi ke folder `public/build`. | Jalankan `npm run build` di terminal. |
| **"database.sqlite: database disk image is malformed" / read-only** | Permission file basis data tidak mengizinkan penulisan. | Pastikan file `database/database.sqlite` memiliki hak akses *read-write*. |
| **Wali murid tidak dapat melihat data anak** | Relasi akun wali ke siswa belum dipetakan. | Buka menu `/admin/wali-siswa`, lalu tautkan santri ke akun wali yang bersangkutan. |
| **Nilai siswa turun drastis saat input** | Komponen belum diisi tersimpan sebagai angka `0`. | Pastikan kolom komponen yang belum diujikan dikosongkan (`NULL`), jangan diisi angka `0`. |
