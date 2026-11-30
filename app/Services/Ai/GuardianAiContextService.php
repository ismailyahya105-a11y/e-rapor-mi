<?php

namespace App\Services\Ai;

use App\Models\ReportPublication;
use App\Models\Semester;
use App\Models\Student;

class GuardianAiContextService
{
    public function __construct(
        protected AiDataContextService $dataContextService,
    ) {}

    /**
     * Membangun data context live untuk Wali Murid pada siswa dan semester tertentu.
     *
     * @return array{
     *     status: 'published'|'unpublished'|'no_data',
     *     has_data: bool,
     *     student_name: string,
     *     period: string,
     *     source: string,
     *     prompt_text: string,
     *     fallback_message?: string,
     *     summary_text: string
     * }
     */
    public function getContext(Student $student, ?Semester $semester = null): array
    {
        $targetSemester = $semester ?? Semester::query()->where('is_active', true)->with('academicYear')->first();
        $periodLabel = $targetSemester
            ? trim($targetSemester->name.' '.($targetSemester->academicYear?->name ?? ''))
            : 'Semester Aktif';

        // Cek apakah ada publikasi resmi untuk siswa ini
        $publicationQuery = ReportPublication::query()
            ->where('student_id', $student->id)
            ->whereNotNull('published_at');

        if ($targetSemester) {
            $currentPublication = (clone $publicationQuery)->where('semester_id', $targetSemester->id)->first();
        } else {
            $currentPublication = (clone $publicationQuery)->latest('published_at')->first();
        }

        // Jika rapor untuk semester ini belum diterbitkan
        if (! $currentPublication) {
            $hasAnyPublication = $publicationQuery->exists();

            $fallbackMessage = $hasAnyPublication
                ? 'Rapor untuk periode ini belum diterbitkan, sehingga data belum dapat dianalisis.'
                : 'Rapor untuk periode ini belum diterbitkan, sehingga data belum dapat dianalisis.';

            return [
                'status' => 'unpublished',
                'has_data' => false,
                'student_name' => $student->name,
                'period' => $periodLabel,
                'source' => 'Rapor belum terbit',
                'prompt_text' => "DATA SISWA:\n- Nama: {$student->name}\n- NIS: {$student->nis}\n- Periode: {$periodLabel}\n- Status: {$fallbackMessage}",
                'fallback_message' => $fallbackMessage,
                'summary_text' => "Status: Belum terbit untuk {$periodLabel}",
            ];
        }

        // Gunakan AiDataContextService untuk mengekstrak data live rapor terbit
        $baseContext = $this->dataContextService->buildWaliContext($student, $targetSemester);

        return [
            'status' => 'published',
            'has_data' => true,
            'student_name' => $student->name,
            'period' => $baseContext['period'],
            'source' => 'Rapor terbit',
            'prompt_text' => $baseContext['prompt_text'],
            'summary_text' => "Rapor resmi terbit: {$baseContext['period']}",
        ];
    }
}
