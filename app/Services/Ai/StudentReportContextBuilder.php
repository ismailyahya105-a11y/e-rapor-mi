<?php

namespace App\Services\Ai;

use App\Models\ReportPublication;
use App\Models\Semester;
use App\Models\Student;

class StudentReportContextBuilder
{
    /**
     * Build structured context and prompt text from published report cards for a student.
     *
     * @return array{
     *     has_published_report: bool,
     *     student_name: string,
     *     active_semester: string,
     *     data_source: string,
     *     raw_context: array<string, mixed>,
     *     prompt_text: string
     * }
     */
    public function build(Student $student, ?Semester $semester = null): array
    {
        $publications = ReportPublication::query()
            ->where('student_id', $student->id)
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

        if (! $currentPublication) {
            return [
                'has_published_report' => false,
                'student_name' => $student->name,
                'active_semester' => $semester?->name ?? 'Belum ada semester aktif',
                'data_source' => 'Sistem RAPORTKU',
                'raw_context' => [
                    'student_name' => $student->name,
                    'status' => 'Belum ada rapor resmi yang diterbitkan.',
                ],
                'prompt_text' => "DATA SISWA:\n- Nama: {$student->name}\n- Status Rapor: Belum ada rapor resmi yang diterbitkan untuk siswa ini pada sistem RAPORTKU.\n- Data nilai akademik, kehadiran, sikap, kegiatan, ekstrakurikuler, prestasi, dan catatan wali kelas belum tersedia.",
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

        $semesterLabel = trim(($enrollment['semester'] ?? $currentPublication->semester?->name ?? '').' '.($enrollment['academic_year'] ?? $currentPublication->semester?->academicYear?->name ?? ''));
        $className = $enrollment['class_name'] ?? 'Kelas Siswa';

        // Academic calculations
        $validScores = $academics->filter(fn ($item): bool => isset($item['final_score']) && is_numeric($item['final_score']));
        $averageScore = $validScores->isNotEmpty() ? round($validScores->avg('final_score'), 1) : null;
        $highestSubject = $validScores->sortByDesc('final_score')->first();
        $lowestSubject = $validScores->sortBy('final_score')->first();

        // Previous semester comparison if available
        $previousPublication = $publications
            ->where('id', '!=', $currentPublication->id)
            ->first();

        $comparisonText = 'Tidak ada data semester sebelumnya untuk dibandingkan.';
        $comparisonData = null;

        if ($previousPublication && is_array($previousPublication->snapshot)) {
            $prevSnapshot = $previousPublication->snapshot;
            $prevEnrollment = $prevSnapshot['enrollment'] ?? [];
            $prevSemesterLabel = trim(($prevEnrollment['semester'] ?? $previousPublication->semester?->name ?? '').' '.($prevEnrollment['academic_year'] ?? $previousPublication->semester?->academicYear?->name ?? ''));
            $prevAcademics = collect($prevSnapshot['academics'] ?? []);
            $prevValid = $prevAcademics->filter(fn ($item): bool => isset($item['final_score']) && is_numeric($item['final_score']));
            $prevAverage = $prevValid->isNotEmpty() ? round($prevValid->avg('final_score'), 1) : null;

            $diffText = '';
            if ($averageScore !== null && $prevAverage !== null) {
                $diff = round($averageScore - $prevAverage, 1);
                $diffText = $diff >= 0 ? "meningkat {$diff} poin (dari {$prevAverage} menjadi {$averageScore})" : 'mengalami penurunan '.abs($diff)." poin (dari {$prevAverage} menjadi {$averageScore})";
            }

            $comparisonData = [
                'previous_semester' => $prevSemesterLabel,
                'previous_average' => $prevAverage,
                'difference' => $diffText,
            ];

            $comparisonText = "Dibandingkan dengan {$prevSemesterLabel}: Rata-rata nilai akademik {$diffText}.";
        }

        // Build raw context array (excluding sensitive data)
        $rawContext = [
            'student_name' => $student->name,
            'class_name' => $className,
            'semester' => $semesterLabel,
            'published_at' => $currentPublication->published_at?->translatedFormat('d F Y') ?? 'Sudah Terbit',
            'average_score' => $averageScore,
            'highest_subject' => $highestSubject ? ['subject' => $highestSubject['subject'], 'score' => $highestSubject['final_score']] : null,
            'lowest_subject' => $lowestSubject ? ['subject' => $lowestSubject['subject'], 'score' => $lowestSubject['final_score']] : null,
            'academics' => $academics->map(fn ($a): array => [
                'subject' => $a['subject'] ?? '',
                'score' => $a['final_score'] ?? null,
                'description' => $a['description'] ?? null,
            ])->all(),
            'attendance' => $attendance,
            'attitudes' => $attitudes->all(),
            'attitude_summary' => $attitudeSummary,
            'activities' => $activities->all(),
            'extracurriculars' => $extracurriculars->all(),
            'achievements' => $achievements->all(),
            'homeroom_note' => $homeroomNote,
            'semester_comparison' => $comparisonData,
        ];

        // Format prompt text clearly for the LLM
        $lines = [];
        $lines[] = 'DATA RESMI RAPOR SISWA (RAPORTKU):';
        $lines[] = "- Nama Siswa: {$student->name}";
        $lines[] = "- Kelas: {$className}";
        $lines[] = "- Semester / Periode: {$semesterLabel}";
        $lines[] = '- Status Dokumen: Rapor Resmi Sudah Terbit';
        $lines[] = '';

        // Nilai Akademik
        $lines[] = '1. NILAI AKADEMIK:';
        if ($academics->isNotEmpty()) {
            if ($averageScore !== null) {
                $lines[] = "  * Rata-rata Nilai: {$averageScore}";
            }
            if ($highestSubject) {
                $lines[] = "  * Mata Pelajaran Terbaik/Tertinggi: {$highestSubject['subject']} ({$highestSubject['final_score']})";
            }
            if ($lowestSubject) {
                $lines[] = "  * Mata Pelajaran Perlu Ditingkatkan/Terendah: {$lowestSubject['subject']} ({$lowestSubject['final_score']})";
            }
            $lines[] = '  * Rincian Mata Pelajaran:';
            foreach ($academics as $acad) {
                $subj = $acad['subject'] ?? '-';
                $score = $acad['final_score'] ?? 'Belum ada';
                $desc = ! empty($acad['description']) ? " - Capaian: {$acad['description']}" : '';
                $lines[] = "    - {$subj}: {$score}{$desc}";
            }
        } else {
            $lines[] = '  * Data nilai akademik belum tersedia pada rapor ini.';
        }
        $lines[] = '';

        // Kehadiran
        $lines[] = '2. KEHADIRAN SISWA:';
        if (! empty($attendance)) {
            $hadir = $attendance['hadir'] ?? 0;
            $sakit = $attendance['sakit'] ?? 0;
            $izin = $attendance['izin'] ?? 0;
            $alpa = $attendance['alpa'] ?? 0;
            $total = $attendance['total'] ?? ($hadir + $sakit + $izin + $alpa);
            $lines[] = "  * Hadir: {$hadir} hari";
            $lines[] = "  * Sakit: {$sakit} hari";
            $lines[] = "  * Izin: {$izin} hari";
            $lines[] = "  * Tanpa Keterangan (Alpa): {$alpa} hari";
            $lines[] = "  * Total Hari Efektif: {$total} hari";
        } else {
            $lines[] = '  * Data kehadiran belum tercatat pada rapor ini.';
        }
        $lines[] = '';

        // Sikap & Perilaku
        $lines[] = '3. SIKAP DAN PERILAKU:';
        if ($attitudes->isNotEmpty() || $attitudeSummary) {
            foreach ($attitudes as $att) {
                $aspect = $att['aspect'] ?? 'Aspek Sikap';
                $rating = $att['rating'] ?? '-';
                $notes = ! empty($att['notes']) ? " ({$att['notes']})" : '';
                $lines[] = "  * {$aspect}: Predikat {$rating}{$notes}";
            }
            if ($attitudeSummary) {
                $lines[] = "  * Catatan Umum Sikap: {$attitudeSummary}";
            }
        } else {
            $lines[] = '  * Data penilaian sikap belum tercatat pada rapor ini.';
        }
        $lines[] = '';

        // Ekstrakurikuler
        $lines[] = '4. EKSTRAKURIKULER:';
        if ($extracurriculars->isNotEmpty()) {
            foreach ($extracurriculars as $ekskul) {
                $nama = $ekskul['name'] ?? '-';
                $pred = $ekskul['predicate'] ?? '-';
                $desc = ! empty($ekskul['description']) ? " - {$ekskul['description']}" : '';
                $lines[] = "  * {$nama}: Predikat {$pred}{$desc}";
            }
        } else {
            $lines[] = '  * Siswa belum mengikuti kegiatan ekstrakurikuler atau data belum tersedia.';
        }
        $lines[] = '';

        // Prestasi
        $lines[] = '5. PRESTASI SISWA:';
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

        // Kegiatan Siswa
        $lines[] = '6. KEGIATAN & KEAKTIFAN SISWA:';
        if ($activities->isNotEmpty()) {
            foreach ($activities as $act) {
                $aspek = $act['aspect'] ?? '-';
                $desk = $act['description'] ?? '-';
                $notes = ! empty($act['teacher_notes']) ? " - Catatan: {$act['teacher_notes']}" : '';
                $lines[] = "  * [{$aspek}] {$desk}{$notes}";
            }
        } else {
            $lines[] = '  * Belum ada catatan keaktifan khusus pada periode ini.';
        }
        $lines[] = '';

        // Catatan Wali Kelas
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
                $lines[] = "  * Hal yang Perlu Ditingkatkan: {$homeroomNote['areas_for_improvement']}";
            }
            if (! empty($homeroomNote['parent_advice'])) {
                $lines[] = "  * Saran untuk Orang Tua / Wali: {$homeroomNote['parent_advice']}";
            }
        } else {
            $lines[] = '  * Belum ada catatan khusus dari wali kelas pada rapor ini.';
        }
        $lines[] = '';

        // Perbandingan Antarsemester
        $lines[] = '8. RIWAYAT & PERBANDINGAN ANTARSEMESTER:';
        $lines[] = "  * {$comparisonText}";

        return [
            'has_published_report' => true,
            'student_name' => $student->name,
            'active_semester' => $semesterLabel,
            'data_source' => 'Rapor resmi siswa',
            'raw_context' => $rawContext,
            'prompt_text' => implode("\n", $lines),
        ];
    }
}
