# Dokumentasi Fitur Asisten AI RAPORTKU (Madrasah Ibtidaiyah)

Fitur **Asisten AI RAPORTKU** mengintegrasikan kecerdasan buatan langsung dengan data resmi Madrasah Ibtidaiyah (MI) yang tersimpan di database. Sistem melayani dua peran dengan tanggung jawab yang terpisah secara tegas:
1. **Wali Murid:** Bertanya secara mandiri dan menerima jawaban otomatis mengenai perkembangan akademik ananda berdasarkan buku rapor resmi yang telah terbit (`/wali/chatbot`).
2. **Administrator Madrasah:** Memantau aktivitas percakapan AI, sumber data yang digunakan, waktu respons, log error, dan status operasional sistem tanpa perlu menjawab pesan wali secara manual (`/admin/asisten-ai`).

---

## 1. Konfigurasi Environment Variable

Fitur AI dikontrol melalui file `.env`. Jangan pernah melakukan *hardcode* terhadap kunci API.

```env
# Status aktivasi fitur AI (true / false)
AI_CHAT_ENABLED=false

# Provider AI yang digunakan (default: openai)
AI_PROVIDER=openai

# API Key penyedia AI (OpenAI atau gateway OpenAI-compatible)
AI_API_KEY=sk-proj-xxxxxxxxxxxxxxxxxxxxxxxx

# Nama model yang digunakan
AI_MODEL=gpt-4o-mini

# Base URL endpoint (OpenAI resmi atau gateway mandiri)
AI_BASE_URL=https://api.openai.com/v1

# Batas maksimum token pada jawaban
AI_MAX_TOKENS=1200

# Tingkat suhu model (disarankan 0.2 untuk jawaban faktual)
AI_TEMPERATURE=0.2

# Waktu tunggu maksimum koneksi (detik)
AI_TIMEOUT=30

# Batas laju pertanyaan per menit per akun wali
AI_RATE_LIMIT_PER_MINUTE=10
```

---

## 2. Struktur Layanan Terpusat (Architecture Services)

Fitur AI disusun dengan pemisahan tanggung jawab yang modular dan teruji:

| Service | Deskripsi |
|---|---|
| **`AiDataContextService`** | Mengambil data terbaru secara *live* dari database RAPORTKU (siswa, kelas, semester, nilai akademik, kehadiran, sikap, kegiatan, ekstrakurikuler, prestasi, catatan wali kelas, status rapor terbit). |
| **`GuardianAiContextService`** | Membentuk konteks ringkas data rapor resmi yang telah diterbitkan untuk siswa yang dipilih oleh wali murid. |
| **`AdminAiMonitoringService`** | Mengelola metrik operasional AI (pertanyaan per hari, error count, no-data count, waktu respons), menyajikan daftar log percakapan terfilter, dan mengelola catatan internal admin. |
| **`AiConversationLogger`** | Menyimpan sesi percakapan dan pesan tanya jawab ke tabel `ai_conversations` dan `ai_messages` tanpa menyimpan data sensitif atau kunci API. |
| **`AiAuthorizationService`** | Memastikan wali murid hanya dapat mengakses data anak yang terhubung, dan hanya admin yang dapat mengakses dasbor monitoring. |
| **`AiChatService`** | Layanan utama yang mengorkestrasi validasi otorisasi, pengambilan konteks, pemanggilan provider AI, pencatatan log, dan penanganan kegagalan secara aman. |
| **`AiProviderInterface`** | Kontrak interface untuk penyedia layanan AI. |
| **`OpenAiCompatibleProvider`** | Implementasi klien HTTP OpenAI-compatible dengan timeout eksplisit dan proteksi rahasia. |

---

## 3. Skema Basis Data Log Percakapan

Dua tabel database digunakan untuk mencatat riwayat dan audit pemantauan:

### A. Tabel `ai_conversations`
- `id` (bigint, primary key)
- `user_id` (foreign key ke `users`)
- `role` (string: `wali` / `admin`)
- `student_id` (nullable foreign key ke `students`)
- `semester_id` (nullable foreign key ke `semesters`)
- `provider` (string: `openai`)
- `model` (string: `gpt-4o-mini`)
- `status` (string: `completed`, `error`, `no_data`, dll.)
- `notes` (text nullable: catatan telaah internal admin)
- `created_at`, `updated_at`

### B. Tabel `ai_messages`
- `id` (bigint, primary key)
- `ai_conversation_id` (foreign key ke `ai_conversations`)
- `sender_type` (string: `wali`, `user`)
- `message` (text: pertanyaan wali)
- `answer` (text: jawaban otomatis AI)
- `context_summary` (text nullable: ringkasan sumber data yang dipakai)
- `source_period` (string nullable: periode semester data rapor)
- `response_time_ms` (integer nullable: durasi eksekusi dalam milidetik)
- `error_code` (string nullable: kode kendala jika ada)
- `created_at`, `updated_at`

---

## 4. Perbedaan Akses Wali Murid dan Administrator

