<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['academic_year_id', 'grade_level', 'name'])]
class SchoolClass extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return BelongsToMany<Student, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'enrollments');
    }

    /**
     * @return HasMany<SubjectAssignment, $this>
     */
    public function subjectAssignments(): HasMany
    {
        return $this->hasMany(SubjectAssignment::class);
    }

    /**
     * @return BelongsToMany<Subject, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_assignments');
    }

    /**
     * Normalize name: if input is 'Kelas 4' or '4', normalize to '4'.
     *
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            set: function ($value) {
                $val = trim((string) $value);
                if (preg_match('/^kelas\s*([1-6])$/i', $val, $matches)) {
                    return $matches[1];
                }

                return $val;
            }
        );
    }

    /**
     * Format class label centrally (e.g. 'Kelas 1' s.d. 'Kelas 6').
     */
    public static function formatName(int|string|null $gradeLevel, ?string $name = null): string
    {
        $level = (int) ($gradeLevel ?: filter_var($name, FILTER_SANITIZE_NUMBER_INT));
        if ($level >= 1 && $level <= 6) {
            return "Kelas {$level}";
        }

        $clean = trim((string) ($name ?? $gradeLevel));
        if ($clean === '') {
            return 'Kelas -';
        }

        return str_starts_with($clean, 'Kelas ') ? $clean : "Kelas {$clean}";
    }

    /**
     * Centralized display name attribute: returns exactly 'Kelas 1' to 'Kelas 6'.
     */
    public function getDisplayNameAttribute(): string
    {
        return self::formatName($this->grade_level, $this->name);
    }
}
