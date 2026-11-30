<?php

namespace App\Services\Ai;

use App\Models\Enrollment;
use App\Models\ReportDraft;
use App\Models\ReportPublication;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Models\StudentActivity;
use App\Models\StudentAttendance;
use App\Models\StudentExtracurricular;
use App\Models\StudentSubjectResult;
use App\Models\SubjectAssignment;

class AiDataContextService
{
    /**
     * Membangun data context live untuk Wali Murid.
     * Hanya menggunakan data rapor resmi yang telah diterbitkan (ReportPublication).
     *
     * @return array{
     *     has_data: bool,
     *     student_name: string,
     *     period: string,
     *     source: string,
     *     prompt_text: string,
     *     snapshot: ?array<string, mixed>
     * }
     */
    public function buildWaliContext(Student $student, ?Semester $semester = null): array
    {
        $publications = ReportPublication::query()
            ->where('student_id', $student->id)
            ->whereNotNull('published_at')
            ->with(['semester.academicYear'])
            ->orderByDesc('published_at')
            ->get();

        $currentPublication = null;
        if ($semester) {
            $currentPublication = $publications->firstWhere('semester_id', $semester->id);
        }

        if (! $currentPublication) {
            $currentPublication = $publications->first();
        }

        $periodLabel = $currentPublication
            ? trim(($currentPublication->semester?->name ?? 'Semester').' '.($currentPublication->semester?->academicYear?->name ?? ''))
            : ($semester ? trim($semester->name.' '.($semester->academicYear?->name ?? '')) : 'Semester Aktif');

        if (! $currentPublication) {
            return [
                'has_data' => false,
                'student_name' => $student->name,
                'period' => $periodLabel,
                'source' => 'Data RAPORTKU',
                'prompt_text' => "DATA SISWA:\n- Nama: {$student->name}\n- NIS: {$student->nis}\n- Status: Belum ada rapor resmi yang diterbitkan untuk siswa ini pada semester yang dipilih.\n- Keterangan: Data tersebut belum tersedia pada RAPORTKU sehingga belum dapat dianalisis.",
                'snapshot' => null,
            ];
        }

        $snapshot = is_array($currentPublication->snapshot) ? $currentPublication->snapshot : [];
        $enrollment = $snapshot['enrollment'] ?? [];
        $academics = collect($snapshot['academics'] ?? []);
        $attendance = $snapshot['attendance'] ?? [];
        $attitudes = collect($snapshot['attitudes'] ?? []);
        $attitudeSummary = $snapshot['attitude_summary'] ?? null;
        $activities = collect($snapshot['activities'] ?? []);
        $extracurriculars = collect($snapshot['extracurriculars'] ?? []);
        $achievements = collect($snapshot['achievements'] ?? []);
        $homeroomNote = $snapshot['homeroom_note'] ?? [];

        $className = $enrollment['class_name'] ?? 'Kelas Siswa';
        $publishedAtFormatted = $currentPublication->published_at?->translatedFormat('d F Y') ?? 'Sudah Terbit';

        // Perhitungan nilai akademik
        $validScores = $academics->filter(fn ($item): bool => isset($item['final_score']) && is_numeric($item['final_score']));
        $averageScore = $validScores->isNotEmpty() ? round($validScores->avg('final_score'), 1) : null;
        $highestSubject = $validScores->sortByDesc('final_score')->first();
        $lowestSubject = $validScores->sortBy('final_score')->first();

        // Perbandingan antarsemester
        $previousPublication = $publications->where('id', '!=', $currentPublication->id)->first();
        $comparisonText = 'Tidak ada data semester sebelumnya untuk dibandingkan.';

        if ($previousPublication && is_array($previousPublication->snapshot)) {
            $prevSnapshot = $previousPublication->snapshot;
            $prevEnrollment = $prevSnapshot['enrollment'] ?? [];
            $prevSemesterLabel = trim(($prevEnrollment['semester'] ?? $previousPublication->semester?->name ?? '').' '.($prevEnrollment['academic_year'] ?? $previousPublication->semester?->academicYear?->name ?? ''));
            $prevAcademics = collect($prevSnapshot['academics'] ?? []);
            $prevValid = $prevAcademics->filter(fn ($item): bool => isset($item['final_score']) && is_numeric($item['final_score']));
            $prevAverage = $prevValid->isNotEmpty() ? round($prevValid->avg('final_score'), 1) : null;

            if ($averageScore !== null && $prevAverage !== null) {
                $diff = round($averageScore - $prevAverage, 1);
                $diffText = $diff >= 0 ? "meningkat {$diff} poin (dari {$prevAverage} menjadi {$averageScore})" : 'mengalami penurunan '.abs($diff)." poin (dari {$prevAverage} menjadi {$averageScore})";
                $comparisonText = "Dibandingkan dengan {$prevSemesterLabel}: Rata-rata nilai {$diffText}.";
            }
        }

        // Susun teks prompt
        $lines = [];
        $lines[] = 'DATA RESMI RAPOR SISWA (RAPORTKU):';
        $lines[] = "- Nama Siswa: {$student->name}";
        $lines[] = "- NIS: {$student->nis}";
        $lines[] = "- Kelas: {$className}";
        $lines[] = "- Semester / Periode: {$periodLabel}";
        $lines[] = "- Status Rapor: Resmi Diterbitkan pada {$publishedAtFormatted}";
        $lines[] = '';

        $lines[] = '1. NILAI AKADEMIK & MATA PELAJARAN:';
        if ($academics->isNotEmpty()) {
            if ($averageScore !== null) {
                $lines[] = "  * Rata-rata Nilai: {$averageScore}";
            }
            if ($highestSubject) {
                $lines[] = "  * Mata Pelajaran Terbaik (Tertinggi): {$highestSubject['subject']} ({$highestSubject['final_score']})";
            }
            if ($lowestSubject) {
                $lines[] = "  * Mata Pelajaran Perlu Dikembangkan (Terendah): {$lowestSubject['subject']} ({$lowestSubject['final_score']})";
            }
            $lines[] = '  * Rincian Capaian Mata Pelajaran:';
            foreach ($academics as $acad) {
                $subj = $acad['subject'] ?? '-';
                $score = $acad['final_score'] ?? 'Belum ada';
                $desc = ! empty($acad['description']) ? " - Capaian: {$acad['description']}" : '';
                $lines[] = "    - {$subj}: {$score}{$desc}";
            }
        } else {
            $lines[] = '  * Data nilai akademik belum tercantum.';
        }
        $lines[] = '';

        $lines[] = '2. TINGKAT KEHADIRAN:';
        if (! empty($attendance)) {
            $hadir = $attendance['hadir'] ?? 0;
            $sakit = $attendance['sakit'] ?? 0;
            $izin = $attendance['izin'] ?? 0;
            $alpa = $attendance['alpa'] ?? 0;
            $total = $attendance['total'] ?? ($hadir + $sakit + $izin + $alpa);
            $lines[] = "  * Hadir: {$hadir} hari, Sakit: {$sakit} hari, Izin: {$izin} hari, Alpa (Tanpa Keterangan): {$alpa} hari (Total: {$total} hari)";
        } else {
            $lines[] = '  * Data kehadiran belum tercantum.';
        }
        $lines[] = '';

        $lines[] = '3. SIKAP DAN PERILAKU:';
        if ($attitudes->isNotEmpty() || $attitudeSummary) {
            foreach ($attitudes as $att) {
                $aspect = $att['aspect'] ?? 'Aspek';
                $rating = $att['rating'] ?? '-';
                $notes = ! empty($att['notes']) ? " ({$att['notes']})" : '';
                $lines[] = "  * {$aspect}: Predikat {$rating}{$notes}";
            }
            if ($attitudeSummary) {
                $lines[] = "  * Catatan Umum Sikap: {$attitudeSummary}";
            }
        } else {
            $lines[] = '  * Data sikap belum tercantum.';
        }
        $lines[] = '';

        $lines[] = '4. KEGIATAN & KEAKTIFAN SISWA:';
        if ($activities->isNotEmpty()) {
            foreach ($activities as $act) {
                $aspek = $act['aspect'] ?? '-';
                $desk = $act['description'] ?? '-';
                $notes = ! empty($act['teacher_notes']) ? " - Catatan: {$act['teacher_notes']}" : '';
                $lines[] = "  * [{$aspek}] {$desk}{$notes}";
            }
        } else {
            $lines[] = '  * Belum ada catatan keaktifan khusus.';
        }
        $lines[] = '';

        $lines[] = '5. EKSTRAKURIKULER:';
        if ($extracurriculars->isNotEmpty()) {
            foreach ($extracurriculars as $ekskul) {
                $nama = $ekskul['name'] ?? '-';
                $pred = $ekskul['predicate'] ?? '-';
                $desc = ! empty($ekskul['description']) ? " - {$ekskul['description']}" : '';
                $lines[] = "  * {$nama}: Predikat {$pred}{$desc}";
            }
        } else {
            $lines[] = '  * Belum ada catatan kegiatan ekstrakurikuler.';
        }
        $lines[] = '';

        $lines[] = '6. PRESTASI SISWA:';
        if ($achievements->isNotEmpty()) {
            foreach ($achievements as $ach) {
                $nama = $ach['achievement_name'] ?? '-';
                $tingkat = $ach['level'] ?? '-';
                $peringkat = $ach['rank'] ?? '-';
                $lines[] = "  * {$nama} (Tingkat: {$tingkat}, Peringkat: {$peringkat})";
            }
        } else {
            $lines[] = '  * Belum ada catatan prestasi pada periode ini.';
        }
        $lines[] = '';

        $lines[] = '7. CATATAN WALI KELAS:';
        if (! empty($homeroomNote)) {
            if (! empty($homeroomNote['academic_progress'])) {
                $lines[] = "  * Perkembangan Akademik: {$homeroomNote['academic_progress']}";
            }
            if (! empty($homeroomNote['attitude_behavior'])) {
                $lines[] = "  * Sikap & Perilaku: {$homeroomNote['attitude_behavior']}";
            }
            if (! empty($homeroomNote['discipline'])) {
                $lines[] = "  * Kedisiplinan: {$homeroomNote['discipline']}";
            }
            if (! empty($homeroomNote['student_potential'])) {
                $lines[] = "  * Potensi Siswa: {$homeroomNote['student_potential']}";
            }
            if (! empty($homeroomNote['areas_for_improvement'])) {
                $lines[] = "  * Hal yang Perlu Dikembangkan: {$homeroomNote['areas_for_improvement']}";
            }
            if (! empty($homeroomNote['parent_advice'])) {
                $lines[] = "  * Saran untuk Orang Tua: {$homeroomNote['parent_advice']}";
            }
        } else {
            $lines[] = '  * Belum ada catatan khusus dari wali kelas.';
        }
        $lines[] = '';

        $lines[] = '8. PERBANDINGAN PERKEMBANGAN ANTARSEMESTER:';
        $lines[] = "  * {$comparisonText}";

        return [
            'has_data' => true,
            'student_name' => $student->name,
            'period' => $periodLabel,
            'source' => 'Data RAPORTKU',
            'prompt_text' => implode("\n", $lines),
            'snapshot' => $snapshot,
        ];
    }

