<div align="center">

  <img src="public/images/logo-miis-kotaanyar.png" width="120" height="120" alt="RAPORTKU Logo" />

  # 🎓 RAPORTKU
  ### Sistem Informasi E-Rapor Madrasah Ibtidaiyah (MI) Terintegrasi Standar Kemenag RI

  <p align="center">
    <strong>Solusi digitalisasi manajemen penilaian akademik, karakter nonakademik santri, dan penerbitan buku rapor digital modern berbasis kurikulum Kementerian Agama Republik Indonesia.</strong>
  </p>

  <p align="center">
    <a href="#-tentang-aplikasi">Tentang</a> •
    <a href="#-fitur-unggulan">Fitur Utama</a> •
    <a href="#-arsitektur--alur-sistem">Alur Sistem</a> •
    <a href="#-teknologi-yang-digunakan">Teknologi</a> •
    <a href="#-struktur-direktori">Struktur</a> •
    <a href="#-panduan-instalasi--penggunaan">Instalasi</a> •
    <a href="#-kredensial-akun-demo">Akun Demo</a> •
    <a href="#-dokumentasi--riwayat-proyek">Dokumentasi</a>
  </p>

  <p align="center">
    <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12" />
    <img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4" />
    <img src="https://img.shields.io/badge/Tailwind_CSS-v4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS v4" />
    <img src="https://img.shields.io/badge/Database-SQLite-003B57?style=for-the-badge&logo=sqlite&logoColor=white" alt="SQLite" />
    <img src="https://img.shields.io/badge/Tests-62%20Passed-10B981?style=for-the-badge&logo=pest&logoColor=white" alt="Pest Tests" />
    <img src="https://img.shields.io/badge/Code_Style-Laravel_Pint-059669?style=for-the-badge&logo=php&logoColor=white" alt="Laravel Pint" />
    <img src="https://img.shields.io/badge/AI_Assistant-OpenAI_GPT--4o-412991?style=for-the-badge&logo=openai&logoColor=white" alt="OpenAI" />
  </p>

</div>

---

> [!NOTE]
> **RAPORTKU** dirancang untuk mentransformasi tata kelola evaluasi pembelajaran di lingkungan madrasah ibtidaiyah. Mengintegrasikan penilaian formatif & sumatif kurikulum merdeka Kemenag, pembinaan karakter Islami 7 aspek sikap santri, presensi digital, pencatatan prestasi, serta konsultasi capaian santri interaktif melalui **Asisten AI Terintegrasi**.

---

## 📖 Tentang Aplikasi

> **RAPORTKU** adalah platform e-rapor modern berbasis web yang dikembangkan khusus untuk **Madrasah Ibtidaiyah (MI)** sesuai standar kurikulum **Kementerian Agama Republik Indonesia (Kemenag)**.
> 
> Aplikasi ini mendigitalisasi seluruh proses penilaian santri secara holistik: mulai dari pengolahan nilai akademik (mata pelajaran umum dan rumpun PAI/Bahasa Arab), pembinaan karakter 7 dimensi sikap, presensi harian, hingga penerbitan buku rapor digital resmi dan konsultasi capaian santri melalui asisten AI pintar.

### 🎯 Manfaat & Pengguna Produk
- **Bagi Guru & Administrator**: Memangkas waktu administrasi melalui input nilai massal, kalkulasi bobot otomatis, dan penyusunan deskripsi capaian pembelajaran secara instan.
- **Bagi Wali Murid**: Menyediakan portal mandiri yang aman dan terisolasi untuk memantau nilai, kehadiran, catatan wali kelas, dan mengunduh buku rapor digital ananda secara transparan.

