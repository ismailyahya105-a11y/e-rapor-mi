<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Services\Ai\AdminAiMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAiChatController extends Controller
{
    /**
     * Tampilkan halaman Pemantauan Asisten AI untuk Administrator.
     */
    public function index(Request $request, AdminAiMonitoringService $monitoringService): View
    {
        $stats = $monitoringService->getMonitoringStats();

        $semesters = Semester::query()
            ->with('academicYear')
            ->orderByDesc('id')
            ->get();

        $classes = SchoolClass::query()
            ->with('academicYear')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $filters = [
            'q' => $request->query('q'),
            'school_class_id' => $request->query('school_class_id'),
            'semester_id' => $request->query('semester_id'),
            'student_id' => $request->query('student_id'),
            'date_filter' => $request->query('date_filter', 'all'),
        ];

        $conversations = $monitoringService->getFilteredConversations($filters, 12);

        $students = Student::query()
            ->active()
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'nis']);

        return view('admin.asisten-ai.index', [
            'stats' => $stats,
            'conversations' => $conversations,
            'classes' => $classes,
            'semesters' => $semesters,
            'students' => $students,
            'filters' => $filters,
        ]);
    }

    /**
     * Endpoint API / JSON untuk daftar percakapan terfilter.
     */
    public function conversations(Request $request, AdminAiMonitoringService $monitoringService): JsonResponse
    {
        $filters = [
            'q' => $request->query('q'),
            'school_class_id' => $request->query('school_class_id'),
            'semester_id' => $request->query('semester_id'),
            'student_id' => $request->query('student_id'),
            'date_filter' => $request->query('date_filter', 'all'),
        ];

        $conversations = $monitoringService->getFilteredConversations($filters, 15);

        return response()->json($conversations);
    }

    /**
     * Tampilkan detail sebuah percakapan beserta seluruh pesan dialognya.
     */
    public function show(AiConversation $conversation, AdminAiMonitoringService $monitoringService): JsonResponse|View
    {
        $detail = $monitoringService->getConversationDetail($conversation);

        if (request()->wantsJson()) {
            return response()->json($detail);
        }

        return view('admin.asisten-ai.show', [
            'conversation' => $detail,
        ]);
    }

    /**
     * Simpan catatan internal admin pada percakapan.
     */
    public function updateNote(Request $request, AiConversation $conversation, AdminAiMonitoringService $monitoringService): JsonResponse|RedirectResponse
    {
        $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $monitoringService->updateAdminNote($conversation, $request->string('notes')->toString());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Catatan internal berhasil disimpan.',
            ]);
        }

        return back()->with('status', 'Catatan admin berhasil disimpan.');
    }

    /**
     * Hapus log percakapan sesuai kebijakan privasi.
     */
    public function destroy(AiConversation $conversation, AdminAiMonitoringService $monitoringService): JsonResponse|RedirectResponse
    {
        $monitoringService->deleteConversation($conversation);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Log percakapan berhasil dihapus.',
            ]);
        }

        return redirect()->route('admin.asisten-ai.index')->with('status', 'Log percakapan berhasil dihapus.');
    }
}
