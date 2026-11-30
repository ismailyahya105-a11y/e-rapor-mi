<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->index(['semester_id', 'school_class_id'], 'idx_enrollments_semester_class');
        });

        Schema::table('student_attendances', function (Blueprint $table): void {
            $table->index(['semester_id', 'school_class_id', 'date'], 'idx_attendances_semester_class_date');
            $table->index(['student_id', 'semester_id'], 'idx_attendances_student_semester');
        });

        Schema::table('student_assessment_scores', function (Blueprint $table): void {
            $table->index(['subject_assignment_id'], 'idx_scores_subject_assignment');
        });

        Schema::table('student_activities', function (Blueprint $table): void {
            $table->index(['student_id', 'semester_id'], 'idx_activities_student_semester');
        });

        Schema::table('student_achievements', function (Blueprint $table): void {
            $table->index(['student_id', 'semester_id'], 'idx_achievements_student_semester');
        });

        Schema::table('student_extracurriculars', function (Blueprint $table): void {
            $table->index(['student_id', 'semester_id'], 'idx_extracurriculars_student_semester');
        });

        Schema::table('homeroom_notes', function (Blueprint $table): void {
            $table->index(['school_class_id', 'semester_id'], 'idx_homeroom_notes_class_semester');
        });

        Schema::table('student_attitude_ratings', function (Blueprint $table): void {
            $table->index(['semester_id', 'attitude_aspect_id'], 'idx_attitude_ratings_semester_aspect');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_attitude_ratings', function (Blueprint $table): void {
            $table->dropIndex('idx_attitude_ratings_semester_aspect');
        });

        Schema::table('homeroom_notes', function (Blueprint $table): void {
            $table->dropIndex('idx_homeroom_notes_class_semester');
        });

        Schema::table('student_extracurriculars', function (Blueprint $table): void {
            $table->dropIndex('idx_extracurriculars_student_semester');
        });

        Schema::table('student_achievements', function (Blueprint $table): void {
            $table->dropIndex('idx_achievements_student_semester');
        });

        Schema::table('student_activities', function (Blueprint $table): void {
            $table->dropIndex('idx_activities_student_semester');
        });

        Schema::table('student_assessment_scores', function (Blueprint $table): void {
            $table->dropIndex('idx_scores_subject_assignment');
        });

        Schema::table('student_attendances', function (Blueprint $table): void {
            $table->dropIndex('idx_attendances_semester_class_date');
            $table->dropIndex('idx_attendances_student_semester');
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropIndex('idx_enrollments_semester_class');
        });
    }
};
