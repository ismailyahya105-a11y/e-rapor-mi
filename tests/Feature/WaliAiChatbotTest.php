<?php

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\GuardianStudent;
use App\Models\ReportPublication;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\Ai\GuardianAiContextService;
use App\Services\ReportDraftBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    RateLimiter::clear('wali-chatbot');
    RateLimiter::clear('ai-chat');
});

function setupGuardianWithPublishedReport(): array
{
    $admin = User::factory()->admin()->create();
    $wali = User::factory()->wali()->create(['name' => 'Ibu Siti Khadijah']);
    $year = AcademicYear::factory()->create(['name' => '2024/2025', 'is_active' => true]);
    $semester = Semester::factory()->create([
        'academic_year_id' => $year->id,
        'name' => 'Semester Ganjil',
        'is_active' => true,
    ]);
    $class = SchoolClass::factory()->create(['academic_year_id' => $year->id, 'name' => '4A', 'grade_level' => 4]);
    $student = Student::factory()->create([
        'name' => 'Muhammad Al-Fatih',
        'nis' => '102030',
        'nisn' => '0098765432',
        'gender' => 'Laki-laki',
        'birth_place' => 'Surabaya',
        'birth_date' => '2014-05-10',
        'address' => 'Jl. Mawar No. 12 Surabaya',
    ]);

    GuardianStudent::factory()->create([
        'user_id' => $wali->id,
        'student_id' => $student->id,
        'relationship' => 'Ibu',
    ]);

    Enrollment::factory()->create([
        'student_id' => $student->id,
        'semester_id' => $semester->id,
        'school_class_id' => $class->id,
    ]);

    $draft = app(ReportDraftBuilder::class)->refresh($student, $semester, $admin);

    $publication = ReportPublication::factory()->create([
        'report_draft_id' => $draft->id,
        'student_id' => $student->id,
        'semester_id' => $semester->id,
        'published_by_user_id' => $admin->id,
        'snapshot' => $draft->snapshot,
        'pdf_path' => 'reports/'.$draft->id.'/final.pdf',
        'published_at' => now(),
    ]);

    return compact('admin', 'wali', 'year', 'semester', 'class', 'student', 'publication');
}

test('1. wali dapat mengirim pertanyaan jika sudah login', function (): void {
    $data = setupGuardianWithPublishedReport();

    Config::set('ai.enabled', true);
    Config::set('ai.api_key', 'test-key');

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'Ananda menunjukkan hasil belajar yang sangat baik pada Semester Ganjil.']],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Bagaimana hasil belajar anak saya?',
        'student_id' => $data['student']->id,
        'semester_id' => $data['semester']->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'student' => 'Muhammad Al-Fatih',
        'period' => 'Semester Ganjil 2024/2025',
        'source' => 'Rapor terbit',
        'disclaimer' => 'Jawaban AI berdasarkan data RAPORTKU dan dapat dikonsultasikan dengan wali kelas.',
    ]);
});

test('guest tidak dapat mengirim pertanyaan dan diarahkan ke login', function (): void {
    $response = $this->postJson('/wali/chatbot/message', [
        'message' => 'Bagaimana anak saya?',
    ]);

    $response->assertUnauthorized();
});

test('2 & 3. wali hanya dapat mengakses anak yang terhubung dan tidak dapat melihat siswa lain', function (): void {
    $data = setupGuardianWithPublishedReport();
    $otherStudent = Student::factory()->create(['name' => 'Siswa Orang Lain']);

    Config::set('ai.enabled', true);
    Config::set('ai.api_key', 'test-key');

    $response = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Bagaimana nilai anak ini?',
        'student_id' => $otherStudent->id,
    ]);

    $response->assertForbidden();
});

test('4. AI hanya memakai rapor yang sudah diterbitkan (jika belum terbit menghasilkan pesan khusus)', function (): void {
    $wali = User::factory()->wali()->create();
    $admin = User::factory()->admin()->create();
    $year = AcademicYear::factory()->create(['is_active' => true]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $class = SchoolClass::factory()->create(['academic_year_id' => $year->id]);
    $student = Student::factory()->create(['name' => 'Siswa Belum Terbit']);

    GuardianStudent::factory()->create([
        'user_id' => $wali->id,
        'student_id' => $student->id,
        'relationship' => 'Wali',
    ]);

    Enrollment::factory()->create([
        'student_id' => $student->id,
        'semester_id' => $semester->id,
        'school_class_id' => $class->id,
    ]);

    // Hanya membuat draf rapor, TIDAK membuat ReportPublication
    app(ReportDraftBuilder::class)->refresh($student, $semester, $admin);

    Config::set('ai.enabled', true);
    Config::set('ai.api_key', 'test-key');

    $response = $this->actingAs($wali)->postJson('/wali/chatbot/message', [
        'message' => 'Bagaimana hasil belajar anak saya?',
        'student_id' => $student->id,
        'semester_id' => $semester->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'answer' => 'Rapor untuk periode ini belum diterbitkan, sehingga data belum dapat dianalisis.',
    ]);
});

test('5. AI memakai data terbaru dari database RAPORTKU', function (): void {
    $data = setupGuardianWithPublishedReport();

    $contextService = app(GuardianAiContextService::class);
    $result = $contextService->getContext($data['student'], $data['semester']);

    expect($result['has_data'])->toBeTrue();
    expect($result['student_name'])->toBe('Muhammad Al-Fatih');
    expect($result['prompt_text'])->toContain('Muhammad Al-Fatih');
    expect($result['prompt_text'])->toContain('102030');
    // Memastikan data sensitif tidak masuk context
    expect($result['prompt_text'])->not->toContain('0098765432');
    expect($result['prompt_text'])->not->toContain('Jl. Mawar No. 12 Surabaya');
});

test('6 & 7. jawaban otomatis muncul dan percakapan tersimpan ke log database', function (): void {
    $data = setupGuardianWithPublishedReport();

    Config::set('ai.enabled', true);
    Config::set('ai.api_key', 'test-key');

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'Ananda berprestasi di bidang tahfidz dan nilai matematika sangat memuaskan.']],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Apa prestasi anak saya?',
        'student_id' => $data['student']->id,
        'semester_id' => $data['semester']->id,
    ]);

    $response->assertOk();
    $response->assertJsonPath('answer', 'Ananda berprestasi di bidang tahfidz dan nilai matematika sangat memuaskan.');

    // Verifikasi log percakapan tersimpan di database
    $this->assertDatabaseHas('ai_conversations', [
        'user_id' => $data['wali']->id,
        'student_id' => $data['student']->id,
    ]);

    $this->assertDatabaseHas('ai_messages', [
        'message' => 'Apa prestasi anak saya?',
        'answer' => 'Ananda berprestasi di bidang tahfidz dan nilai matematika sangat memuaskan.',
        'source_period' => 'Semester Ganjil 2024/2025',
    ]);
});

