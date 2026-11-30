# Work History — RAPORTKU (Sistem E-Rapor Madrasah Ibtidaiyah)

Dokumen ini mencatat seluruh riwayat iterasi pengembangan sistem RAPORTKU dari tahap inisialisasi hingga kondisi termutakhir.

---

## Kronologi Tahapan Pengembangan

| Tahap | Fokus Pengembangan | Periode Selesai | Status | Verifikasi & Pengujian |
| :--- | :--- | :---: | :---: | :--- |
| **Tahap 1** | Inisialisasi Fondasi & Autentikasi Multi-Peran | 19 Oktober 2026 | **Selesai** | Middleware role, session guard, login admin & wali |
| **Tahap 2** | Dashboard Admin & Portal Wali Terisolasi | 20 Oktober 2026 | **Selesai** | UI Emerald-Gold, proteksi akses server-side |
| **Tahap 3** | Manajemen Data Master Madrasah Terpadu | 02 November 2026 | **Selesai** | 39 automated tests, 115 assertions passed |
| **Snapshot** | Pencadangan Penuh Source Code & SQLite DB | 02 November 2026 | **Selesai** | Backup snapshot aman sebelum penilaian |
| **Tahap 4** | Sistem Penilaian Akademik Siswa (Kurikulum MI) | 02 November 2026 | **Selesai** | 51 automated tests, 159 assertions passed |
| **Tahap 5** | Sistem Penilaian Nonakademik Siswa (MI) | 02 November 2026 | **Selesai** | 62 automated tests, 212 assertions passed |
| **Tahap 6** | Pengelolaan & Penerbitan Rapor Digital Siswa | 06 November 2026 | **Selesai** | Buku rapor siap cetak standar Kemenag & preview |
| **Inovasi AI** | Integrasi Asisten AI Chatbot Wali & Admin Monitor | 27 November 2026 | **Selesai** | Injeksi konteks database live, rate limiting, audit log |
| **Deployment**| Optimasi Docker, HTTPS Proxy Vercel & Demo Seeder | 30 November 2026 | **Selesai** | Dockerfile multi-stage, `DemoWaliSeeder`, Pint & Vite green |
| **Optimasi**  | Performa Ekstrem: SQLite WAL, Memory PRAGMAs, Beacon Fix & Navigasi Cepat | 30 November 2026 | **Selesai** | Latensi rute 20ms–70ms, 152 automated tests passed, zero delay |

---

## Rincian Riwayat Per Tahapan

### Optimasi Kinerja Menyeluruh & Eliminasi Total Delay Halaman (30 Nov 2026)
- **Implementasi**:
  - Konfigurasi engine SQLite ke mode Write-Ahead Logging (`WAL`), `synchronous = NORMAL`, `mmap_size = 256MB`, `cache_size = 32MB`, dan `temp_store = MEMORY` di `AppServiceProvider`.
  - Penambahan 8 composite database indexes pada relasi kueri massal (`enrollments`, `student_attendances`, `student_assessment_scores`, `homeroom_notes`, dsb.).
  - Resolusi N+1 query loop pada `Student::currentEnrollment()` dan `currentClass()` agar memanfaatkan in-memory cached relationship.
  - Deaktivasi total telemetri `BrowserLogger` dan endpoint `_boost/browser-logs` yang sempat memicu *worker starvation* hingga 21 detik di Laravel Herd.
  - Pengalihan session dan cache store ke driver `file` berkecepatan tinggi.
  - Konfigurasi `public/.htaccess` dengan modul kompresi Gzip (`mod_deflate`) dan caching aset browser jangka panjang (`mod_expires`).
  - Verifikasi: Seluruh 24 rute admin & wali merespon dalam kisaran **20 ms – 70 ms**, 152 tests passed, 586 assertions passed (0 failure), Laravel Pint & Vite green.

### Tahap 1: Inisialisasi Fondasi & Autentikasi Multi-Peran (19 Okt 2026)
- **Implementasi**:
  - Konfigurasi Laravel 12 (PHP 8.4) dan database SQLite.
  - Skema tabel `users` dengan dukungan peran `admin` dan `wali`.
  - Sistem login terpusat dengan pengalihan otomatis berdasarkan peran:
    - Administrator $\rightarrow$ `/admin`
    - Wali Siswa $\rightarrow$ `/wali`
  - Middleware proteksi `EnsureUserRole` untuk mencegah eskalasi hak akses antar role.

### Tahap 2: Dashboard Admin & Portal Wali Terisolasi (20 Okt 2026)
- **Implementasi**:
  - Desain layout antarmuka bertema *Emerald Green & Gold Accent* menggunakan Tailwind CSS v4.
  - Dashboard Admin: Kartu metrik ringkasan jumlah siswa, rombel aktif, dan status semester.
  - Portal Wali: Isolasi ketat berbasis relasi `guardian_students`. Wali hanya dapat melihat anak yang terdaftar secara sah atas namanya.

