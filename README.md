# 🎓 RAPORTKU — Sistem E-Rapor Madrasah Ibtidaiyah (MI)

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12" />
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-v4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS v4" />
  <img src="https://img.shields.io/badge/Database-SQLite-003B57?style=for-the-badge&logo=sqlite&logoColor=white" alt="SQLite" />
  <img src="https://img.shields.io/badge/Tests-62%20Passed-10B981?style=for-the-badge&logo=pest&logoColor=white" alt="Pest Tests" />
  <img src="https://img.shields.io/badge/Status-Production%20Ready-059669?style=for-the-badge" alt="Production Ready" />
</p>

---

## 📖 Tentang Aplikasi (About)

**RAPORTKU** adalah sistem informasi manajemen e-rapor dan penilaian santri modern yang dirancang khusus untuk memenuhi standar kurikulum **Kementerian Agama Republik Indonesia (Kemenag)** pada jenjang **Madrasah Ibtidaiyah (MI)**. 

Aplikasi ini menyederhanakan seluruh alur penilaian madrasah—mulai dari pembobotan asesmen akademik, pengamatan 7 aspek sikap santri, presensi harian, portofolio prestasi, hingga penerbitan buku rapor digital siap cetak dan konsultasi capaian santri interaktif melalui kecerdasan buatan (*AI Chatbot*).

