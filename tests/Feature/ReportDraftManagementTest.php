<?php

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\ReportDraftBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows admin to access report drafts management page with HTTP 200 and renders admin layout', function (): void {
    $admin = User::factory()->admin()->create();
    $year = AcademicYear::factory()->create();
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $class = SchoolClass::factory()->create(['academic_year_id' => $year->id]);
    $student = Student::factory()->create(['name' => 'Fatimah Az-Zahra', 'nis' => '1001']);
    $enrollment = Enrollment::factory()->create([
        'student_id' => $student->id,
        'semester_id' => $semester->id,
        'school_class_id' => $class->id,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.report-drafts.index'));

    $response->assertOk();
    $response->assertSee('Pengelolaan Rapor');
    $response->assertSee('ADMINISTRATOR');
    $response->assertSee('Fatimah Az-Zahra');
    $response->assertSee('1001');
    $response->assertSee($class->display_name);
    $response->assertSee('Belum Disusun');
});

it('filters report drafts by semester and class correctly', function (): void {
    $admin = User::factory()->admin()->create();
    $year = AcademicYear::factory()->create();
    $semester1 = Semester::factory()->create(['academic_year_id' => $year->id, 'name' => 'Semester 1', 'is_active' => true]);
    $semester2 = Semester::factory()->create(['academic_year_id' => $year->id, 'name' => 'Semester 2', 'is_active' => false]);

    $class1 = SchoolClass::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'name' => 'Kelas 1']);
    $class2 = SchoolClass::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 2, 'name' => 'Kelas 2']);

    $studentA = Student::factory()->create(['name' => 'Ali bin Abi Thalib', 'nis' => '1001']);
    $studentB = Student::factory()->create(['name' => 'Umar bin Khattab', 'nis' => '1002']);

    Enrollment::factory()->create([
        'student_id' => $studentA->id,
        'semester_id' => $semester1->id,
        'school_class_id' => $class1->id,
    ]);
    Enrollment::factory()->create([
        'student_id' => $studentB->id,
        'semester_id' => $semester1->id,
        'school_class_id' => $class2->id,
    ]);

    // Filter by Class 1
    $responseClass1 = $this->actingAs($admin)->get(route('admin.report-drafts.index', [
        'semester_id' => $semester1->id,
        'school_class_id' => $class1->id,
    ]));

    $responseClass1->assertOk();
    $responseClass1->assertSee('Ali bin Abi Thalib');
    $responseClass1->assertDontSee('Umar bin Khattab');

    // Filter by Class 2
    $responseClass2 = $this->actingAs($admin)->get(route('admin.report-drafts.index', [
        'semester_id' => $semester1->id,
        'school_class_id' => $class2->id,
    ]));

    $responseClass2->assertOk();
    $responseClass2->assertSee('Umar bin Khattab');
    $responseClass2->assertDontSee('Ali bin Abi Thalib');
});

it('filters report drafts by student name or NIS search query', function (): void {
    $admin = User::factory()->admin()->create();
    $year = AcademicYear::factory()->create();
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $class = SchoolClass::factory()->create(['academic_year_id' => $year->id]);

    $student1 = Student::factory()->create(['name' => 'Hasan Al-Basri', 'nis' => '2001']);
    $student2 = Student::factory()->create(['name' => 'Husain Asy-Syahid', 'nis' => '2002']);

    Enrollment::factory()->create(['student_id' => $student1->id, 'semester_id' => $semester->id, 'school_class_id' => $class->id]);
    Enrollment::factory()->create(['student_id' => $student2->id, 'semester_id' => $semester->id, 'school_class_id' => $class->id]);

    $responseSearch = $this->actingAs($admin)->get(route('admin.report-drafts.index', [
        'semester_id' => $semester->id,
        'q' => 'Hasan',
    ]));

    $responseSearch->assertOk();
    $responseSearch->assertSee('Hasan Al-Basri');
    $responseSearch->assertDontSee('Husain Asy-Syahid');
});

it('displays empty state when no students match the filter', function (): void {
    $admin = User::factory()->admin()->create();
    $year = AcademicYear::factory()->create();
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);

    $response = $this->actingAs($admin)->get(route('admin.report-drafts.index', [
        'semester_id' => $semester->id,
        'q' => 'NamaTidakAda',
    ]));

    $response->assertOk();
    $response->assertSee('Tidak Ada Siswa');
});

it('allows admin to open detail and preview of existing draft', function (): void {
    $admin = User::factory()->admin()->create();
    $year = AcademicYear::factory()->create();
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $class = SchoolClass::factory()->create(['academic_year_id' => $year->id]);
    $student = Student::factory()->create([
        'name' => 'Khadijah Al-Kubra',
        'nis' => '3001',
        'nisn' => '0098765432',
        'gender' => 'Perempuan',
        'birth_place' => 'Surabaya',
        'birth_date' => '2015-01-10',
    ]);
    Enrollment::factory()->create([
        'student_id' => $student->id,
        'semester_id' => $semester->id,
        'school_class_id' => $class->id,
    ]);

    $draft = app(ReportDraftBuilder::class)->refresh($student, $semester, $admin);

    // Index page shows "Draf Tersedia" and action links
    $responseIndex = $this->actingAs($admin)->get(route('admin.report-drafts.index'));
    $responseIndex->assertOk();
    $responseIndex->assertSee('Draf Tersedia');
    $responseIndex->assertSee(route('admin.report-drafts.show', ['student' => $student->id, 'semester_id' => $semester->id]));
    $responseIndex->assertSee(route('admin.report-drafts.preview', ['student' => $student->id, 'semester_id' => $semester->id]));

    // Detail page shows detail and checklist
    $responseShow = $this->actingAs($admin)->get(route('admin.report-drafts.show', [
        'student' => $student->id,
        'semester_id' => $semester->id,
    ]));
    $responseShow->assertOk();
    $responseShow->assertSee('Rapor Draf — Khadijah Al-Kubra');

    // Preview page shows preview
    $responsePreview = $this->actingAs($admin)->get(route('admin.report-drafts.preview', [
        'student' => $student->id,
        'semester_id' => $semester->id,
    ]));
    $responsePreview->assertOk();
    $responsePreview->assertSee('Khadijah Al-Kubra');
});

it('forbids wali murid from accessing report drafts management page', function (): void {
    $wali = User::factory()->wali()->create();

    $response = $this->actingAs($wali)->get(route('admin.report-drafts.index'));

    $response->assertForbidden();
});

it('redirects unauthenticated guest accessing report drafts management page to login', function (): void {
    $response = $this->get(route('admin.report-drafts.index'));

    $response->assertRedirect(route('login'));
});