    /**
     * Membangun data context live untuk Administrator Madrasah.
     * Mengambil ringkasan data akademik dan non-akademik kelas/sekolah dari database.
     *
     * @return array{
     *     has_data: bool,
     *     period: string,
     *     source: string,
     *     prompt_text: string,
     *     summary: array<string, mixed>
     * }
     */
    public function buildAdminContext(?int $schoolClassId = null, ?int $semesterId = null, ?int $studentId = null): array
    {
        $targetSemester = $semesterId
            ? Semester::query()->with('academicYear')->find($semesterId)
            : Semester::query()->where('is_active', true)->with('academicYear')->first();

        if (! $targetSemester) {
            $targetSemester = Semester::query()->with('academicYear')->latest('id')->first();
        }

        $periodLabel = $targetSemester
            ? trim($targetSemester->name.' '.($targetSemester->academicYear?->name ?? ''))
            : 'Seluruh Periode';

        $targetClass = $schoolClassId ? SchoolClass::query()->find($schoolClassId) : null;
        $targetStudent = $studentId ? Student::query()->find($studentId) : null;

        // Query Enrollments
        $enrollmentQuery = Enrollment::query();
        if ($targetSemester) {
            $enrollmentQuery->where('semester_id', $targetSemester->id);
        }
        if ($targetClass) {
            $enrollmentQuery->where('school_class_id', $targetClass->id);
        }
        if ($targetStudent) {
            $enrollmentQuery->where('student_id', $targetStudent->id);
        }

        $studentIds = (clone $enrollmentQuery)->pluck('student_id')->unique();
        $totalStudents = $studentIds->count();

        // Kelas yang masuk cakupan
        $classes = $targetClass
            ? collect([$targetClass])
            : SchoolClass::query()->whereHas('enrollments', fn ($q) => $targetSemester ? $q->where('semester_id', $targetSemester->id) : $q)->get();

        // 1. Rekap Nilai Akademik
        $subjectAssignmentsQuery = SubjectAssignment::query()->with('subject');
        if ($targetSemester) {
            $subjectAssignmentsQuery->where('semester_id', $targetSemester->id);
        }
        if ($targetClass) {
            $subjectAssignmentsQuery->where('school_class_id', $targetClass->id);
        }
        $assignments = $subjectAssignmentsQuery->get();

        $resultsQuery = StudentSubjectResult::query()->whereIn('student_id', $studentIds);
        if ($assignments->isNotEmpty()) {
            $resultsQuery->whereIn('subject_assignment_id', $assignments->pluck('id'));
        }
        $results = $resultsQuery->get();

        $subjectStats = [];
        foreach ($assignments as $assignment) {
            $subjName = $assignment->subject->name ?? 'Mapel';
            $scores = $results->where('subject_assignment_id', $assignment->id)->pluck('final_score')->filter(fn ($s) => is_numeric($s));
            if ($scores->isNotEmpty()) {
                $avg = round($scores->avg(), 1);
                $subjectStats[$subjName] = [
                    'avg' => $avg,
                    'count' => $scores->count(),
                    'highest' => $scores->max(),
                    'lowest' => $scores->min(),
                ];
            }
        }

        uasort($subjectStats, fn ($a, $b) => $b['avg'] <=> $a['avg']);
        $highestSubject = ! empty($subjectStats) ? array_key_first($subjectStats).' (Rata-rata: '.current($subjectStats)['avg'].')' : 'Belum ada data';
        $lowestSubject = ! empty($subjectStats) ? array_key_last($subjectStats).' (Rata-rata: '.end($subjectStats)['avg'].')' : 'Belum ada data';

        // 2. Rekap Kehadiran
        $attendanceQuery = StudentAttendance::query()->whereIn('student_id', $studentIds);
        if ($targetSemester) {
            $attendanceQuery->where('semester_id', $targetSemester->id);
        }
        if ($targetClass) {
            $attendanceQuery->where('school_class_id', $targetClass->id);
        }
        $attendances = $attendanceQuery->get();

        $hadirCount = $attendances->where('status', 'Hadir')->count();
        $sakitCount = $attendances->where('status', 'Sakit')->count();
        $izinCount = $attendances->where('status', 'Izin')->count();
        $alpaCount = $attendances->where('status', 'Alpa')->count();
        $totalAttendance = $attendances->count();
        $attendanceRate = $totalAttendance > 0 ? round(($hadirCount / $totalAttendance) * 100, 1).'%' : '0%';

        // Siswa yang perlu perhatian (misal: Alpa >= 3 atau Sakit/Izin tinggi atau nilai terendah)
        $studentsNeedingAttention = [];
        $studentsByAlpa = $attendances->where('status', 'Alpa')->groupBy('student_id');
        foreach ($studentsByAlpa as $sId => $records) {
            if ($records->count() >= 2) {
                $sName = Student::query()->where('id', $sId)->value('name');
                if ($sName) {
                    $studentsNeedingAttention[] = "{$sName}: tercatat {$records->count()} hari alpa (tanpa keterangan)";
                }
            }
        }

        // Siswa dengan nilai perlu bimbingan
        $studentAvgScores = $results->groupBy('student_id')->map(fn ($items) => round($items->avg('final_score'), 1));
        $lowestScoringStudents = $studentAvgScores->sort()->take(3);
        foreach ($lowestScoringStudents as $sId => $avg) {
            if ($avg < 70) {
                $sName = Student::query()->where('id', $sId)->value('name');
                if ($sName && ! in_array("{$sName}: rata-rata nilai akademik {$avg}", $studentsNeedingAttention, true)) {
                    $studentsNeedingAttention[] = "{$sName}: rata-rata nilai akademik {$avg} (perlu pendampingan belajar)";
                }
            }
        }

        // 3. Status Rapor Terbit
        $publicationQuery = ReportPublication::query()->whereIn('student_id', $studentIds);
        if ($targetSemester) {
            $publicationQuery->where('semester_id', $targetSemester->id);
        }
        $publishedCount = $publicationQuery->count();

        $draftQuery = ReportDraft::query()->whereIn('student_id', $studentIds);
        if ($targetSemester) {
            $draftQuery->where('semester_id', $targetSemester->id);
        }
        $draftCount = $draftQuery->count();

        // 4. Rekap Ekstrakurikuler, Prestasi, Kegiatan
        $ekskulQuery = StudentExtracurricular::query()->whereIn('student_id', $studentIds)->with('extracurricular');
        if ($targetSemester) {
            $ekskulQuery->where('semester_id', $targetSemester->id);
        }
        $ekskuls = $ekskulQuery->get();
        $topEkskul = $ekskuls->groupBy(fn ($e) => $e->extracurricular->name ?? 'Lainnya')
            ->map(fn ($group) => $group->count())
            ->sortDesc()
            ->take(3);

        $achievementQuery = StudentAchievement::query()->whereIn('student_id', $studentIds);
        if ($targetSemester) {
            $achievementQuery->where('semester_id', $targetSemester->id);
        }
        $totalAchievements = $achievementQuery->count();
        $sampleAchievements = $achievementQuery->latest()->take(5)->pluck('achievement_name');

        $activitiesQuery = StudentActivity::query()->whereIn('student_id', $studentIds);
        if ($targetSemester) {
            $activitiesQuery->where('semester_id', $targetSemester->id);
        }
        $totalActivities = $activitiesQuery->count();

        // Format prompt text
        $lines = [];
        $lines[] = 'RINGKASAN DATA OPERASIONAL RAPORTKU UNTUK ADMINISTRATOR:';
        $lines[] = "- Periode / Semester: {$periodLabel}";
        $lines[] = '- Lingkup Kelas: '.($targetClass ? $targetClass->display_name : 'Seluruh Kelas Madrasah');
        if ($targetStudent) {
            $lines[] = "- Fokus Siswa: {$targetStudent->name} (NIS: {$targetStudent->nis})";
        }
        $lines[] = "- Jumlah Siswa Terdaftar: {$totalStudents} siswa";
        $lines[] = '';

        $lines[] = '1. STATISTIK AKADEMIK:';
        $lines[] = "  * Mata Pelajaran Rata-rata Tertinggi: {$highestSubject}";
        $lines[] = "  * Mata Pelajaran Rata-rata Terendah: {$lowestSubject}";
        if (! empty($subjectStats)) {
            $lines[] = '  * Ringkasan Nilai per Mata Pelajaran:';
            foreach (array_slice($subjectStats, 0, 8, true) as $subj => $data) {
                $lines[] = "    - {$subj}: Rata-rata {$data['avg']} (Tertinggi: {$data['highest']}, Terendah: {$data['lowest']}, Dinilai: {$data['count']} siswa)";
            }
        } else {
            $lines[] = '  * Belum ada data nilai akademik yang diinput untuk lingkup ini.';
        }
        $lines[] = '';

        $lines[] = '2. REKAPITULASI KEHADIRAN:';
        $lines[] = "  * Tingkat Kehadiran Keseluruhan: {$attendanceRate}";
        $lines[] = "  * Total Hari Hadir: {$hadirCount}, Sakit: {$sakitCount}, Izin: {$izinCount}, Alpa: {$alpaCount} (Total log: {$totalAttendance})";
        $lines[] = '';

        $lines[] = '3. INDIKATOR SISWA MEMERLUKAN PERHATIAN (BERDASARKAN DATA, BUKAN DIAGNOSIS):';
        if (! empty($studentsNeedingAttention)) {
            foreach (array_slice($studentsNeedingAttention, 0, 8) as $item) {
                $lines[] = "  * {$item}";
            }
        } else {
            $lines[] = '  * Tidak ada indikasi keterlambatan atau catatan absensi mencolok.';
        }
        $lines[] = '';

        $lines[] = '4. STATUS PENERBITAN RAPOR:';
        $lines[] = "  * Rapor Resmi Diterbitkan: {$publishedCount} dari {$totalStudents} siswa";
        $lines[] = "  * Draf Rapor Dibuat: {$draftCount} siswa";
        $lines[] = '';

        $lines[] = '5. REKAP NON-AKADEMIK:';
        $lines[] = "  * Prestasi Siswa: {$totalAchievements} prestasi tercatat";
        if ($sampleAchievements->isNotEmpty()) {
            $lines[] = '    - Contoh prestasi: '.$sampleAchievements->implode(', ');
        }
        $lines[] = "  * Ekstrakurikuler: {$ekskuls->count()} partisipasi siswa";
        if ($topEkskul->isNotEmpty()) {
            $topEkskulStr = $topEkskul->map(fn ($cnt, $name) => "{$name} ({$cnt} siswa)")->implode(', ');
            $lines[] = "    - Ekstrakurikuler terpopuler: {$topEkskulStr}";
        }
        $lines[] = "  * Kegiatan Siswa: {$totalActivities} catatan kegiatan pembelajaran tercatat";
        $lines[] = '';

        $lines[] = '6. PANDUAN OPERASIONAL SISTEM RAPORTKU (FAQ & WORKFLOW):';
        $lines[] = '  * Alur Penerbitan Rapor: Input Nilai Akademik & Non-akademik -> Menu Pengelolaan Rapor -> Pilih Siswa -> Klik "Perbarui Draf" -> Cek Kelengkapan Indikator -> Klik "Terbitkan Rapor" -> Unduh PDF.';
        $lines[] = '  * Penambahan / Edit Data Siswa: Menu Data Siswa -> Tambah / Edit Siswa -> Lengkapi NIS, nama, tanggal lahir, kelas -> Simpan.';
        $lines[] = '  * Pencadangan Data: Menu Pencadangan Sistem -> Buat Cadangan Database / Rapor -> Unduh berkas ZIP.';
        $lines[] = '  * Akun Wali Murid: Menu Akun Wali & Anak -> Tambah Wali -> Hubungkan Siswa dengan Wali.';

        $summary = [
            'total_students' => $totalStudents,
            'attendance_rate' => $attendanceRate,
            'published_reports' => $publishedCount,
            'highest_subject' => $highestSubject,
            'lowest_subject' => $lowestSubject,
            'attention_count' => count($studentsNeedingAttention),
        ];

        return [
            'has_data' => true,
            'period' => $periodLabel,
            'source' => 'Data RAPORTKU',
            'prompt_text' => implode("\n", $lines),
            'summary' => $summary,
        ];
    }
}
