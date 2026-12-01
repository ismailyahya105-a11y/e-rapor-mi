<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\ReportDraft;
use App\Models\ReportPublication;
use App\Models\Semester;
use App\Models\Student;
use App\Services\ReferenceDataCache;
use App\Services\ReportCompletenessChecker;
use App\Services\ReportDraftBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportDraftController extends Controller
{
    public function index(Request $request, ReferenceDataCache $cache): View
    {
        $semesters = $cache->semesters();
        $activeSemester = $cache->activeSemester() ?? $semesters->first();

        $selectedSemesterId = $request->query('semester_id', $activeSemester?->id);
        $selectedSemester = $selectedSemesterId
            ? $semesters->firstWhere('id', (int) $selectedSemesterId)
            : $activeSemester;

        $availableClasses = $selectedSemester
            ? $cache->classesForAcademicYear($selectedSemester->academic_year_id)
            : collect();

        $selectedClassId = $request->query('school_class_id');
        $selectedClass = $selectedClassId
            ? $availableClasses->firstWhere('id', (int) $selectedClassId)
            : null;

        $search = trim((string) $request->query('q', ''));

        $enrollments = collect();
        if ($selectedSemester) {
            $enrollmentsQuery = Enrollment::query()
                ->where('semester_id', $selectedSemester->id)
                ->with(['student', 'schoolClass']);

            if ($selectedClass) {
                $enrollmentsQuery->where('school_class_id', $selectedClass->id);
            }

            if ($search !== '') {
                $enrollmentsQuery->whereHas('student', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            }

            $enrollments = $enrollmentsQuery->get()->sortBy([
                ['schoolClass.grade_level', 'asc'],
                ['student.name', 'asc'],
            ])->values();
        }

        // Hindari memuat kolom JSON `snapshot` yang besar pada halaman daftar
        $drafts = $enrollments->isNotEmpty()
            ? ReportDraft::query()
                ->whereIn('enrollment_id', $enrollments->pluck('id'))
                ->get(['id', 'student_id', 'enrollment_id', 'semester_id'])
                ->keyBy('student_id')
            : collect();

        $publications = $drafts->isNotEmpty()
            ? ReportPublication::query()
                ->whereIn('report_draft_id', $drafts->pluck('id'))
                ->get(['id', 'report_draft_id', 'published_at'])
                ->keyBy('report_draft_id')
            : collect();

        return view('admin.report-drafts.index', [
            'semester' => $selectedSemester,
            'selectedSemester' => $selectedSemester,
            'semesters' => $semesters,
            'availableClasses' => $availableClasses,
            'selectedClass' => $selectedClass,
            'selectedClassId' => $selectedClassId,
            'enrollments' => $enrollments,
            'drafts' => $drafts,
            'publications' => $publications,
            'search' => $search,
        ]);
    }

    public function show(Request $request, Student $student, ReportCompletenessChecker $checker): View
    {
        $semester = Semester::query()->findOrFail($request->integer('semester_id'));
        $enrollment = Enrollment::query()->where('student_id', $student->id)->where('semester_id', $semester->id)->with('schoolClass')->firstOrFail();
        $draft = ReportDraft::query()->where('student_id', $student->id)->where('semester_id', $semester->id)->first();
        $check = $checker->check($student, $semester, $draft);
        $publication = $draft ? ReportPublication::query()->where('report_draft_id', $draft->id)->first() : null;

        return view('admin.report-drafts.show', compact('student', 'semester', 'enrollment', 'draft', 'check', 'publication'));
    }

    public function refresh(Request $request, Student $student, ReportDraftBuilder $builder): RedirectResponse
    {
        $semester = Semester::query()->findOrFail($request->integer('semester_id'));
        if ($semester->isLocked()) {
            return back()->with('error', 'Semester ini telah dikunci/diarsipkan. Draf rapor tidak dapat diperbarui.');
        }

        $builder->refresh($student, $semester, $request->user());

        return redirect()->route('admin.report-drafts.preview', ['student' => $student, 'semester_id' => $semester->id]);
    }

    public function preview(Request $request, Student $student, ReportCompletenessChecker $checker): View
    {
        $semester = Semester::query()->findOrFail($request->integer('semester_id'));
        $draft = ReportDraft::query()->where('student_id', $student->id)->where('semester_id', $semester->id)->firstOrFail();
        $check = $checker->check($student, $semester, $draft);

        return view('admin.report-drafts.preview', compact('student', 'semester', 'draft', 'check'));
    }
}
