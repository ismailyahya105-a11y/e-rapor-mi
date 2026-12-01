<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Services\ReferenceDataCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function index(Request $request, ReferenceDataCache $cache): View
    {
        $activeSemester = $cache->activeSemester();
        $selectedSemesterId = $request->query('semester_id', $activeSemester?->id);
        $selectedClassId = $request->query('school_class_id');
        $search = $request->query('q');

        $semesters = $cache->semesters();

        $selectedSemester = $selectedSemesterId
            ? ($semesters->firstWhere('id', (int) $selectedSemesterId) ?? Semester::query()->with('academicYear')->find($selectedSemesterId))
            : $activeSemester;

        $availableClasses = $selectedSemester
            ? $cache->classesForAcademicYear($selectedSemester->academic_year_id)
            : collect();

        $enrollments = Enrollment::query()
            ->with(['student', 'schoolClass.academicYear', 'semester.academicYear'])
            ->when($selectedSemesterId, function ($query, $semesterId): void {
                $query->where('semester_id', $semesterId);
            })
            ->when($selectedClassId, function ($query, $classId): void {
                $query->where('school_class_id', $classId);
            })
            ->when($search, function ($query, $search): void {
                $query->whereHas('student', function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->paginate(15)
            ->withQueryString();

        // Ambil siswa aktif yang belum ditempatkan pada semester yang dipilih (kolom minimal)
        $unplacedStudents = collect();
        if ($selectedSemester) {
            $unplacedStudents = Student::query()
                ->where('status', 'aktif')
                ->whereNotExists(function ($query) use ($selectedSemester): void {
                    $query->selectRaw('1')
                        ->from('enrollments')
                        ->whereColumn('enrollments.student_id', 'students.id')
                        ->where('enrollments.semester_id', $selectedSemester->id);
                })
                ->orderBy('name')
                ->get(['id', 'name', 'nis']);
        }

        return view('admin.enrollments.index', [
            'enrollments' => $enrollments,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'availableClasses' => $availableClasses,
            'selectedClassId' => $selectedClassId,
            'search' => $search,
            'unplacedStudents' => $unplacedStudents,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['required', 'exists:semesters,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'student_id' => ['required', 'exists:students,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'semester_id.required' => 'Semester wajib dipilih.',
            'school_class_id.required' => 'Kelas wajib dipilih.',
            'student_id.required' => 'Siswa wajib dipilih.',
        ]);

        $semester = Semester::query()->with('academicYear')->findOrFail($validated['semester_id']);
        $schoolClass = SchoolClass::query()->with('academicYear')->findOrFail($validated['school_class_id']);

        // Integritas: Pastikan tahun ajaran kelas dan semester sesuai
        if ($schoolClass->academic_year_id !== $semester->academic_year_id) {
            throw ValidationException::withMessages([
                'school_class_id' => "Tahun ajaran kelas ({$schoolClass->academicYear->name}) tidak sesuai dengan tahun ajaran semester ({$semester->academicYear->name}).",
            ]);
        }

        // Integritas: Satu siswa hanya mempunyai satu penempatan kelas pada semester yang sama
        $existingEnrollment = Enrollment::query()
            ->where('student_id', $validated['student_id'])
            ->where('semester_id', $semester->id)
            ->first();

        if ($existingEnrollment) {
            throw ValidationException::withMessages([
                'student_id' => 'Siswa ini sudah ditempatkan pada kelas lain di semester yang sama. Gunakan menu ubah kelas jika ingin memindahkan.',
            ]);
        }

        Enrollment::query()->create($validated);

        return redirect()->route('admin.enrollments.index', [
            'semester_id' => $semester->id,
            'school_class_id' => $schoolClass->id,
        ])->with('status', 'Siswa berhasil ditempatkan ke kelas.');
    }

    public function update(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $validated = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'school_class_id.required' => 'Kelas tujuan wajib dipilih.',
        ]);

        $targetClass = SchoolClass::query()->with('academicYear')->findOrFail($validated['school_class_id']);
        $semester = $enrollment->semester()->with('academicYear')->first();

        if ($targetClass->academic_year_id !== $semester->academic_year_id) {
            throw ValidationException::withMessages([
                'school_class_id' => "Tahun ajaran kelas tujuan ({$targetClass->academicYear->name}) tidak sesuai dengan tahun ajaran semester ({$semester->academicYear->name}).",
            ]);
        }

        $enrollment->update([
            'school_class_id' => $targetClass->id,
            'notes' => $validated['notes'] ?? $enrollment->notes,
        ]);

        return redirect()->route('admin.enrollments.index', [
            'semester_id' => $semester->id,
            'school_class_id' => $targetClass->id,
        ])->with('status', 'Penempatan kelas siswa berhasil diperbarui.');
    }

    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        $semesterId = $enrollment->semester_id;
        $classId = $enrollment->school_class_id;

        $enrollment->delete();

        return redirect()->route('admin.enrollments.index', [
            'semester_id' => $semesterId,
            'school_class_id' => $classId,
        ])->with('status', 'Data penempatan siswa berhasil dihapus.');
    }
}
