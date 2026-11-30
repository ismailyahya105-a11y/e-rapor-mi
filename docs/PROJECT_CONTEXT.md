# Project Context — RAPORTKU (Sistem E-Rapor Madrasah Ibtidaiyah)

## 1. Visi & Tujuan Proyek

**RAPORTKU** adalah sistem informasi manajemen rapor digital dan penilaian terpadu yang dirancang khusus untuk memenuhi standar pendidikan madrasah di bawah naungan **Kementerian Agama Republik Indonesia (Kemenag)**, khususnya jenjang **Madrasah Ibtidaiyah (MI)**.

Tujuan utama pengembangan RAPORTKU:
1. **Digitalisasi Penilaian Holistik**: Mengintegrasikan penilaian akademik berbasis capaian pembelajaran (CP) dengan penilaian karakter nonakademik khas madrasah (adab, ibadah, akhlak karimah, dan keaktifan santri).
2. **Efisiensi Kerja Pendidik**: Mengurangi beban administratif guru dan wali kelas melalui antarmuka penilaian massal yang intuitif, perhitungan bobot otomatis, serta generator deskripsi otomatis.
3. **Transparansi & Keterlibatan Wali Murid**: Menyediakan portal wali murid yang aman dan terisolasi untuk memantau capaian belajar anak secara berkala tanpa risiko kebocoran data siswa lain.
4. **Asistensi Cerdas Berbasis AI**: Menghadirkan asisten kecerdasan buatan (*AI Chatbot*) yang mampu menjawab pertanyaan wali murid berdasarkan konteks data resmi rapor santri yang telah terbit.

---

## 2. Latar Belakang & Kebutuhan Madrasah Ibtidaiyah

Sistem rapor konvensional di tingkat MI sering menghadapi kendala:
- Format penilaian yang rumit antara mata pelajaran umum dan rumpun Pendidikan Agama Islam (PAI: Al-Qur'an Hadis, Akidah Akhlak, Fikih, SKI, dan Bahasa Arab).
- Penilaian nonakademik (sikap spiritual & sosial, catatan keaktifan, ekstrakurikuler, dan presensi) yang tercecer dalam lembaran kertas atau file spreadsheet terpisah.
- Kesulitan wali murid dalam memahami catatan narasi perkembangan belajar santri secara cepat dan interaktif.

RAPORTKU menjawab tantangan ini dengan platform web modern, ringan, berorientasi mobile-first, dan sepenuhnya berbasis standar kurikulum madrasah.

---

## 3. Sasaran Pengguna & Batasan Akses

| Peran Pengguna | Deskripsi Akses & Tanggung Jawab |
| :--- | :--- |
| **Administrator Madrasah** | Akses penuh (*Full Control*): manajemen tahun ajaran, semester aktif, rombongan belajar (rombel), data induk siswa, penugasan guru & mata pelajaran, monitoring log sistem, dan pengawasan asisten AI. |
| **Guru & Wali Kelas** | Konfigurasi komponen bobot nilai (formatif, sumatif materi, PAS/SAS), input nilai massal, pengisian aspek sikap (7 aspek), presensi, catatan observasi, evaluasi 6 dimensi wali kelas, dan penerbitan buku rapor digital. |
| **Wali Siswa / Orang Tua** | Portal khusus dengan isolasi data ketat (*strict tenant isolation*). Hanya dapat mengakses data santri yang terdaftar sebagai anak kandung/perwalian resminya, melihat riwayat rapor terbit, serta berkonsultasi via Asisten AI. |

---

## 4. Ruang Lingkup Sistem

1. **Manajemen Data Master Akademik**:
   - Pengelolaan Tahun Ajaran dan Semester aktif tunggal.
   - Kelas Rombel tingkat 1 s.d. 6.
   - Master Siswa (NIS dengan format teks menjaga *leading zero*, NISN opsional, biodata lengkap).
   - Penempatan Siswa (*Enrollment*) per semester dengan penyimpanan riwayat historis tanpa saling menimpa.
   - Master Mata Pelajaran (Kemenag & Muatan Lokal) dan penugasan per rombel.
2. **Sistem Penilaian Akademik**:
   - Komponen asesmen dinamis dengan validasi total bobot 100%.
   - Input nilai massal dengan perlakuan tegas: nilai kosong (`NULL`) tidak dihitung sebagai angka `0`.
   - Perhitungan otomatis Nilai Akhir (NA), predikat huruf (A/B/C/D), dan rekomendasi deskripsi capaian pembelajaran.
   - Rekapitulasi nilai kelas siap cetak dengan kartu statistik riil.
3. **Sistem Penilaian Nonakademik**:
   - Penilaian 7 Aspek Sikap (Kedisiplinan, Tanggung Jawab, Sopan Santun, Kejujuran, Kerja Sama, Kemandirian, Kepedulian).
   - Presensi harian massal dan rekap semester (Hadir, Sakit, Izin, Alpa) dengan pencegahan tanggal ganda.
   - Dokumentasi observasi keaktifan dan inisiatif belajar santri.
   - Manajemen ekstrakurikuler dan catatan prestasi kejuaraan santri.
   - Lembar evaluasi komprehensif 6 dimensi wali kelas.
   - Rekapitulasi nonakademik dan portofolio individual santri.
4. **Penerbitan & Publikasi Buku Rapor**:
   - Status penerbitan rapor (Draft, Review, Diterbitkan, Terkunci).
   - Tampilan cetak format resmi standar madrasah.
5. **Asisten AI Terintegrasi (Chatbot Wali & Admin Monitor)**:
   - Chatbot interaktif untuk wali santri dengan injeksi data kontekstual live (*live database context injection*).
   - Dashboard pemantauan aktivitas AI, audit token, latensi respons, dan log percakapan untuk admin.

---

## 5. Prinsip Desain & Integritas Data

- **Zero Falsification**: Sistem menolak angka tiruan atau data aspal; nilai yang belum diisi ditampilkan secara jujur sebagai *"Belum dinilai"* atau *"Belum tersedia"*, bukan angka `0`.
- **Isolasi Keamanan Ketat**: Akses portal wali divalidasi langsung di sisi server (Eloquent scope / policy), mencegah manipulasi ID di URL (*IDOR protection*).
- **High Performance & Lightweight**: Dibangun dengan Laravel 12 dan Tailwind CSS v4, berjalan sangat ringan tanpa overhead pustaka yang tidak perlu.
