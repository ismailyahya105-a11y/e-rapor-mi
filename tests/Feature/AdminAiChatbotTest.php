<?php

use App\Models\AcademicYear;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    RateLimiter::clear('admin-chatbot');
});

function setupAdminSchoolData(): array
{
    $admin = User::factory()->admin()->create(['name' => 'Pak Administrator']);
    $wali = User::factory()->wali()->create(['name' => 'Ibu Wali']);
    $year = AcademicYear::factory()->create(['name' => '2024/2025', 'is_active' => true]);
    $semester = Semester::factory()->create([
        'academic_year_id' => $year->id,
        'name' => 'Semester Ganjil',
        'is_active' => true,
    ]);
    $classA = SchoolClass::factory()->create(['academic_year_id' => $year->id, 'name' => '4A', 'grade_level' => 4]);

    $student1 = Student::factory()->create(['name' => 'Siswa Pertama', 'nis' => '1001']);

    Enrollment::factory()->create([
        'student_id' => $student1->id,
        'semester_id' => $semester->id,
        'school_class_id' => $classA->id,
    ]);

    // Buat contoh percakapan wali murid
    $conversation = AiConversation::create([
        'user_id' => $wali->id,
        'role' => 'wali',
        'student_id' => $student1->id,
        'semester_id' => $semester->id,
        'provider' => 'openai',
        'model' => 'gpt-4o-mini',
        'status' => 'completed',
    ]);

    $message = AiMessage::create([
        'ai_conversation_id' => $conversation->id,
        'sender_type' => 'wali',
        'message' => 'Bagaimana perkembangan anak saya?',
        'answer' => 'Hasil belajar ananda sangat baik pada Semester Ganjil 2024/2025.',
        'source_period' => 'Semester Ganjil 2024/2025',
        'response_time_ms' => 450,
        'error_code' => null,
    ]);

    return compact('admin', 'wali', 'year', 'semester', 'classA', 'student1', 'conversation', 'message');
}

test('8. admin dapat melihat log percakapan wali murid', function (): void {
    $data = setupAdminSchoolData();

    $response = $this->actingAs($data['admin'])->get('/admin/asisten-ai');

    $response->assertOk();
    $response->assertSee('Bagaimana perkembangan anak saya?');
    $response->assertSee($data['wali']->name);
    $response->assertSee($data['student1']->name);

    // Detail percakapan
    $detailResponse = $this->actingAs($data['admin'])->get('/admin/asisten-ai/conversations/'.$data['conversation']->id);
    $detailResponse->assertOk();
    $detailResponse->assertSee('Dialog Percakapan Lengkap');
    $detailResponse->assertSee('Hasil belajar ananda sangat baik pada Semester Ganjil 2024/2025.');
});

test('9. wali tidak dapat membuka halaman admin', function (): void {
    $data = setupAdminSchoolData();

    $waliResponse = $this->actingAs($data['wali'])->get('/admin/asisten-ai');
    $waliResponse->assertForbidden();

    $waliDetailResponse = $this->actingAs($data['wali'])->get('/admin/asisten-ai/conversations/'.$data['conversation']->id);
    $waliDetailResponse->assertForbidden();
});

test('15. endpoint admin monitoring mengembalikan data sesuai role', function (): void {
    $data = setupAdminSchoolData();

    $jsonResponse = $this->actingAs($data['admin'])->getJson('/admin/asisten-ai/conversations');

    $jsonResponse->assertOk();
    $jsonResponse->assertJsonStructure([
        'data' => [
            '*' => ['id', 'user_id', 'student_id', 'status'],
        ],
    ]);
});

test('17. halaman /admin/asisten-ai HTTP 200', function (): void {
    $data = setupAdminSchoolData();

    $response = $this->actingAs($data['admin'])->get('/admin/asisten-ai');

    $response->assertOk();
    $response->assertSee('Monitoring Asisten AI');
    $response->assertSee('Jawaban AI berdasarkan data RAPORTKU');
});

test('admin dapat menyimpan catatan internal dan menghapus log percakapan', function (): void {
    $data = setupAdminSchoolData();

    $noteResponse = $this->actingAs($data['admin'])->post('/admin/asisten-ai/conversations/'.$data['conversation']->id.'/note', [
        'notes' => 'Perlu follow-up dengan wali kelas 4A',
    ]);

    $noteResponse->assertRedirect();
    expect($data['conversation']->fresh()->notes)->toBe('Perlu follow-up dengan wali kelas 4A');

    // Hapus percakapan
    $deleteResponse = $this->actingAs($data['admin'])->delete('/admin/asisten-ai/conversations/'.$data['conversation']->id);
    $deleteResponse->assertRedirect(route('admin.asisten-ai.index'));

    $this->assertDatabaseMissing('ai_conversations', ['id' => $data['conversation']->id]);
    $this->assertDatabaseMissing('ai_messages', ['id' => $data['message']->id]);
});