🔗 **Tautan Akses Aplikasi**:
- **Lingkungan Lokal (Laravel Herd)**: [http://e-rapor-mi.test](http://e-rapor-mi.test)
- **Lingkungan Server (Artisan Serve)**: [http://localhost:8000](http://localhost:8000)

---

## 🌟 Keunggulan Sistem & Galeri Produk

Berikut adalah hasil tangkapan layar antarmuka nyata dari sistem **RAPORTKU** yang mencerminkan identitas modern *Emerald Green & Gold Accent* standar madrasah:

<div align="center">
  <table>
    <tr>
      <td width="50%" align="center">
        <strong>🌐 Beranda & Informasi Publik Madrasah</strong><br>
        <img src="public/images/screenshots/01-landing-page.png" alt="Beranda RAPORTKU" width="100%" />
      </td>
      <td width="50%" align="center">
        <strong>🔐 Masuk Akun Terpusat Multi-Peran</strong><br>
        <img src="public/images/screenshots/02-login-page.png" alt="Halaman Login RAPORTKU" width="100%" />
      </td>
    </tr>
    <tr>
      <td width="50%" align="center">
        <strong>📊 Dashboard Utama Administrator & Guru</strong><br>
        <img src="public/images/screenshots/03-admin-dashboard.png" alt="Dashboard Admin RAPORTKU" width="100%" />
      </td>
      <td width="50%" align="center">
        <strong>📝 Form Input Penilaian Akademik Massal</strong><br>
        <img src="public/images/screenshots/04-penilaian-akademik.png" alt="Penilaian Akademik Massal" width="100%" />
      </td>
    </tr>
    <tr>
      <td colspan="2" align="center">
        <strong>👨‍👩‍👧‍👦 Portal Mandiri Wali Murid (Isolasi Data Terverifikasi Server)</strong><br>
        <img src="public/images/screenshots/05-portal-wali.png" alt="Portal Wali Murid RAPORTKU" width="100%" />
      </td>
    </tr>
  </table>
</div>

### Nilai Tambah Arsitektur Sistem

| Keunggulan | Penjelasan Arsitektural |
| :--- | :--- |
| 🛡️ **Isolasi Akses Ketat (*Strict Tenant Isolation*)** | Perlindungan data wali murid langsung di level Eloquent policy (*Anti-IDOR*). Orang tua hanya dapat melihat dan mengakses data anak kandungnya sendiri. |
| ⚖️ **Integritas Nilai Murni (*Zero Falsification*)** | Nilai komponen yang belum diujikan disimpan sebagai `NULL` (*Belum Dinilai*), **bukan angka 0 palsu**, melindungi keadilan perolehan nilai santri. |
| ⚡ **Live Client-Side Calculation** | Perhitungan nilai akhir berbobot dan total persentase bobot komponen 100% tervalidasi secara instan di peramban sebelum dikirim ke server. |
| 🤖 **Live Database Context AI Assistant** | Chatbot wali murid menggunakan injeksi data relasional langsung dari database rapor aktif—menghasilkan jawaban faktual dan bebas halusinasi. |
| 🎨 **Desain Khusus Madrasah (Emerald-Gold)** | Antarmuka berstandar WCAG AA dengan nuansa hijau zamrud (*Emerald*) dan aksen emas (*Gold*), ramah perangkat ponsel pintar maupun tablet guru. |
| 🖨️ **Buku Rapor Digital Siap Cetak A4** | Layout lembar rapor sesuai format resmi Kementerian Agama RI dengan pratinjau instan (*live print preview*). |

---

## 🚀 Fitur-Fitur Utama Sistem

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│                             MODUL SISTEM RAPORTKU                                │
├───────────────────────────────┬──────────────────────────────────────────────────┤
│ 1. Autentikasi & Multi-Peran  │ Admin Madrasah, Guru Kelas, Wali Santri          │
│ 2. Manajemen Data Master      │ Tahun Ajaran, Semester, Rombel, NIS/NISN, Mapel │
│ 3. Asesmen Akademik Massal    │ Bobot Dinamis 100%, Nilai Akhir, Deskripsi CP    │
│ 4. Penilaian Nonakademik      │ 7 Aspek Sikap, Presensi Harian, Ekskul, Prestasi │
│ 5. Evaluasi 6 Dimensi         │ Lembar Observasi Komprehensif Wali Kelas         │
│ 6. Penerbitan Rapor Digital   │ Siklus Draft -> Review -> Terbit -> Terkunci     │
│ 7. Portal Mandiri Wali Murid  │ Monitoring Nilai, Unduh Rapor, Profil Santri     │
│ 8. Asisten AI Madrasah        │ Tanya Jawab Rapor Live & Audit Monitoring Admin  │
└───────────────────────────────┴──────────────────────────────────────────────────┘
```

### 1. Manajemen Data Master Madrasah Terpadu
- **Tahun Ajaran & Semester**: Penjagaan konsistensi satu semester aktif tunggal dengan transisi aman.
- **Rombongan Belajar (Rombel)**: Pengelolaan rombel kelas 1 sampai 6.
- **Data Induk Santri**: Format NIS string menjaga *leading zero* (contoh: `00312`), NISN, dan biodata lengkap.
- **Penempatan Rombel Historis**: Jejak penempatan kelas santri tersimpan rapi per semester tanpa saling menimpa.
- **Master Mata Pelajaran**: Standar Kemenag (rumpun PAI & Bahasa Arab), muatan lokal, dan penugasan per rombel.

### 2. Sistem Penilaian Akademik Massal
- **Konfigurasi Bobot Fleksibel**: Pengaturan bobot per mapel dengan validasi 100% dan tombol preset 1-klik (*Formatif 40% + Sumatif 30% + SAS 30%*).
- **Form Input Nilai Massal**: Antarmuka penilaian satu kelas sekaligus dengan navigasi keyboard cepat dan pembedaan tegas `NULL` vs `0`.
- **Rekomendasi Otomatis Deskripsi CP**: Generator deskripsi capaian pembelajaran otomatis berdasarkan rentang nilai capaian tertinggi dan terendah santri.
- **Rekapitulasi Nilai Kelas**: Kartu statistik riil (Rata-rata, Nilai Tertinggi, Terendah, Sebaran Predikat A/B/C/D).

### 3. Sistem Penilaian Karakter & Nonakademik
- **7 Aspek Sikap Santri**: Penilaian Kedisiplinan, Tanggung Jawab, Sopan Santun, Kejujuran, Kerja Sama, Kemandirian, dan Kepedulian.
- **Presensi Harian Massal & Rekap Semester**: Pencatatan kehadiran (Hadir, Sakit, Izin, Alpa) dengan proteksi anti-duplikasi tanggal.
- **Keaktifan Belajar**: Dokumentasi observasi keterlibatan santri dalam pembelajaran kelas.
- **Ekstrakurikuler & Prestasi**: Pencatatan keikutsertaan ekskul (Pramuka, Tilawah, dll.) dan dokumentasi penghargaan santri.
- **Evaluasi 6 Dimensi Wali Kelas**: Catatan komprehensif perkembangan belajar, adab, kedisiplinan, potensi, dan rekomendasi orang tua.

### 4. Pengelolaan Penerbitan Rapor Digital
- **Kontrol Status Rapor**: Empat tahap verifikasi ketat: *Draft*, *Review*, *Terbit*, dan *Terkunci*.
- **Format Cetak Buku Rapor Standar Kemenag**: Lembar identitas madrasah & santri, capaian akademik, nilai nonakademik, catatan kehadiran, dan tanda tangan resmi.

### 5. Asisten AI Konsultasi Rapor (Chatbot Wali & Audit Admin)
- **Konsultasi Wali Pintar**: Orang tua dapat bertanya secara santun mengenai perkembangan capaian ananda yang dijawab langsung oleh AI berdasarkan rekaman nilai asli semester aktif.
- **Dashboard Audit Administrator**: Pengawasan penggunaan token, latensi model, ringkasan sentimen pertanyaan wali, dan catatan log operasional AI.

---

## 📐 Arsitektur & Alur Sistem

### Alur Siklus Penilaian & Penerbitan Rapor
```mermaid
flowchart LR
    subgraph S1["1. Master Data"]
        A1[Tahun & Semester] --> A2[Rombel & Siswa]
        A2 --> A3[Mapel & Bobot Komponen]
    end

    subgraph S2["2. Input Asesmen"]
        A3 --> B1[Nilai Akademik Massal]
        A2 --> B2[Presensi & 7 Aspek Sikap]
        A2 --> B3[Ekskul & Catatan Wali]
    end

    subgraph S3["3. Pengolahan & Validasi"]
        B1 & B2 & B3 --> C1[Kalkulasi Nilai Akhir & Predikat]
        C1 --> C2[Rekapitulasi Kelas]
        C2 --> C3[Verifikasi Draft Rapor]
    end

    subgraph S4["4. Publikasi & Distribusi"]
        C3 --> D1[Status Rapor: TERBIT]
        D1 --> D2[Cetak Buku Rapor A4]
        D1 --> D3[Portal Wali Murid]
        D3 --> D4[Asisten AI Konsultasi]
    end

    style S1 fill:#f0fdf4,stroke:#16a34a,stroke-width:2px
    style S2 fill:#ecfdf5,stroke:#059669,stroke-width:2px
    style S3 fill:#fefce8,stroke:#ca8a04,stroke-width:2px
    style S4 fill:#eff6ff,stroke:#2563eb,stroke-width:2px
```

### Arsitektur Keamanan & Injeksi Konteks Asisten AI
```mermaid
flowchart TD
    User([Wali Murid / Orang Tua]) --> Auth{Middleware Autentikasi}
    Auth -->|Peran: Wali| Guard[Guardian Policy Check]
    
    Guard -->|Validasi Anak Kandung| Portal[Portal Rapor Wali]
    Portal --> ChatUI[Antarmuka Chatbot AI]
    
    ChatUI --> Controller[AiChatController]
    Controller --> CtxService[GuardianAiContextService]
    
    subgraph DataContext["Injeksi Data Rapor Live"]
        CtxService --> DB[(SQLite Database)]
        DB -->|Ambil Nilai, Sikap, Presensi, Catatan| CtxBuilder[StudentReportContextBuilder]
        CtxBuilder --> Prompt[System Prompt Berkonteks Faktual]
    end

    Prompt --> LLM[OpenAI GPT-4o-mini API]
    LLM --> Response[Jawaban Santun & Akurat]
    Response --> ChatUI

    Controller --> AuditLog[(Log Percakapan & Token)]
    AuditLog --> AdminMonitor[Dashboard Pengawasan Admin]

    style DataContext fill:#f8fafc,stroke:#475569,stroke-width:2px,stroke-dasharray: 5 5
    style LLM fill:#faf5ff,stroke:#9333ea,stroke-width:2px
```

---

## 🛠️ Teknologi yang Digunakan

| Komponen | Teknologi | Versi | Peran dalam Sistem |
| :--- | :--- | :---: | :--- |
| **Backend Core** | [Laravel](https://laravel.com/) | `12.x` | Kerangka kerja PHP modern, routing, ORM, autentikasi, & otorisasi. |
| **Bahasa Pemrograman** | [PHP](https://www.php.net/) | `8.4.x` | Runtime berkecepatan tinggi dengan tipe data kuat & property promotion. |
| **Basis Data** | [SQLite](https://www.sqlite.org/) | `3.x` | Database relasional portabel, bebas konfigurasi eksternal, ACID compliance. |
| **Frontend Styling** | [Tailwind CSS](https://tailwindcss.com/) | `v4.x` | Utilitas CSS modern performa tinggi terintegrasi langsung dengan Vite. |
| **Frontend Template** | Blade Templating | `Native` | Server-rendered UI yang bersih, cepat dimuat, dan aman dari XSS. |
| **Kompilasi Aset** | [Vite](https://vitejs.dev/) | `6.x` | Hot Module Replacement (HMR) dan bundler aset produksi kilat. |
| **Testing Suite** | [Pest PHP](https://pestphp.com/) | `3.x` | Pengujian unit & fitur otomatis berstandar industri (62 Tests passed). |
| **Code Style** | [Laravel Pint](https://laravel.com/docs/pint) | `Latest` | Pemformat kode otomatis standar PSR-12 dan konvensi Laravel. |
| **Kecerdasan Buatan** | [OpenAI API](https://openai.com/) | `GPT-4o-mini` | Engine asisten pintar konsultasi rapor santri berkonteks live data. |

---

## 📂 Struktur Direktori Proyek

```
e-rapor-mi/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/             # Pengelolaan master, penilaian, rapor, & AI audit
│   │   │   ├── Guardian/          # Portal wali murid & chatbot AI
│   │   │   └── Auth/              # Login, logout, & redirect multi-peran
│   │   └── Middleware/            # Proteksi akses peran (EnsureUserRole)
│   ├── Models/                    # Entitas Eloquent (Student, AcademicYear, dll.)
│   └── Services/
│       └── Ai/                    # Service ekstraksi data rapor & perakit prompt AI
├── config/                        # Berkas konfigurasi aplikasi, auth, dan AI
├── database/
│   ├── migrations/                # Skema migrasi database Tahap 1 s.d. 6
│   └── seeders/                   # MasterDataSeeder & DemoWaliSeeder
├── docs/                          # Arsip dokumentasi resmi & riwayat proyek
│   ├── PROJECT_CONTEXT.md         # Visi produk & batasan madrasah Kemenag
│   ├── WORK_HISTORY.md            # Kronologi tahapan pengembangan lengkap
│   ├── TECHNICAL_DECISIONS.md     # Rekam keputusan arsitektur teknis (ADR)
│   ├── CURRENT_STATE.md           # Status kesehatan sistem & rute aktif
│   ├── PROJECT_HANDOFF.md         # Panduan serah terima & troubleshooting
│   ├── SESSION_LOG.md             # Catatan sesi kerja pengembang
│   └── AI_WORK_RULES.md           # SOP wajib otomatisasi sinkronisasi AI
├── public/                        # Aset publik (gambar, logo, build CSS/JS)
├── resources/
│   └── views/                     # Template Blade (Admin, Wali, Cetak Rapor)
├── routes/
│   └── web.php                    # Definisi seluruh rute aplikasi
└── tests/
    └── Feature/                   # Skenario pengujian Pest (Akademik & Nonakademik)
```

---

## 💻 Panduan Instalasi & Penggunaan

<details>
<summary><strong>Klik untuk melihat instruksi instalasi lengkap (Lokal & Server)</strong></summary>

### 1. Prasyarat Sistem
- PHP `>= 8.4` dengan ekstensi `pdo_sqlite`, `mbstring`, `openssl`, `curl`.
- Composer `>= 2.2`
- Node.js `>= 20.x` & NPM

### 2. Langkah Pemasangan
```bash
# 1. Klon repositori
git clone https://github.com/ismailyahya105-a11y/e-rapor-mi.git
cd e-rapor-mi

# 2. Pasang dependensi PHP dan Node.js
composer install
npm install

# 3. Konfigurasi berkas environment
cp .env.example .env
php artisan key:generate

# 4. Jalankan migrasi dan seeder data awal madrasah
php artisan migrate --seed

# 5. Kompilasi aset antarmuka
npm run build
```

### 3. Menjalankan Server Aplikasi
- **Menggunakan Laravel Herd (Rekomendasi)**: Buka langsung di [http://e-rapor-mi.test](http://e-rapor-mi.test).
- **Menggunakan Artisan Serve Manual**:
  ```bash
  php artisan serve
  ```
  Akses di peramban pada: `http://localhost:8000`

### 4. Eksekusi Pengujian Mutu (Testing)
```bash
# Menjalankan seluruh pengujian (Pest)
php vendor/bin/pest

# Merapikan format kode (Laravel Pint)
php vendor/bin/pint --format agent
```

</details>

---

## 🔑 Kredensial Akun Demo

Aplikasi dilengkapi dengan data percobaan siap pakai untuk mempermudah evaluasi:

| Peran Akun | Alamat Email | Kata Sandi | Halaman Akses | Skenario Pengujian |
| :--- | :--- | :--- | :--- | :--- |
| 👑 **Administrator** | `admin@raportku.test` | `password` | `/admin` | Akses penuh master data, input penilaian, cetak rapor, & kontrol AI. |
| 👨‍👩‍👧‍👦 **Wali (2 Anak)** | `wali@raportku.test` | `password` | `/wali` | Wali dengan 2 anak santri aktif di kelas berbeda. |
| 👦 **Wali (1 Anak)** | `wali.rizky@raportku.test` | `password` | `/wali` | Wali santri Rizky Pratama (Kelas 4A). |
| 👤 **Wali Baru** | `wali.baru@raportku.test` | `password` | `/wali` | Akun orang tua baru (skenario belum ditautkan siswa). |

---

## 📚 Dokumentasi & Riwayat Proyek

Seluruh dokumentasi teknis, catatan arsitektur, dan riwayat iterasi disusun ke dalam 7 berkas berurutan yang dapat Anda akses langsung melalui tautan di bawah ini:

1. [Project Context](docs/PROJECT_CONTEXT.md) — Visi produk, latar belakang kurikulum madrasah Kemenag, ruang lingkup, dan batasan sistem.
2. [Work History](docs/WORK_HISTORY.md) — Riwayat lengkap kronologis tahapan pengembangan dari inisialisasi awal hingga fitur AI.
3. [Technical Decisions](docs/TECHNICAL_DECISIONS.md) — Rekam keputusan arsitektur (ADR), pemilihan Laravel 12, SQLite, Tailwind v4, dan keamanan.
4. [Current State](docs/CURRENT_STATE.md) — Status kesehatan operasional sistem, modul aktif, daftar rute endpoint, dan metrik pengujian.
5. [Project Handoff](docs/PROJECT_HANDOFF.md) — Panduan serah terima proyek, instalasi cepat, konfigurasi AI, dan panduan troubleshooting.
6. [Session Log](docs/SESSION_LOG.md) — Catatan log aktivitas pengembang/agen AI beserta rincian berkas yang dimodifikasi.
7. [AI Work Rules](docs/AI_WORK_RULES.md) — Standar Operasional Prosedur (SOP) otomatisasi pembaruan dokumentasi bagi asisten AI di setiap perubahan.

---

> [!TIP]
> **Sinkronisasi Otomatis Dokumentasi**: Repositori ini dilengkapi protokol [AI Work Rules](docs/AI_WORK_RULES.md) yang terdaftar di konfigurasi sistem [AGENTS.md](AGENTS.md). Setiap agen AI yang mengerjakan proyek ini di masa depan secara otomatis diwajibkan memperbarui riwayat pekerjaan dan status sistem sebelum mengakhiri sesi.

---

<div align="center">
  <p><strong>RAPORTKU</strong> — Solusi Digital Madrasah Ibtidaiyah Berakhlak & Berprestasi.</p>
  <p><sub>Dikelola dan dikembangkan dengan standar rekayasa perangkat lunak modern.</sub></p>
</div>
