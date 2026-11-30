# AI Work Rules — RAPORTKU (Sistem E-Rapor Madrasah Ibtidaiyah)

Dokumen ini adalah **Protokol Operasional Standar (SOP) Wajib** bagi setiap asisten/agen kecerdasan buatan (seperti Google Antigravity, Claude Code, Gemini CLI, Cursor, dll.) yang bekerja di repositori ini.

Aturan ini dibuat untuk memastikan integritas basis kode, transparansi riwayat kerja, dan otomatisasi sinkronisasi dokumentasi proyek.

---

## 1. Aturan Emas Otomatisasi Pembaruan Dokumentasi (Auto-Sync Rule)

Setiap agen AI yang menerima instruksi untuk memodifikasi kode, memperbaiki bug, menambah fitur, atau menjalankan migrasi pada proyek RAPORTKU **WAJIB** memperbarui dokumen-dokumen berikut sebelum mengakhiri sesi pengerjaan:

1. **`docs/CURRENT_STATE.md`**:
   - Perbarui tabel status kesehatan sistem, versi package, status modul yang baru saja dimodifikasi, dan daftar rute jika ada rute baru.
2. **`docs/SESSION_LOG.md`**:
   - Tambahkan entri sesi baru di paling atas daftar log sesi kerja dengan format:
     - Nomor & Judul Sesi
     - Tanggal & Waktu Pelaksanaan
     - Tujuan Sesi
     - Daftar Berkas yang Dibuat / Dimodifikasi
     - Hasil Eksekusi Pengujian (Pest & Pint)
3. **`docs/WORK_HISTORY.md`**:
   - Jika perubahan merupakan penyelesaian suatu fitur besar, tonggak pencapaian (*milestone*), atau tahapan baru, catat di tabel riwayat tahapan dan uraikan poin pencapaiannya.
4. **`docs/TECHNICAL_DECISIONS.md`**:
   - Jika agen mengambil keputusan arsitektur baru (misal: penambahan library, perubahan skema database mendasar, algoritma kalkulasi baru, atau pemilihan provider API), catat alasan dan rasionalnya di dokumen ini.

---

## 2. Prinsip Rekayasa Kode (Engineering Principles)

1. **Do Things the Laravel Way**:
   - Gunakan perintah `php artisan make:...` untuk membuat model, migrasi, controller, atau test baru.
   - Gunakan Eloquent relationships secara tepat dan cegah masalah *N+1 query* dengan eager loading (`with(...)`).
   - Gunakan Form Request untuk validasi data kompleks.
2. **Integritas Penilaian Madrasah (Zero Falsification)**:
   - Jangan pernah mengganti nilai yang kosong (`NULL`) dengan angka `0`. Nilai `0` adalah nilai gagal riil, sedangkan `NULL` adalah tanda belum dinilai.
   - Perhitungan bobot komponen asesmen akademik harus tervalidasi tepat 100%.
3. **Isolasi Keamanan Data Wali (Strict Tenant Isolation)**:
   - Setiap rute di area `/wali` wajib memvalidasi kepemilikan siswa terhadap akun wali yang sedang login. Jangan pernah mengizinkan akses ke siswa yang tidak berelasi di tabel `guardian_students`.
4. **Pencegahan Data Ganda Presensi**:
   - Selalu gunakan proteksi composite unique key `[student_id, date, semester_id]` dan logika `updateOrCreate` pada penyimpanan presensi harian siswa.

---

## 3. Protokol Verifikasi Wajib Sebelum Klaim Selesai

Setiap agen AI dilarang keras menyatakan tugas selesai sebelum menjalankan rantai pengujian berikut di terminal:

```bash
# 1. Jalankan unit & feature tests
php vendor/bin/pest

# 2. Format kode sesuai standar PSR-12 & Laravel
php vendor/bin/pint --format agent

# 3. Pastikan tidak ada kegagalan build frontend (jika memodifikasi Blade / CSS / JS)
npm run build
```

---

## 4. Pengelolaan Basis Data

- Selalu sertakan Model Factory yang realistis untuk setiap model baru.
- Jika skema tabel dimodifikasi, pastikan `MasterDataSeeder.php` dan `DemoWaliSeeder.php` tetap dapat dijalankan tanpa galat (`php artisan db:seed`).
- Gunakan transaksi database (`DB::transaction(...)`) untuk setiap operasi simpan massal (seperti penilaian kelas atau presensi rombel).
