<?php

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\ReferenceDataCache;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('invalidates cached admin dashboard metrics when students or semesters change', function (): void {
    $admin = User::factory()->admin()->create();
    $year = AcademicYear::factory()->create(['name' => '2025/2026', 'is_active' => true]);
    $semesterGanjil = Semester::factory()->create([
        'academic_year_id' => $year->id,
        'name' => 'Ganjil',
        'is_active' => true,
    ]);
    $semesterGenap = Semester::factory()->create([
        'academic_year_id' => $year->id,
        'name' => 'Genap',
        'is_active' => false,
    ]);
    $class = SchoolClass::factory()->create([
        'academic_year_id' => $year->id,
        'grade_level' => 4,
        'name' => '4',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('2025/2026 — Semester Ganjil');

    $student = Student::factory()->create(['name' => 'Siswa Uji Cache', 'status' => 'aktif']);
    Enrollment::factory()->create([
        'student_id' => $student->id,
        'semester_id' => $semesterGanjil->id,
        'school_class_id' => $class->id,
    ]);

    $semesterGenap->activate();

    $cache = app(ReferenceDataCache::class);
    expect($cache->activeSemester()?->id)->toBe($semesterGenap->id);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('2025/2026 — Semester Genap')
        ->assertSee('Siswa Uji Cache');
});
