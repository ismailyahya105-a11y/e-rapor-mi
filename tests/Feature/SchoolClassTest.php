<?php

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
    $this->year = AcademicYear::factory()->create(['name' => '2025/2026']);
});

it('allows admin to create school classes for grades 1-6 with standardized names', function (): void {
    $response = $this->actingAs($this->admin)
        ->post(route('admin.school-classes.store'), [
            'academic_year_id' => $this->year->id,
            'grade_level' => 4,
            'name' => 'Kelas 4',
        ]);

    $response->assertRedirect(route('admin.school-classes.index', ['academic_year_id' => $this->year->id]));

    $class = SchoolClass::query()->where('academic_year_id', $this->year->id)->where('grade_level', 4)->first();
    expect($class)->not->toBeNull();
    expect($class->name)->toBe('4');
    expect($class->display_name)->toBe('Kelas 4');
});

it('validates unique class name within the same academic year', function (): void {
    SchoolClass::factory()->create([
        'academic_year_id' => $this->year->id,
        'grade_level' => 4,
        'name' => '4',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.school-classes.store'), [
            'academic_year_id' => $this->year->id,
            'grade_level' => 4,
            'name' => '4',
        ])
        ->assertSessionHasErrors(['name']);
});

it('prevents deleting a class with student enrollments', function (): void {
    $class = SchoolClass::factory()->create([
        'academic_year_id' => $this->year->id,
        'name' => '1',
        'grade_level' => 1,
    ]);

    $semester = Semester::factory()->create(['academic_year_id' => $this->year->id]);

    Enrollment::factory()->create([
        'school_class_id' => $class->id,
        'semester_id' => $semester->id,
    ]);

    $this->actingAs($this->admin)
        ->delete(route('admin.school-classes.destroy', $class))
        ->assertSessionHas('error');

    expect(SchoolClass::query()->find($class->id))->not->toBeNull();
});

it('formats class labels centrally as Kelas 1 to Kelas 6', function (): void {
    $class = SchoolClass::factory()->create([
        'academic_year_id' => $this->year->id,
        'grade_level' => 2,
        'name' => '2',
    ]);

    expect($class->display_name)->toBe('Kelas 2');
    expect(SchoolClass::formatName(3, '3A'))->toBe('Kelas 3');
    expect(SchoolClass::formatName(5))->toBe('Kelas 5');
});
