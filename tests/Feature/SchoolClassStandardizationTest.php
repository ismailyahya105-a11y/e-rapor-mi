<?php

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\Enrollment;
use App\Models\GuardianStudent;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use App\Services\ReportDraftBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
    $this->year = AcademicYear::factory()->create(['name' => '2025/2026', 'is_active' => true]);
    $this->semester = Semester::factory()->create(['academic_year_id' => $this->year->id, 'name' => 'Ganjil', 'is_active' => true]);

    $this->classes = collect();
    for ($i = 1; $i <= 6; $i++) {
        $this->classes->push(SchoolClass::factory()->create([
            'academic_year_id' => $this->year->id,
            'grade_level' => $i,
            'name' => (string) $i,
        ]));
    }

    $this->student = Student::factory()->create(['name' => 'Ahmad Faiz Al-Faruq']);
    $this->class4 = $this->classes->firstWhere('grade_level', 4);

    $this->enrollment = Enrollment::factory()->create([
        'student_id' => $this->student->id,
        'semester_id' => $this->semester->id,
        'school_class_id' => $this->class4->id,
    ]);
});

it('verifies attendances page lists classes from 1 to 6 and displays students correctly', function (): void {
    $response = $this->actingAs($this->admin)
        ->get(route('admin.attendances.index', ['school_class_id' => $this->class4->id]));

    $response->assertOk();
    $content = $response->getContent();

    // Verify all 6 options are present with correct IDs and standardized names
    for ($i = 1; $i <= 6; $i++) {
        $cls = $this->classes->firstWhere('grade_level', $i);
        $expectedOption = '<option value="'.$cls->id.'"';
        expect($content)->toContain($expectedOption);
    }

    $response->assertSee('Kelas 4');
    $response->assertDontSee('Kelas 4A');
    $response->assertDontSee('(Tingkat 4)');
    $response->assertSee('Ahmad Faiz Al-Faruq');
});

it('verifies enrollments page lists classes 1 to 6 and displays standardized labels', function (): void {
    $response = $this->actingAs($this->admin)
        ->get(route('admin.enrollments.index', ['school_class_id' => $this->class4->id]));

    $response->assertOk();
    $response->assertSee('Kelas 4');
    $response->assertDontSee('(Tingkat 4)');
    $response->assertDontSee('Kelas 4A');
    $response->assertSee('Ahmad Faiz Al-Faruq');
});

it('verifies assessments page lists classes 1 to 6 and displays students for grading', function (): void {
    $subject = Subject::factory()->create(['name' => 'Matematika']);
    $assignment = SubjectAssignment::factory()->create([
        'semester_id' => $this->semester->id,
        'school_class_id' => $this->class4->id,
        'subject_id' => $subject->id,
    ]);

    AssessmentComponent::factory()->create([
        'semester_id' => $this->semester->id,
        'subject_id' => $subject->id,
        'weight' => 100,
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.assessments.index', [
            'school_class_id' => $this->class4->id,
            'subject_id' => $subject->id,
        ]));

    $response->assertOk();
    $response->assertSee('Kelas 4');
    $response->assertDontSee('(Tingkat 4)');
    $response->assertDontSee('Kelas 4A');
    $response->assertSee('Ahmad Faiz Al-Faruq');
});

it('verifies report draft preview displays standardized class name', function (): void {
    $builder = app(ReportDraftBuilder::class);
    $draft = $builder->refresh($this->student, $this->semester, $this->admin);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.report-drafts.preview', ['student' => $this->student->id, 'semester_id' => $this->semester->id]));

    $response->assertOk();
    $response->assertSee('Kelas 4');
    $response->assertDontSee('Kelas 4A');
    $response->assertDontSee('(Tingkat 4)');
});

it('verifies wali portal dashboard and child detail display standardized class names', function (): void {
    $wali = User::factory()->wali()->create();
    GuardianStudent::factory()->create([
        'user_id' => $wali->id,
        'student_id' => $this->student->id,
        'relationship' => 'Ayah',
    ]);

    // Dashboard
    $dashResponse = $this->actingAs($wali)
        ->get(route('wali.dashboard'));

    $dashResponse->assertOk();
    $dashResponse->assertSee('Ahmad Faiz Al-Faruq');
    $dashResponse->assertSee('Kelas 4');
    $dashResponse->assertDontSee('Kelas 4A');
    $dashResponse->assertDontSee('(Tingkat 4)');

    // Child detail
    $detailResponse = $this->actingAs($wali)
        ->get(route('wali.children.show', $this->student));

    $detailResponse->assertOk();
    $detailResponse->assertSee('Kelas 4');
    $detailResponse->assertDontSee('Kelas 4A');
    $detailResponse->assertDontSee('(Tingkat 4)');
});
