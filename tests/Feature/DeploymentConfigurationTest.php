<?php

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\GuardianStudent;
use App\Models\ReportPublication;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\BackupService;
use App\Services\ReportDraftBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('custom_reports_disk');
});

function createDeploymentTestFixture(): array
{
    $admin = User::factory()->create(['role' => 'admin']);
    $wali = User::factory()->create(['role' => 'wali']);
    $otherWali = User::factory()->create(['role' => 'wali']);

    $year = AcademicYear::factory()->create(['name' => '2025/2026', 'is_active' => true]);
    $semester = Semester::factory()->create([
        'academic_year_id' => $year->id,
        'name' => 'Ganjil',
        'is_active' => true,
        'is_locked' => false,
    ]);

    $class = SchoolClass::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 4, 'name' => '4A']);
    $student = Student::factory()->create(['status' => 'aktif']);

    GuardianStudent::create([
        'user_id' => $wali->id,
        'student_id' => $student->id,
        'relationship' => 'Ibu',
    ]);

    Enrollment::factory()->create([
        'student_id' => $student->id,
        'semester_id' => $semester->id,
        'school_class_id' => $class->id,
    ]);

    Subject::factory()->create(['name' => 'Matematika', 'code' => 'MTK', 'order' => 1]);

    $draft = app(ReportDraftBuilder::class)->refresh($student, $semester, $admin);

    return compact('admin', 'wali', 'otherWali', 'year', 'semester', 'class', 'student', 'draft');
}

test('sessions table exists in schema with correct columns for database session driver', function (): void {
    expect(Schema::hasTable('sessions'))->toBeTrue();

    expect(Schema::hasColumns('sessions', [
        'id',
        'user_id',
        'ip_address',
        'user_agent',
        'payload',
        'last_activity',
    ]))->toBeTrue();
});

test('reports disk is configurable via filesystems configuration and defaults to local', function (): void {
    expect(config('filesystems.reports_disk'))->toBe('local');

    Config::set('filesystems.reports_disk', 's3');
    expect(config('filesystems.reports_disk'))->toBe('s3');
});

test('publishing a report uses the configured reports disk', function (): void {
    $data = createDeploymentTestFixture();

    Config::set('filesystems.reports_disk', 'custom_reports_disk');

    $response = $this->actingAs($data['admin'])
        ->post(route('admin.report-publications.store', $data['draft']));

    $response->assertSessionHas('status', 'Rapor terbit.');

    $publication = ReportPublication::query()->where('report_draft_id', $data['draft']->id)->first();
    expect($publication)->not->toBeNull();

    // Pastikan berkas tersimpan pada custom_reports_disk, bukan disk lokal biasa
    expect(Storage::disk('custom_reports_disk')->exists($publication->pdf_path))->toBeTrue()
        ->and(Storage::disk('local')->exists($publication->pdf_path))->toBeFalse();
});

test('admin download uses the configured reports disk', function (): void {
    $data = createDeploymentTestFixture();

    Config::set('filesystems.reports_disk', 'custom_reports_disk');

    $pdfPath = 'reports/'.$data['draft']->id.'/final-custom.pdf';
    Storage::disk('custom_reports_disk')->put($pdfPath, '%PDF-1.4 test report on custom disk');

    $publication = ReportPublication::factory()->create([
        'report_draft_id' => $data['draft']->id,
        'student_id' => $data['student']->id,
        'semester_id' => $data['semester']->id,
        'published_by_user_id' => $data['admin']->id,
        'snapshot' => $data['draft']->snapshot,
        'pdf_path' => $pdfPath,
        'published_at' => now(),
    ]);

    $response = $this->actingAs($data['admin'])
        ->get(route('admin.report-publications.download', $publication));

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('attachment;');
});

test('guardian download uses the configured reports disk and enforces authorization', function (): void {
    $data = createDeploymentTestFixture();

    Config::set('filesystems.reports_disk', 'custom_reports_disk');

    $pdfPath = 'reports/'.$data['draft']->id.'/final-custom-guardian.pdf';
    Storage::disk('custom_reports_disk')->put($pdfPath, '%PDF-1.4 test guardian report');

    $publication = ReportPublication::factory()->create([
        'report_draft_id' => $data['draft']->id,
        'student_id' => $data['student']->id,
        'semester_id' => $data['semester']->id,
        'published_by_user_id' => $data['admin']->id,
        'snapshot' => $data['draft']->snapshot,
        'pdf_path' => $pdfPath,
        'published_at' => now(),
    ]);

    // 1. Wali yang sah dapat mengunduh berkas dari disk yang dikonfigurasi
    $response = $this->actingAs($data['wali'])
        ->get(route('wali.reports.download', $publication));

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('attachment;');

    // 2. Wali lain yang tidak terkait dilarang (403 Forbidden)
    $this->actingAs($data['otherWali'])
        ->get(route('wali.reports.download', $publication))
        ->assertForbidden();

    // 3. Tamu (unauthenticated) dialihkan ke login
    auth()->logout();
    $this->get(route('wali.reports.download', $publication))
        ->assertRedirect('/login');
});

test('backup service packages reports from configured reports disk', function (): void {
    Config::set('filesystems.reports_disk', 'custom_reports_disk');

    // Tempatkan berkas rapor di custom_reports_disk
    Storage::disk('custom_reports_disk')->put('reports/10/final-test.pdf', '%PDF-1.4 report payload');

    $backupService = app(BackupService::class);
    $zipRelativePath = $backupService->backupReports();

    expect(Storage::disk('local')->exists($zipRelativePath))->toBeTrue();

    // Buka berkas ZIP untuk memastikan berkas dari custom_reports_disk masuk ke dalam arsip
    $fullPath = Storage::disk('local')->path($zipRelativePath);
    $zip = new ZipArchive;
    expect($zip->open($fullPath))->toBeTrue();
    expect($zip->locateName('reports/10/final-test.pdf'))->not->toBeFalse();
    $zip->close();
});