### Tahap 3: Manajemen Data Master Madrasah (02 Nov 2026)
- **Implementasi**:
  - Modul Tahun Ajaran (`AcademicYear`) & Semester (`Semester`) dengan garansi 1 semester aktif tunggal.
  - Modul Rombongan Belajar (`SchoolClass`) untuk tingkat 1 s.d. 6.
  - Modul Siswa (`Student`): NIS bertipe data teks (menjaga *leading zero* seperti `00123`), biodata lengkap.
  - Modul Penempatan Siswa (`Enrollment`): Relasi per semester menjaga riwayat kenaikan kelas historis.
  - Master Mata Pelajaran (`Subject`) & Penugasan Mapel per Rombel (`SubjectAssignment`).
  - Manajemen Akun Wali & Pemetaan Siswa (`GuardianStudent`).

### Tahap 4: Sistem Penilaian Akademik Siswa (02 Nov 2026)
- **Implementasi**:
  - Pengaturan Bobot Komponen Penilaian (`/admin/pengaturan-penilaian`): Validasi wajib total 100%, preset 1-klik (Formatif 40% + Sumatif 30% + SAS 30%).
  - Input Nilai Akademik Massal (`/admin/penilaian-akademik`): Pembedaan tegas nilai kosong (`NULL`) vs angka `0`, live reactive preview di browser, penyimpanan massal aman via database transaction.
  - Rekapitulasi Nilai Akademik (`/admin/rekap-nilai`): 6 kartu metrik riil, kalkulasi otomatis predikat A/B/C/D, layout ramah cetak.

### Tahap 5: Sistem Penilaian Nonakademik Siswa (02 Nov 2026)
- **Implementasi**:
  - Penilaian Sikap 7 Aspek (`/admin/sikap`): Rating predikat, catatan perkembangan, dan rangkuman sikap umum santri.
  - Presensi Siswa (`/admin/kehadiran`): Mode presensi massal harian & rekapitulasi semester (Hadir, Sakit, Izin, Alpa) dengan proteksi duplikasi tanggal.
  - Observasi Keaktifan Belajar (`/admin/keaktifan`): Dokumentasi fakta keterlibatan kelas dan inisiatif belajar.
  - Ekstrakurikuler (`/admin/ekstrakurikuler`) & Prestasi Siswa (`/admin/prestasi`): Pencatatan kejuaraan santri dari tingkat madrasah hingga internasional.
  - Evaluasi Komprehensif Wali Kelas (`/admin/catatan-wali-kelas`): 6 dimensi evaluasi perkembangan belajar dan akhlak santri.
  - Rekapitulasi Nonakademik Kelas & Portofolio Siswa (`/admin/rekap-nonakademik`).

### Tahap 6: Pengelolaan Penerbitan Rapor Digital Siswa (06 Nov 2026)
- **Implementasi**:
  - Modul Pengelolaan Status Rapor: Status Draft, Review, Terbit, dan Terkunci.
  - Format Buku Rapor Digital Siswa: Lembar identitas siswa, nilai akademik dan capaian pembelajaran, rekapitulasi nonakademik, kehadiran, catatan wali kelas, dan kolom tanda tangan resmi.
  - Portal Wali Murid: Melihat dan mengunduh buku rapor anak yang telah resmi berstatus terbit.

### Fitur Lanjutan: Asisten AI Madrasah (27 Nov 2026)
- **Implementasi**:
  - `AiDataContextService` & `GuardianAiContextService`: Menarik data live dari database rapor santri (nilai, kehadiran, sikap, catatan wali kelas) dan menyusun prompt berkonteks tinggi secara aman.
  - `AiChatController` (`/wali/chatbot`): Antarmuka interaktif bagi orang tua santri untuk berkonsultasi mengenai perkembangan ananda.
  - `AdminAiController` (`/admin/asisten-ai`): Dashboard pengawasan admin untuk memantau performa AI, penggunaan token, latensi respons, dan log percakapan.
  - Rate limiting, proteksi prompt injection, dan isolasi data per siswa.

### Optimasi Deployment & Akun Demo (30 Nov 2026)
- **Implementasi**:
  - Konfigurasi Docker multi-stage & Dockerfile untuk Vercel.
  - Pemaksaan skema HTTPS dan penyesuaian trusted proxy.
  - `DemoWaliSeeder`: Seeder siap pakai untuk pengujian portal wali (wali 2 anak, wali 1 anak, dan wali baru).
  - Verifikasi menyeluruh: Seluruh suite pengujian Feature & Unit Pest lulus tanpa kendala.
