# Current State — RAPORTKU (Sistem E-Rapor Madrasah Ibtidaiyah)

Dokumen ini menyajikan status terkini (*as-of today*) dari sistem RAPORTKU, mencakup kesehatan teknis, modul yang siap beroperasi, metrik pengujian, dan daftar rute aktif.

---

## 1. Ringkasan Kesehatan Sistem

| Parameter | Status | Keterangan |
| :--- | :---: | :--- |
| **Framework Version** | ✅ Aktif | Laravel 13 (PHP 8.4) |
| **Database Engine** | ✅ Sehat & Cepat | SQLite (lokal WAL) / PostgreSQL Supabase (13 composite/performance indexes aktif) |
| **Page Navigation Speed** | ✅ Dioptimalkan | Query caching (`ReferenceDataCache`), SQL aggregation, OPcache & Caddy `zstd/br/gzip` + HTTP caching |
| **Test Suite (Pest)** | ✅ 100% Pass | 153 tests lulus, 592 assertions tervalidasi (0 failure) |
| **Code Formatter (Pint)**| ✅ Bersih | 0 styling violation, standar PSR-12 / Laravel terpenuhi |
| **Asset Pipeline (Vite)**| ✅ Terkompilasi | Output aset produksi (`public/build`) siap & terkompresi Gzip |
| **Browser Caching** | ✅ Aktif | Cache-Control & mod_expires aktif untuk aset statis di `.htaccess` |
| **Local Environment** | ✅ Berjalan | Laravel Herd di `http://e-rapor-mi.test` |
| **Containerization** | ✅ Tersedia | Dockerfile & konfigurasi Vercel siap digunakan |

---

## 2. Status Operasional Modul

| Modul & Fitur | Status | Deskripsi Kesiapan |
| :--- | :---: | :--- |
| **Autentikasi & Multi-Peran** | **Produksi** | Login admin & wali, pengalihan peran otomatis, proteksi session. |
| **Master Akademik** | **Produksi** | Tahun ajaran, semester aktif tunggal, kelas 1-6, data siswa NIS/NISN, penempatan rombel. |
| **Master Mata Pelajaran** | **Produksi** | Mapel Kemenag, muatan lokal, urutan cetak rapor, penugasan guru/kelas. |
| **Penilaian Akademik** | **Produksi** | Pengaturan bobot total 100%, input nilai massal, perhitungan otomatis Nilai Akhir (NA), predikat, dan deskripsi capaian pembelajaran. |
| **Penilaian Nonakademik** | **Produksi** | 7 Aspek sikap santri, presensi harian & rekap semester, observasi keaktifan, ekskul, kejuaraan/prestasi, evaluasi 6 dimensi wali kelas. |
| **Cetak Buku Rapor Digital** | **Produksi** | Layout lembar rapor standar Kemenag siap cetak/ekspor dengan preview instan. |
| **Portal Wali Murid** | **Produksi** | Akses mandiri orang tua untuk memantau nilai, kehadiran, dan rapor ananda secara terisolasi. |
| **Asisten AI Chatbot** | **Produksi** | Tanya-jawab orang tua via LLM berkonteks live data rapor santri, rate limiting, dan dashboard monitoring admin. |
| **Data Percobaan (Seeder)** | **Produksi** | `MasterDataSeeder` dan `DemoWaliSeeder` menyediakan data kelas 4A, mapel lengkap, nilai, dan akun demo siap coba. |

---

## 3. Daftar Endpoint & Rute Utama

### A. Rute Area Administrator (`/admin`)
- `/admin` — Dashboard Admin (ringkasan statistik dan metrik)
- `/admin/tahun-ajaran` — Kelola tahun ajaran & semester
- `/admin/kelas` — Kelola rombongan belajar (rombel)
- `/admin/siswa` — Kelola data induk siswa (NIS/NISN)
- `/admin/penempatan-siswa` — Penempatan kelas siswa per semester
- `/admin/mata-pelajaran` — Kelola master mata pelajaran
- `/admin/penugasan-mapel` — Penugasan mapel ke rombel
- `/admin/wali-siswa` — Kelola akun wali murid & pemetaan siswa
- `/admin/pengaturan-penilaian` — Pengaturan bobot persentase komponen penilaian
- `/admin/penilaian-akademik` — Form input nilai akademik massal
- `/admin/rekap-nilai` — Rekapitulasi nilai akademik kelas
- `/admin/sikap` — Penilaian 7 aspek sikap santri
- `/admin/kehadiran` — Presensi harian & rekap kehadiran semester
- `/admin/keaktifan` — Observasi keaktifan belajar siswa
- `/admin/ekstrakurikuler` — Master kegiatan & nilai ekstrakurikuler
- `/admin/prestasi` — Pencatatan kejuaraan santri
- `/admin/catatan-wali-kelas` — Lembar evaluasi komprehensif 6 dimensi
- `/admin/rekap-nonakademik` — Rekapitulasi nonakademik & portofolio per siswa
- `/admin/rapor` — Pengelolaan status penerbitan & cetak rapor digital
- `/admin/asisten-ai` — Dashboard audit & log pengawasan Asisten AI

### B. Rute Area Portal Wali Murid (`/wali`)
- `/wali` — Beranda wali murid (daftar anak kandung & status semester)
- `/wali/siswa/{student}` — Portofolio detail anak, rekap kehadiran, dan nilai
- `/wali/rapor/{student}` — Tampilan buku rapor digital ananda yang telah terbit
- `/wali/chatbot` — Asisten AI konsultasi capaian belajar siswa

---

## 4. Kredensial Demo Terverifikasi

| Peran Akun | Alamat Email | Kata Sandi | Skenario Pengujian |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@raportku.test` | `password` | Pengelolaan data penuh, input nilai, & kontrol AI |
| **Wali Siswa (2 Anak)** | `wali@raportku.test` | `password` | Wali yang memiliki 2 anak kandung terdaftar di madrasah |
| **Wali Siswa (1 Anak)** | `wali.rizky@raportku.test` | `password` | Wali dengan 1 anak kandung (Rizky Pratama - Kelas 4A) |
| **Wali Baru (0 Anak)** | `wali.baru@raportku.test` | `password` | Akun wali baru yang belum ditautkan dengan data siswa |

---

## 5. Rencana Pengembangan Selanjutnya (Roadmap)
- Integrasi tanda tangan digital berbasis QR Code untuk keaslian dokumen cetak rapor.
- Integrasi sinkronisasi data dengan sistem EMIS (Education Management Information System) Kemenag.
- Fitur ekspor batch buku rapor satu rombel langsung ke dalam arsip ZIP PDF.