test('10. AI tidak dapat mengubah data rapor', function (): void {
    $data = setupGuardianWithPublishedReport();

    Config::set('ai.enabled', true);
    Config::set('ai.api_key', 'test-key');

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'Jawaban AI tanpa efek samping ke DB.']],
            ],
        ], 200),
    ]);

    $initialSnapshot = $data['publication']->fresh()->snapshot;

    $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Ubah nilai matematika jadi 100',
        'student_id' => $data['student']->id,
    ]);

    expect($data['publication']->fresh()->snapshot)->toEqual($initialSnapshot);
});

test('11. API key tidak pernah muncul dalam response', function (): void {
    $data = setupGuardianWithPublishedReport();

    Config::set('ai.enabled', true);
    Config::set('ai.api_key', 'secret-key-very-confidential-999');

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'Halo Ayah Bunda']],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Halo',
        'student_id' => $data['student']->id,
    ]);

    $response->assertDontSee('secret-key-very-confidential-999');
});

test('12. provider error tidak menyebabkan HTTP 500', function (): void {
    $data = setupGuardianWithPublishedReport();

    Config::set('ai.enabled', true);
    Config::set('ai.api_key', 'test-key');

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::response(null, 500),
    ]);

    $response = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Bagaimana perkembangan anak saya?',
        'student_id' => $data['student']->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => false,
        'answer' => 'Layanan AI sedang tidak tersedia. Silakan coba lagi atau hubungi wali kelas.',
    ]);
});

test('13. AI disabled tidak memanggil provider AI', function (): void {
    $data = setupGuardianWithPublishedReport();

    Config::set('ai.enabled', false);
    Config::set('ai.api_key', 'test-key');

    Http::fake();

    $response = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Bagaimana perkembangan anak saya?',
        'student_id' => $data['student']->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => false,
        'answer' => 'Fitur AI belum dikonfigurasi oleh administrator.',
    ]);

    Http::assertNothingSent();
});

test('13b. AI aktif tetapi API key kosong mengembalikan instruksi pengisian manual', function (): void {
    $data = setupGuardianWithPublishedReport();

    Config::set('ai.enabled', true);
    Config::set('ai.api_key', '');

    Http::fake();

    $response = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Bagaimana perkembangan anak saya?',
        'student_id' => $data['student']->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => false,
        'answer' => 'Fitur AI belum aktif karena AI_API_KEY belum diisi. Masukkan API key pada file .env atau Environment Variables hosting.',
    ]);

    Http::assertNothingSent();
});

test('13c. error provider 401, 403, 429, dan timeout tidak menyebabkan HTTP 500', function (int|string $errorType): void {
    $data = setupGuardianWithPublishedReport();

    Config::set('ai.enabled', true);
    Config::set('ai.api_key', 'test-key');

    if ($errorType === 'timeout') {
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => function (): never {
                throw new ConnectionException('Connection timed out');
            },
        ]);
    } else {
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response(['error' => 'Simulated error'], (int) $errorType),
        ]);
    }

    $response = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Bagaimana perkembangan anak saya?',
        'student_id' => $data['student']->id,
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => false,
        'answer' => 'Layanan AI sedang tidak tersedia. Silakan coba lagi atau hubungi wali kelas.',
    ]);
})->with([401, 403, 429, 'timeout']);

test('14. rate limit wali chatbot berjalan', function (): void {
    $data = setupGuardianWithPublishedReport();

    Config::set('ai.enabled', false);

    for ($i = 0; $i < 10; $i++) {
        $response = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
            'message' => 'Pertanyaan ke-'.$i,
            'student_id' => $data['student']->id,
        ]);
        $response->assertOk();
    }

    $rateLimitedResponse = $this->actingAs($data['wali'])->postJson('/wali/chatbot/message', [
        'message' => 'Pertanyaan melampaui batas',
        'student_id' => $data['student']->id,
    ]);

    $rateLimitedResponse->assertStatus(429);
});

test('16. halaman /wali/chatbot HTTP 200', function (): void {
    $data = setupGuardianWithPublishedReport();

    $response = $this->actingAs($data['wali'])->get('/wali/chatbot');

    $response->assertOk();
    $response->assertSee('Asisten RAPORTKU');
    $response->assertSee('Muhammad Al-Fatih');
});
