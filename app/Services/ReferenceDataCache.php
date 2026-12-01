<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AttitudeAspect;
use App\Models\Enrollment;
use App\Models\Extracurricular;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class ReferenceDataCache
{
    private const TTL_SECONDS = 300;

    private const KEY_ACTIVE_SEMESTER = 'ref.active_semester';

    private const KEY_ALL_SEMESTERS = 'ref.all_semesters';

    private const KEY_ACTIVE_YEAR = 'ref.active_academic_year';

    private const KEY_ALL_YEARS = 'ref.all_academic_years';

    private const KEY_SCHOOL_PROFILE = 'ref.school_profile';

    private const KEY_SUBJECTS_ALL = 'ref.subjects.all';

    private const KEY_SUBJECTS_ACTIVE = 'ref.subjects.active';

    private const KEY_ATTITUDE_ASPECTS = 'ref.attitude_aspects.all';

    private const KEY_EXTRACURRICULARS = 'ref.extracurriculars.all';

    private const KEY_ADMIN_DASHBOARD = 'ref.admin_dashboard_metrics';

    /** @var array<string, mixed> */
    private array $inMemory = [];

    public function activeSemester(): ?Semester
    {
        return $this->rememberLocal(self::KEY_ACTIVE_SEMESTER, function (): ?Semester {
            return Cache::remember(
                self::KEY_ACTIVE_SEMESTER,
                self::TTL_SECONDS,
                fn (): ?Semester => Semester::query()
                    ->where('is_active', true)
                    ->with('academicYear')
                    ->first()
            );
        });
    }

    /**
     * @return Collection<int, Semester>
     */
    public function semesters(): Collection
    {
        return $this->rememberLocal(self::KEY_ALL_SEMESTERS, function (): Collection {
            return Cache::remember(
                self::KEY_ALL_SEMESTERS,
                self::TTL_SECONDS,
                fn (): Collection => Semester::query()
                    ->with('academicYear')
                    ->orderByDesc('id')
                    ->get()
            );
        });
    }

    public function activeAcademicYear(): ?AcademicYear
    {
        return $this->rememberLocal(self::KEY_ACTIVE_YEAR, function (): ?AcademicYear {
            return Cache::remember(
                self::KEY_ACTIVE_YEAR,
                self::TTL_SECONDS,
                fn (): ?AcademicYear => AcademicYear::query()
                    ->where('is_active', true)
                    ->first()
            );
        });
    }

    /**
     * @return Collection<int, AcademicYear>
     */
    public function academicYears(): Collection
    {
        return $this->rememberLocal(self::KEY_ALL_YEARS, function (): Collection {
            return Cache::remember(
                self::KEY_ALL_YEARS,
                self::TTL_SECONDS,
                fn (): Collection => AcademicYear::query()
                    ->orderByDesc('name')
                    ->get()
            );
        });
    }

    /**
     * @return Collection<int, SchoolClass>
     */
    public function classesForAcademicYear(int $academicYearId): Collection
    {
        $key = "ref.classes.year.{$academicYearId}";

        return $this->rememberLocal($key, function () use ($key, $academicYearId): Collection {
            return Cache::remember(
                $key,
                self::TTL_SECONDS,
                fn (): Collection => SchoolClass::query()
                    ->where('academic_year_id', $academicYearId)
                    ->orderBy('grade_level')
                    ->orderBy('name')
                    ->get()
            );
        });
    }

    public function schoolProfile(): ?SchoolProfile
    {
        return $this->rememberLocal(self::KEY_SCHOOL_PROFILE, function (): ?SchoolProfile {
            return Cache::remember(
                self::KEY_SCHOOL_PROFILE,
                self::TTL_SECONDS,
                fn (): ?SchoolProfile => SchoolProfile::query()->first()
            );
        });
    }

    /**
     * @return Collection<int, Subject>
     */
    public function activeSubjects(): Collection
    {
        return $this->rememberLocal(self::KEY_SUBJECTS_ACTIVE, function (): Collection {
            return Cache::remember(
                self::KEY_SUBJECTS_ACTIVE,
                self::TTL_SECONDS,
                fn (): Collection => Subject::query()
                    ->where('is_active', true)
                    ->orderBy('order')
                    ->orderBy('name')
                    ->get()
            );
        });
    }

    /**
     * @return Collection<int, AttitudeAspect>
     */
    public function allAttitudeAspects(): Collection
    {
        return $this->rememberLocal(self::KEY_ATTITUDE_ASPECTS, function (): Collection {
            return Cache::remember(
                self::KEY_ATTITUDE_ASPECTS,
                self::TTL_SECONDS,
                fn (): Collection => AttitudeAspect::query()
                    ->orderBy('order')
                    ->orderBy('id')
                    ->get()
            );
        });
    }

    /**
     * @return Collection<int, Extracurricular>
     */
    public function allExtracurriculars(): Collection
    {
        return $this->rememberLocal(self::KEY_EXTRACURRICULARS, function (): Collection {
            return Cache::remember(
                self::KEY_EXTRACURRICULARS,
                self::TTL_SECONDS,
                fn (): Collection => Extracurricular::query()
                    ->orderBy('name')
                    ->get()
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function adminDashboardStats(): array
    {
        return $this->rememberLocal(self::KEY_ADMIN_DASHBOARD, function (): array {
            return Cache::remember(self::KEY_ADMIN_DASHBOARD, 60, function (): array {
                $activeSemester = $this->activeSemester();
                $activeAcademicYear = $activeSemester?->academicYear ?? $this->activeAcademicYear();

                $userAggregates = User::query()
                    ->selectRaw("COUNT(*) as total_count, SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_count, SUM(CASE WHEN role = 'wali' THEN 1 ELSE 0 END) as wali_count")
                    ->first();

                $studentAggregates = Student::query()
                    ->selectRaw("COUNT(*) as total_count, SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) as active_count")
                    ->first();

                return [
                    'adminCount' => (int) ($userAggregates->admin_count ?? 0),
                    'waliCount' => (int) ($userAggregates->wali_count ?? 0),
                    'userCount' => (int) ($userAggregates->total_count ?? 0),
                    'studentsCount' => (int) ($studentAggregates->total_count ?? 0),
                    'activeStudentsCount' => (int) ($studentAggregates->active_count ?? 0),
                    'classesCount' => SchoolClass::query()->count(),
                    'activeSubjectsCount' => $this->activeSubjects()->count(),
                    'activeSemesterId' => $activeSemester?->id,
                    'activeAcademicYearId' => $activeAcademicYear?->id,
                    'activeEnrollmentCount' => $activeSemester
                        ? Enrollment::query()->where('semester_id', $activeSemester->id)->count()
                        : 0,
                    'recentStudents' => Student::query()
                        ->select(['id', 'nis', 'name', 'gender', 'status', 'created_at'])
                        ->latest()
                        ->take(5)
                        ->get(),
                ];
            });
        });
    }

    public function flushAcademic(): void
    {
        foreach ([
            self::KEY_ACTIVE_SEMESTER,
            self::KEY_ALL_SEMESTERS,
            self::KEY_ACTIVE_YEAR,
            self::KEY_ALL_YEARS,
            self::KEY_ADMIN_DASHBOARD,
        ] as $key) {
            unset($this->inMemory[$key]);
            Cache::forget($key);
        }
    }

    public function flushClasses(?int $academicYearId = null): void
    {
        if ($academicYearId !== null) {
            $key = "ref.classes.year.{$academicYearId}";
            unset($this->inMemory[$key]);
            Cache::forget($key);
        } else {
            foreach ($this->academicYears() as $year) {
                $key = "ref.classes.year.{$year->id}";
                unset($this->inMemory[$key]);
                Cache::forget($key);
            }
        }

        unset($this->inMemory[self::KEY_ADMIN_DASHBOARD]);
        Cache::forget(self::KEY_ADMIN_DASHBOARD);
    }

    public function flushSubjects(): void
    {
        foreach ([self::KEY_SUBJECTS_ALL, self::KEY_SUBJECTS_ACTIVE, self::KEY_ADMIN_DASHBOARD] as $key) {
            unset($this->inMemory[$key]);
            Cache::forget($key);
        }
    }

    public function flushSchoolProfile(): void
    {
        unset($this->inMemory[self::KEY_SCHOOL_PROFILE]);
        Cache::forget(self::KEY_SCHOOL_PROFILE);
    }

    public function flushAttitudeAspects(): void
    {
        unset($this->inMemory[self::KEY_ATTITUDE_ASPECTS]);
        Cache::forget(self::KEY_ATTITUDE_ASPECTS);
    }

    public function flushExtracurriculars(): void
    {
        unset($this->inMemory[self::KEY_EXTRACURRICULARS]);
        Cache::forget(self::KEY_EXTRACURRICULARS);
    }

    public function flushDashboardStats(): void
    {
        unset($this->inMemory[self::KEY_ADMIN_DASHBOARD]);
        Cache::forget(self::KEY_ADMIN_DASHBOARD);
    }

    public static function registerInvalidationHooks(): void
    {
        $flushAcademic = static fn () => app(self::class)->flushAcademic();
        AcademicYear::saved($flushAcademic);
        AcademicYear::deleted($flushAcademic);
        Semester::saved($flushAcademic);
        Semester::deleted($flushAcademic);

        $flushClass = static fn (SchoolClass $class) => app(self::class)->flushClasses($class->academic_year_id);
        SchoolClass::saved($flushClass);
        SchoolClass::deleted($flushClass);

        $flushSubjects = static fn () => app(self::class)->flushSubjects();
        Subject::saved($flushSubjects);
        Subject::deleted($flushSubjects);

        $flushProfile = static fn () => app(self::class)->flushSchoolProfile();
        SchoolProfile::saved($flushProfile);
        SchoolProfile::deleted($flushProfile);

        $flushAttitudes = static fn () => app(self::class)->flushAttitudeAspects();
        AttitudeAspect::saved($flushAttitudes);
        AttitudeAspect::deleted($flushAttitudes);

        $flushExtras = static fn () => app(self::class)->flushExtracurriculars();
        Extracurricular::saved($flushExtras);
        Extracurricular::deleted($flushExtras);

        $flushDashboard = static fn () => app(self::class)->flushDashboardStats();
        Student::saved($flushDashboard);
        Student::deleted($flushDashboard);
        Enrollment::saved($flushDashboard);
        Enrollment::deleted($flushDashboard);
        User::saved($flushDashboard);
        User::deleted($flushDashboard);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function rememberLocal(string $key, callable $callback): mixed
    {
        if (array_key_exists($key, $this->inMemory)) {
            return $this->inMemory[$key];
        }

        return $this->inMemory[$key] = $callback();
    }
}
