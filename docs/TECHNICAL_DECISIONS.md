# Technical Decisions — RAPORTKU (Sistem E-Rapor Madrasah Ibtidaiyah)

Dokumen ini mendokumentasikan keputusan arsitektur teknis (*Architecture Decision Records - ADR*) yang diambil selama perancangan dan pengembangan aplikasi RAPORTKU.

---

## 1. Pilihan Framework: Laravel 12 (PHP 8.4)

- **Keputusan**: Menggunakan Laravel 12 yang berjalan di atas PHP 8.4.
- **Rasional**:
  - Memanfaatkan fitur modern PHP 8.4 (Constructor property promotion, typed properties, strict typing).
  - Ekosistem Laravel menyediakan autentikasi andal, Eloquent ORM ekspresif, form request validation, serta test runner Pest yang matang.
  - Kompatibel penuh dengan lingkungan lokal modern (Laravel Herd) dan deployment containerized (Docker / Vercel / Laravel Cloud).

---

## 2. Pilihan Database: SQLite dengan Foreign Keys & WAL Mode

- **Keputusan**: Menggunakan SQLite sebagai basis data utama.
- **Rasional**:
  - **Portabilitas Tinggi**: Basis data tersimpan dalam satu file (`database/database.sqlite`), memudahkan backup snapshot, pengujian lokal, dan migrasi instan.
  - **Integritas ACID**: Mengaktifkan relasi *Foreign Key Constraints* penuh di level database engine.
  - **Performa Ringan**: Sangat efisien untuk skala madrasah ibtidaiyah (ratusan hingga ribuan siswa) tanpa overhead maintenance server database eksternal yang kompleks.

---

## 3. Pilihan Frontend: Blade + Tailwind CSS v4 + Vanilla JS

- **Keputusan**: Tidak menggunakan SPA berat (seperti React/Vue monolith), melainkan server-rendered Laravel Blade yang diperkuat dengan Tailwind CSS v4 dan Vanilla JS reaktif.
- **Rasional**:
  - Menghilangkan *hydration lag* dan masalah perutean rumit SPA.
  - Waktu render halaman mendekati instan (*near-instant page loads*).
  - Vanilla JS digunakan secara spesifik untuk perhitungan client-side real-time (seperti live preview nilai akhir akademik dan total persentase bobot) sebelum dikirim ke server.
  - Tailwind CSS v4 memberikan performa build kilat melalui Vite tanpa konfigurasi `tailwind.config.js` yang membingungkan.

---

## 4. Desain Visual & Identitas Warna: Emerald Green & Gold Accent

- **Keputusan**: Memilih tema warna utama Emerald Green (`#065f46`, `#059669`, `#10b981`) yang dipadukan dengan aksen emas/kuning keemasan (`amber-500`, `amber-600`).
- **Rasional**:
  - Mencerminkan identitas resmi Kementerian Agama dan nuansa khas madrasah yang islami, sejuk, dan terpercaya.
  - Rasio kontras tinggi memenuhi standar aksesibilitas WCAG AA untuk keterbacaan teks angka dan predikat rapor.

---

## 5. Arsitektur Keamanan & Isolasi Akses Multi-Peran

- **Keputusan**: Membagi sistem ke dalam 2 zona peran terpisah secara tegas:
  1. Area `/admin`: Dikhususkan untuk Administrator, Guru, dan Wali Kelas.
  2. Area `/wali`: Dikhususkan untuk Wali Santri.
- **Rasional**:
  - Diberlakukan middleware `EnsureUserRole` pada setiap grup rute.
  - **Isolasi Data Wali Murid (*Tenant Isolation*)**: Wali santri tidak dapat membuka data siswa lain meskipun mengganti parameter `student_id` di URL (*Anti-IDOR*). Setiap kueri data siswa di sisi controller wajib melalui relasi perwalian terverifikasi (`$user->students()`).

---

## 6. Penanganan Nilai Asesmen: Pembedaan Tegas Nilai Kosong (`NULL`) vs Angka `0`

- **Keputusan**: Nilai komponen yang belum diinput wajib disimpan sebagai `NULL`, bukan angka `0`.
- **Rasional**:
  - Angka `0` adalah nilai gagal riil yang sah, sedangkan `NULL` berarti siswa belum mengikuti ujian/asesmen (*Belum Dinilai*).
  - Perhitungan rata-rata nilai akhir hanya membagi komponen yang telah terisi, atau menandai status penilaian sebagai *Incomplete*. Ini mencegah penurunan nilai drastis yang tidak adil bagi santri.

