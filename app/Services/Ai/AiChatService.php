<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Exceptions\AiProviderException;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiChatService
{
    public const DEFAULT_DISCLAIMER = 'Jawaban AI berdasarkan data RAPORTKU dan dapat dikonsultasikan dengan wali kelas.';

    public function __construct(
        protected AiProviderInterface $provider,
        protected GuardianAiContextService $guardianContextService,
        protected AiConversationLogger $logger,
        protected AiAuthorizationService $authService,
    ) {}

    /**
     * Memproses pertanyaan dari Wali Murid mengenai data rapor resmi anak.
     *
     * @return array{
     *     success: bool,
     *     answer: string,
     *     student: string,
     *     period: string,
     *     source: string,
     *     disclaimer: string,
     *     error?: string
     * }
     */
    public function askForWali(User $user, Student $student, string $userMessage, ?Semester $semester = null): array
    {
        $startTime = hrtime(true);

        // 1. Validasi otorisasi relasi wali dan siswa
        if (! $this->authService->canAccessStudent($user, $student)) {
            abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat data siswa ini.');
        }

        // 2. Ambil context live data rapor resmi
        $context = $this->guardianContextService->getContext($student, $semester);
        $period = $context['period'];
        $source = $context['source'];
        $studentName = $student->name;

        // 3. Cek apakah AI diaktifkan dan API key tersedia
        if (! config('ai.enabled', false)) {
            $answer = 'Fitur AI belum dikonfigurasi oleh administrator.';
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            $this->logger->log(
                user: $user,
                message: $userMessage,
                answer: $answer,
                student: $student,
                semester: $semester,
                contextSummary: $context['summary_text'],
                sourcePeriod: $period,
                responseTimeMs: $durationMs,
                errorCode: 'disabled',
                status: 'error'
            );

            return [
                'success' => false,
                'answer' => $answer,
                'student' => $studentName,
                'period' => $period,
                'source' => $source,
                'disclaimer' => self::DEFAULT_DISCLAIMER,
                'error' => 'Fitur AI dinonaktifkan.',
            ];
        }

        if (empty(config('ai.api_key'))) {
            $answer = 'Fitur AI belum aktif karena AI_API_KEY belum diisi. Masukkan API key pada file .env atau Environment Variables hosting.';
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            $this->logger->log(
                user: $user,
                message: $userMessage,
                answer: $answer,
                student: $student,
                semester: $semester,
                contextSummary: $context['summary_text'],
                sourcePeriod: $period,
                responseTimeMs: $durationMs,
                errorCode: 'missing_api_key',
                status: 'error'
            );

            return [
                'success' => false,
                'answer' => $answer,
                'student' => $studentName,
                'period' => $period,
                'source' => $source,
                'disclaimer' => self::DEFAULT_DISCLAIMER,
                'error' => 'API key belum diisi.',
            ];
        }

        // 4. Jika rapor periode ini belum diterbitkan
        if ($context['status'] === 'unpublished') {
            $answer = $context['fallback_message'] ?? 'Rapor untuk periode ini belum diterbitkan, sehingga data belum dapat dianalisis.';
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            $this->logger->log(
                user: $user,
                message: $userMessage,
                answer: $answer,
                student: $student,
                semester: $semester,
                contextSummary: $context['summary_text'],
                sourcePeriod: $period,
                responseTimeMs: $durationMs,
                errorCode: 'unpublished',
                status: 'no_data'
            );

            return [
                'success' => true,
                'answer' => $answer,
                'student' => $studentName,
                'period' => $period,
                'source' => $source,
                'disclaimer' => self::DEFAULT_DISCLAIMER,
            ];
        }

        // 5. Jika tidak ada data
        if (! $context['has_data']) {
            $answer = 'Data tersebut belum tersedia di RAPORTKU sehingga belum dapat dianalisis.';
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            $this->logger->log(
                user: $user,
                message: $userMessage,
                answer: $answer,
                student: $student,
                semester: $semester,
                contextSummary: $context['summary_text'],
                sourcePeriod: $period,
                responseTimeMs: $durationMs,
                errorCode: 'no_data',
                status: 'no_data'
            );

            return [
                'success' => true,
                'answer' => $answer,
                'student' => $studentName,
                'period' => $period,
                'source' => $source,
                'disclaimer' => self::DEFAULT_DISCLAIMER,
            ];
        }

        // 6. Susun System Prompt & Messages
        $systemPrompt = <<<'PROMPT'
Kamu adalah Asisten RAPORTKU untuk Madrasah Ibtidaiyah. Jawablah hanya berdasarkan data resmi yang diberikan dari sistem RAPORTKU. Jangan mengarang data. Jangan mendiagnosis kondisi kesehatan atau psikologis anak. Jangan membandingkan siswa dengan siswa lain. Gunakan bahasa Indonesia yang sopan, objektif, mendukung perkembangan anak, dan mudah dipahami wali murid. Jika data tidak tersedia, katakan bahwa data belum tersedia. Semua kesimpulan harus menyebutkan periode semester yang digunakan. Jawaban AI tidak menggantikan konsultasi dengan wali kelas.
PROMPT;

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'system', 'content' => "DATA RESMI DARI DATABASE RAPORTKU:\n".$context['prompt_text']],
            ['role' => 'user', 'content' => $userMessage],
        ];

        try {
            $answer = $this->provider->chat($messages);
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            $this->logger->log(
                user: $user,
                message: $userMessage,
                answer: $answer,
                student: $student,
                semester: $semester,
                contextSummary: $context['summary_text'],
                sourcePeriod: $period,
                responseTimeMs: $durationMs,
                errorCode: null,
                status: 'completed'
            );

            return [
                'success' => true,
                'answer' => $answer,
                'student' => $studentName,
                'period' => $period,
                'source' => $source,
                'disclaimer' => self::DEFAULT_DISCLAIMER,
            ];
        } catch (AiProviderException|Throwable $e) {
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            Log::warning('Error during Wali AI Chat', [
                'student_id' => $student->id,
                'message' => $e->getMessage(),
            ]);

            $answer = 'Layanan AI sedang tidak tersedia. Silakan coba lagi atau hubungi wali kelas.';

            $this->logger->log(
                user: $user,
                message: $userMessage,
                answer: $answer,
                student: $student,
                semester: $semester,
                contextSummary: $context['summary_text'],
                sourcePeriod: $period,
                responseTimeMs: $durationMs,
                errorCode: 'provider_error',
                status: 'error'
            );

            return [
                'success' => false,
                'answer' => $answer,
                'student' => $studentName,
                'period' => $period,
                'source' => $source,
                'disclaimer' => self::DEFAULT_DISCLAIMER,
                'error' => 'Layanan AI tidak tersedia.',
            ];
        }
    }

    /**
     * Backward compatibility wrapper untuk controller / tes.
     *
     * @return array<string, mixed>
     */
    public function ask(Student $student, string $userMessage, ?Semester $semester = null): array
    {
        $user = auth()->user() ?? $student->guardians()->first();

        return $this->askForWali($user, $student, $userMessage, $semester);
    }
}