🔗 **Tautan Langsung Aplikasi**:
- Lingkungan Lokal (Laravel Herd): [http://e-rapor-mi.test](http://e-rapor-mi.test)
- Lingkungan Standar (Artisan Serve): [http://localhost:8000](http://localhost:8000)

---

## 🌟 Keunggulan & Hasil Proyek (Project Showcase)

RAPORTKU dirancang dengan standar kualitas tinggi yang menggabungkan aspek estetika, keandalan data, dan kecepatan akses:

1. **Desain Visual Unggul & Responsif (Emerald-Gold Theme)**:
   - Antarmuka modern bertema *Emerald Green* yang sejuk dipadukan aksen *Gold*, selaras dengan identitas resmi madrasah Kemenag.
   - Responsif sempurna di perangkat ponsel pintar, tablet, maupun desktop untuk kemudahan guru dan wali santri.
2. **Kejujuran Data Tanpa Pemalsuan (*Zero Falsification*)**:
   - Komponen nilai yang belum dinilai disimpan sebagai `NULL` (ditampilkan *"Belum dinilai"*), **bukan angka 0 palsu**. Hal ini melindungi santri dari penurunan nilai drastis yang tidak adil.
3. **Isolasi Keamanan Data Wali Murid (*Strict Tenant Isolation*)**:
   - Proteksi ketat di level server (*Anti-IDOR*). Setiap orang tua hanya dapat melihat nilai, kehadiran, dan catatan anak kandungnya sendiri.
4. **Asisten AI Madrasah dengan Konteks Live Database**:
   - Chatbot AI untuk wali murid yang menjawab pertanyaan seputar perkembangan ananda berdasarkan data riil rapor terbit secara instan, tanpa halusinasi, disertai dashboard audit dan pengawasan keamanan bagi administrator.
5. **Performa Ringan & Cepat Tanpa Bloatware**:
   - Dibangun dengan Laravel 12 Blade dan Tailwind CSS v4 tanpa ketergantungan SPA monolitik yang lambat dimuat.

---

## 🚀 Fitur-Fitur Utama Sistem

### 1. Autentikasi & Multi-Peran Terpadu
- **Administrator / Guru**: Akses kendali penuh master data madrasah, konfigurasi bobot nilai, form input nilai massal, catatan sikap, dan penerbitan rapor.
- **Wali Siswa**: Akses mandiri untuk memantau kemajuan belajar anak, mengunduh rapor digital resmi, dan berkonsultasi via Asisten AI.

### 2. Manajemen Data Master Madrasah
- **Tahun Ajaran & Semester**: Penjagaan status 1 semester aktif tunggal secara otomatis.
- **Rombongan Belajar (Rombel)**: Pengelompokan kelas tingkat 1 sampai 6.
- **Data Induk Santri (Siswa)**: Format NIS berbasis teks menjaga *leading zero* (contoh: `00452`), NISN, dan biodata lengkap.
- **Penempatan Kelas Historis**: Menyimpan jejak kenaikan kelas santri dari semester ke semester tanpa saling menimpa.
- **Mata Pelajaran Kemenag & Mulok**: Rumpun PAI (Al-Qur'an Hadis, Akidah Akhlak, Fikih, SKI, Bahasa Arab), mapel umum, dan muatan lokal.

### 3. Sistem Penilaian Akademik Massal
- **Pengaturan Bobot Komponen**: Validasi otomatis total bobot 100% per mapel dengan tombol *Preset 1-Klik*.
- **Input Nilai Akademik Massal**: Pembedaan tegas nilai kosong vs angka 0, live client-side preview, dan rekomendasi otomatis deskripsi capaian pembelajaran.
- **Rekap Nilai Akademik**: Perhitungan Nilai Akhir (NA), konversi predikat huruf (A, B, C, D), dan kartu statistik capaian kelas.

### 4. Sistem Penilaian Nonakademik Lengkap
- **Penilaian Sikap & Perilaku (7 Aspek)**: Kedisiplinan, Tanggung Jawab, Sopan Santun, Kejujuran, Kerja Sama, Kemandirian, dan Kepedulian santri.
- **Presensi Siswa**: Mode presensi massal harian & rekapitulasi semester (Hadir, Sakit, Izin, Alpa) dengan pencegahan tanggal ganda.
- **Observasi Keaktifan Belajar**: Catatan keterlibatan santri dalam bertanya, berdiskusi, dan inisiatif belajar di kelas.
- **Ekstrakurikuler & Prestasi**: Dokumentasi keikutsertaan ekskul (Pramuka, Tilawah, dll.) dan catatan kejuaraan santri dari tingkat madrasah s.d. internasional.
- **Evaluasi 6 Dimensi Wali Kelas**: Evaluasi menyeluruh perkembangan belajar, adab, kedisiplinan, potensi, aspek pembenahan, dan saran untuk orang tua.
- **Rekapitulasi Portofolio Siswa**: Halaman portofolio terpadu seluruh rekam jejak santri per semester.

### 5. Pengelolaan & Penerbitan Rapor Digital
- Status penerbitan bertahap: *Draft*, *Review*, *Terbit*, dan *Terkunci*.
- Format cetak buku rapor digital standar Kemenag yang rapi dan siap cetak pada ukuran kertas A4.

### 6. Asisten AI Madrasah (Chatbot Wali & Audit Admin)
- Konsultasi mandiri orang tua santri via AI yang membaca konteks data rapor anak kandung secara akurat.
- Dashboard admin untuk memonitor log percakapan, token AI, waktu latensi, dan keamanan sistem.

---

## 🔑 Kredensial Akun Demo Pengujian

Gunakan akun percobaan berikut untuk menjelajahi seluruh fitur aplikasi:

| Peran Akun | Alamat Email | Kata Sandi | Halaman Akses |
| :--- | :--- | :--- | :--- |
| **Administrator / Guru** | `admin@raportku.test` | `password` | [http://e-rapor-mi.test/admin](http://e-rapor-mi.test/admin) |
| **Wali Siswa (2 Anak)** | `wali@raportku.test` | `password` | [http://e-rapor-mi.test/wali](http://e-rapor-mi.test/wali) |
| **Wali Siswa (1 Anak)** | `wali.rizky@raportku.test` | `password` | [http://e-rapor-mi.test/wali](http://e-rapor-mi.test/wali) |
| **Wali Baru (0 Anak)** | `wali.baru@raportku.test` | `password` | [http://e-rapor-mi.test/wali](http://e-rapor-mi.test/wali) |

---

## 💻 Panduan Instalasi & Eksekusi Cepat

```bash
# 1. Pasang dependensi
composer install
npm install

# 2. Setup environment & database
cp .env.example .env
php artisan key:generate
php artisan migrate --seed

# 3. Kompilasi aset antarmuka
npm run build

# 4. Menjalankan pengujian mutu (Pest - 62 Tests)
php vendor/bin/pest

# 5. Memeriksa dan merapikan kode (Laravel Pint)
php vendor/bin/pint --format agent
```

---

## 📚 Dokumentasi & Riwayat Proyek

Seluruh dokumentasi teknis, catatan arsitektur, dan riwayat pengembangan disusun ke dalam dokumen terpisah yang dapat Anda akses melalui tautan di bawah ini:

1. [Project Context](docs/PROJECT_CONTEXT.md) — Visi produk, latar belakang kebutuhan madrasah, ruang lingkup, dan batasan sistem.
2. [Work History](docs/WORK_HISTORY.md) — Riwayat lengkap kronologis pengembangan sistem dari Tahap 1 hingga Tahap 6 & Chatbot AI.
3. [Technical Decisions](docs/TECHNICAL_DECISIONS.md) — Rekam keputusan arsitektur (ADR), pemilihan Laravel 12, SQLite, Tailwind v4, dan keamanan.
4. [Current State](docs/CURRENT_STATE.md) — Status kesehatan operasional sistem, modul aktif, daftar rute endpoint, dan metrik pengujian.
5. [Project Handoff](docs/PROJECT_HANDOFF.md) — Panduan serah terima proyek, instalasi cepat, konfigurasi AI, dan panduan troubleshooting.
6. [Session Log](docs/SESSION_LOG.md) — Log aktivitas sesi kerja pengembang/agen AI beserta rincian berkas yang dimodifikasi.
7. [AI Work Rules](docs/AI_WORK_RULES.md) — Standar Operasional Prosedur (SOP) bagi asisten AI untuk sinkronisasi otomatis dokumentasi proyek di setiap perubahan.

---

<p align="center">
  <b>RAPORTKU</b> — Solusi Digital Madrasah Ibtidaiyah Berakhlak & Berprestasi.<br>
  Dikembangkan dengan standar mutu rekayasa perangkat lunak modern.
</p>
