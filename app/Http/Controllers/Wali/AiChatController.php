<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wali\AiChatMessageRequest;
use App\Models\AiConversation;
use App\Models\Semester;
use App\Models\Student;
use App\Services\Ai\AiChatService;
use App\Services\ReferenceDataCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AiChatController extends Controller
{
    /**
     * Tampilkan halaman Chatbot AI pada portal wali murid.
     */
    public function index(Request $request, ReferenceDataCache $cache): View
    {
        $activeSemester = $cache->activeSemester();
        $semesters = $cache->semesters();

        $selectedSemesterId = $request->query('semester_id');
        $selectedSemester = $selectedSemesterId
            ? ($semesters->firstWhere('id', (int) $selectedSemesterId) ?? $activeSemester)
            : $activeSemester;

        $targetSemesterId = $selectedSemester?->id;

        $students = $request->user()->students()
            ->with([
                'enrollments' => function ($query) use ($targetSemesterId): void {
                    if ($targetSemesterId) {
                        $query->where('semester_id', $targetSemesterId)->with('schoolClass');
                    } else {
                        $query->with('schoolClass');
                    }
                },
                'reportPublications' => function ($query): void {
                    $query->select(['id', 'student_id', 'semester_id', 'published_at'])
                        ->with('semester.academicYear')
                        ->latest('published_at');
                },
            ])
            ->get();

        $selectedStudentId = $request->query('student_id');
        $selectedStudent = null;

        if ($selectedStudentId) {
            $selectedStudent = $students->firstWhere('id', (int) $selectedStudentId);
        }

        if (! $selectedStudent) {
            $selectedStudent = $students->first();
        }

        // Ambil riwayat percakapan yang tersimpan di database
        $conversation = null;
        $chatHistory = collect();

        if ($selectedStudent) {
            $conversation = AiConversation::query()
                ->where('user_id', $request->user()->id)
                ->where('student_id', $selectedStudent->id)
                ->when($selectedSemester, fn ($q) => $q->where('semester_id', $selectedSemester->id))
                ->with('messages')
                ->latest('updated_at')
                ->first();

            if ($conversation) {
                $chatHistory = $conversation->messages;
            }
        }

        return view('wali.chatbot.index', [
            'students' => $students,
            'selectedStudent' => $selectedStudent,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'activeSemester' => $activeSemester,
            'chatHistory' => $chatHistory,
            'isAiEnabled' => (bool) config('ai.enabled', false) && ! empty(config('ai.api_key')),
        ]);
    }

    /**
     * Proses kirim pesan pertanyaan ke Chatbot AI.
     */
    public function sendMessage(AiChatMessageRequest $request, AiChatService $aiChatService, ReferenceDataCache $cache): JsonResponse
    {
        $user = $request->user();
        $studentId = $request->validated('student_id');

        $student = null;
        if ($studentId) {
            $student = Student::query()->find($studentId);
            abort_unless($student, 404, 'Data siswa tidak ditemukan.');
        } else {
            $student = $user->students()->first();
            abort_unless($student, 404, 'Belum ada data anak yang terhubung dengan akun Anda.');
        }

        // Pastikan wali hanya boleh bertanya tentang anak yang terhubung
        Gate::authorize('chat', $student);

        $semesterId = $request->validated('semester_id');
        $targetSemester = null;

        if ($semesterId) {
            $targetSemester = $cache->semesters()->firstWhere('id', (int) $semesterId)
                ?? Semester::query()->with('academicYear')->find($semesterId);
        }

        if (! $targetSemester) {
            $targetSemester = $cache->activeSemester();
        }

        $result = $aiChatService->askForWali(
            user: $user,
            student: $student,
            userMessage: $request->validated('message'),
            semester: $targetSemester,
        );

        return response()->json($result);
    }
}
