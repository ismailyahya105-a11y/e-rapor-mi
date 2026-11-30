<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\GuardianStudent;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoWaliSeeder extends Seeder
{
    /**
     * Run the database seeds for demo guardian account.
     */
    public function run(): void
    {
        // 1. Akun Wali Demo
        $wali = User::query()->firstOrCreate(
            ['email' => 'wali@raportku.id'],
            [
                'name' => 'Bapak Ahmad Fauzi (Wali Murid)',
                'role' => 'wali',
                'password' => Hash::make('Password123!'),
                'email_verified_at' => now(),
            ]
        );

        $wali->update([
            'name' => 'Bapak Ahmad Fauzi (Wali Murid)',
            'role' => 'wali',
            'password' => Hash::make('Password123!'),
        ]);

        // 2. Data Contoh Siswa
        $student = Student::query()->firstOrCreate(
            ['nis' => '1001'],
            [
                'nisn' => '0123456789',
                'name' => 'Muhammad Faiz Al-Fatih',
                'gender' => 'Laki-laki',
                'birth_place' => 'Probolinggo',
                'birth_date' => '2016-05-15',
                'address' => 'Jl. Raya Kotaanyar No. 10',
                'status' => 'aktif',
            ]
        );

        // 3. Tautkan Siswa ke Kelas Aktif (Semester Aktif)
        $activeSemester = Semester::query()->where('is_active', true)->first();
        if (! $activeSemester) {
            $activeYear = AcademicYear::query()->where('is_active', true)->first()
                ?? AcademicYear::query()->first();
            $activeSemester = Semester::query()->where('academic_year_id', $activeYear?->id)->first();
        }

        if ($activeSemester) {
            $schoolClass = SchoolClass::query()
                ->where('academic_year_id', $activeSemester->academic_year_id)
                ->first();

            if ($schoolClass) {
                Enrollment::query()->firstOrCreate([
                    'student_id' => $student->id,
                    'semester_id' => $activeSemester->id,
                ], [
                    'school_class_id' => $schoolClass->id,
                ]);
            }
        }

        // 4. Hubungkan Akun Wali dengan Siswa
        GuardianStudent::query()->firstOrCreate([
            'user_id' => $wali->id,
            'student_id' => $student->id,
        ], [
            'relationship' => 'Ayah',
        ]);
    }
}
