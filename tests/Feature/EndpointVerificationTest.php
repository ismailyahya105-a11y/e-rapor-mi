<?php

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public endpoint root returns HTTP 200', function (): void {
    $response = $this->get('/');
    $response->assertOk();
});

test('public endpoint login returns HTTP 200', function (): void {
    $response = $this->get('/login');
    $response->assertOk();
});

test('admin endpoint /admin returns HTTP 200 for admin user', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/admin');
    $response->assertOk();
});

test('admin endpoint /admin/siswa returns HTTP 200 for admin user', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/admin/siswa');
    $response->assertOk();
});

test('admin endpoint /admin/pengelolaan-rapor returns HTTP 200 without undefined variable $isAdmin error', function (): void {
    $admin = User::factory()->admin()->create();
    $year = AcademicYear::factory()->create(['is_active' => true]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $class = SchoolClass::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'name' => '1']);
    $student = Student::factory()->create();

    Enrollment::factory()->create([
        'student_id' => $student->id,
        'semester_id' => $semester->id,
        'school_class_id' => $class->id,
    ]);

    $response = $this->actingAs($admin)->get('/admin/pengelolaan-rapor');
    $response->assertOk();
    $response->assertSee('Pengelolaan Rapor');
});