| Kriteria | Wali Murid (`/wali/chatbot`) | Administrator (`/admin/asisten-ai`) |
|---|---|---|
| **Tujuan** | Bertanya dan menerima jawaban otomatis mengenai ananda | Memantau seluruh percakapan, log error, dan sumber data |
| **Peran Pengguna** | Konsumen informasi rapor ananda | Pengawas operasional dan audit kepatuhan |
| **Otorisasi Server** | Divalidasi melalui tabel relasi `guardian_students` | Dilindungi middleware `role:admin` |
| **Akses Data** | **Hanya buku rapor resmi yang telah terbit** | Ringkasan percakapan, metrik sistem, dan status AI |
| **Pilihan Filter** | Pilihan anak & pilihan semester | Filter tanggal, kelas, semester, siswa, dan pencarian teks |
| **Tindakan Admin** | Bertanya langsung ke AI | Meninjau log, menambah catatan internal, menghapus log |

---

## 5. Rute dan Endpoint API

```php
// Portal Wali Murid
GET  /wali/chatbot              // Halaman percakapan AI ananda
POST /wali/chatbot/message      // Kirim pertanyaan (rate limit: 10/menit)

// Portal Administrator
GET    /admin/asisten-ai                                 // Dasbor pemantauan AI
GET    /admin/asisten-ai/conversations                   // API log percakapan terfilter
GET    /admin/asisten-ai/conversations/{conversation}     // Detail percakapan lengkap
POST   /admin/asisten-ai/conversations/{conversation}/note // Simpan catatan internal admin
DELETE /admin/asisten-ai/conversations/{conversation}     // Hapus log percakapan (kebijakan privasi)
```

### Format Respon Wali Murid:
```json
{
  "success": true,
  "answer": "Berdasarkan data rapor resmi Semester Ganjil 2024/2025, capaian nilai akademik ananda Muhammad Al-Fatih...",
  "student": "Muhammad Al-Fatih",
  "period": "Semester Ganjil 2024/2025",
  "source": "Rapor terbit",
  "disclaimer": "Jawaban AI berdasarkan data RAPORTKU dan dapat dikonsultasikan dengan wali kelas."
}
```

---

## 6. Standar Jawaban dan Penanganan Kendala

Sistem menerapkan aturan respon baku untuk menjaga akurasi dan stabilitas tanpa memicu *HTTP 500*:

1. **Rapor Belum Diterbitkan:**
   > *“Rapor untuk periode ini belum diterbitkan, sehingga data belum dapat dianalisis.”*
2. **Data Tertentu Tidak Tersedia:**
   > *“Data tersebut belum tersedia di RAPORTKU sehingga belum dapat dianalisis.”*
3. **Fitur AI Belum Aktif / API Key Kosong:**
   > *“Fitur AI belum dikonfigurasi oleh administrator.”*
4. **Provider Error atau Timeout:**
   > *“Layanan AI sedang tidak tersedia. Silakan coba lagi atau hubungi wali kelas.”*
5. **System Instructions AI:**
   > *“Kamu adalah Asisten RAPORTKU untuk Madrasah Ibtidaiyah. Jawablah hanya berdasarkan data resmi yang diberikan dari sistem RAPORTKU. Jangan mengarang data. Jangan mendiagnosis kondisi kesehatan atau psikologis anak. Jangan membandingkan siswa dengan siswa lain. Gunakan bahasa Indonesia yang sopan, objektif, mendukung perkembangan anak, dan mudah dipahami wali murid. Jika data tidak tersedia, katakan bahwa data belum tersedia. Semua kesimpulan harus menyebutkan periode semester yang digunakan. Jawaban AI tidak menggantikan konsultasi dengan wali kelas.”*

---

## 7. Panduan Pengujian

### Cara Menguji Sebagai Wali Murid:
1. Masuk ke aplikasi dengan akun wali murid (misal: `wali@example.com`).
2. Buka menu **"🤖 Asisten RAPORTKU"** di sidebar atau akses `/wali/chatbot`.
3. Pilih ananda dan semester yang ingin ditanyakan.
4. Klik tombol pertanyaan cepat (misal: *"Bagaimana perkembangan akademik anak saya?"*) atau ketik pertanyaan langsung.
5. Jawaban otomatis akan muncul dan riwayat percakapan tersimpan otomatis di database.

### Cara Memantau Sebagai Administrator:
1. Masuk ke aplikasi dengan akun admin (misal: `admin@example.com`).
2. Buka menu **"🤖 Asisten AI"** di sidebar atau akses `/admin/asisten-ai`.
3. Pantau kartu statistik: status layanan, pertanyaan hari ini, waktu respons rata-rata, pertanyaan tanpa data, dan log error.
4. Gunakan bilah filter kelas, semester, atau pencarian kata kunci untuk menelusuri percakapan.
5. Klik **"Detail"** pada salah satu percakapan untuk melihat dialog utuh, waktu respon per pesan, dan menambahkan catatan internal admin.