---

## 7. Penanganan Presensi: Pencegahan Duplikasi Data Tanggal

- **Keputusan**: Menerapkan composite unique key pada tabel `student_attendances` untuk kolom `[student_id, date, semester_id]`.
- **Rasional**:
  - Mencegah input presensi ganda untuk siswa yang sama pada hari yang sama.
  - Penginputan ulang pada tanggal yang sama secara otomatis melakukan pembaruan (*upsert* / `updateOrCreate`) alih-alih melempar error duplikasi.

---

## 8. Arsitektur Asisten AI: Live Relational Context Injection (Bukan Vector RAG)

- **Keputusan**: Menggunakan injeksi konteks terstruktur secara langsung dari relasi Eloquent (`StudentReportContextBuilder` & `AiDataContextService`) ke LLM API, alih-alih menggunakan vector embedding database (RAG).
- **Rasional**:
  - Data rapor madrasah adalah data relasional yang sangat terstruktur dan dinamis.
  - Mengambil data live langsung dari database guarantees **100% akurasi faktual**. Model AI langsung membaca angka nilai riil, hari sakit/izin, aspek sikap, dan catatan wali kelas tanpa halusinasi pencarian embedding.
  - Menghemat latensi, menghilangkan kebutuhan server vector database, dan menjaga kerahasiaan data santri.

---

## 9. Strategi Pengujian: Pest Feature Testing & Laravel Pint

- **Keputusan**: Menggunakan Pest Framework sebagai test runner standar dan Laravel Pint sebagai linter/formatter.
- **Rasional**:
  - Sintaks Pest yang deklaratif mempercepat penulisan skenario pengujian isolasi hak akses, input data massal, dan kalkulasi nilai.
  - Laravel Pint memastikan standar penulisan kode seragam dan mematuhi konvensi Laravel.

---

## 10. Optimasi Kinerja Basis Data: SQLite WAL Mode & Indeks Komposit

- **Keputusan**: Mengaktifkan mode Write-Ahead Logging (`WAL`) pada engine SQLite, menyetel `synchronous = NORMAL`, `busy_timeout = 5000ms`, serta menambahkan indeks komposit pada relasi kueri massal (`enrollments`, `student_attendances`, `student_assessment_scores`, `homeroom_notes`).
- **Rasional**:
  - Pada mode standar (`DELETE`), SQLite mengunci seluruh file basis data saat ada operasi penulisan, yang memperlambat pembacaan halaman lain.
  - Mode `WAL` memungkinkan operasi pembacaan (*reads*) dan penulisan (*writes*) berjalan secara bersamaan (*concurrent non-blocking*) tanpa saling menunggu.
  - Penambahan indeks komposit seperti `(semester_id, school_class_id)` dan `(semester_id, school_class_id, date)` memangkas waktu eksekusi kueri penarikan data siswa rombel dan presensi massal dari hitungan ratusan milidetik menjadi hitungan sub-milidetik.

---

## 11. Isolasi Telemetri Latar Belakang & Deaktivasi Beacon Logging pada Server Lokal

- **Keputusan**: Menonaktifkan injeksi skrip telemetri peramban (`BrowserLogger`) dan endpoint penampung log beacon (`/_boost/browser-logs`) pada berkas `config/boost.php`.
- **Rasional**:
  - Pada server pengembangan lokal berbasis Windows (Laravel Herd / PHP-CGI), jumlah worker thread proses PHP bersifat terbatas (biasanya 2 hingga 4 worker).
  - Ketika peramban mengirimkan `sendBeacon` pada setiap event `beforeunload` ke endpoint yang menahan koneksi (*blocking/hanging* hingga 20+ detik), worker pool PHP menjadi penuh dan mengalami kelaparan (*worker starvation*).
  - Akibatnya, permintaan navigasi HTTP untuk halaman baru yang diklik pengguna tertahan di antrean sistem operasi (*network queue*), menyebabkan persepsi keterlambatan yang parah (delay 15–25 detik).
  - Dengan menonaktifkan skrip beacon tersebut, worker PHP langsung memproses transisi halaman seketika dalam waktu **20 ms – 70 ms** tanpa antrean.


