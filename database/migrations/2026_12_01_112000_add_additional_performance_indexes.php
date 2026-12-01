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
        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role'], 'idx_users_role');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->index(['status', 'name'], 'idx_students_status_name');
            $table->index(['name'], 'idx_students_name');
        });

        Schema::table('subject_assignments', function (Blueprint $table): void {
            $table->index(['semester_id', 'school_class_id'], 'idx_subject_assignments_semester_class');
        });

        Schema::table('report_drafts', function (Blueprint $table): void {
            $table->index(['enrollment_id'], 'idx_report_drafts_enrollment');
        });

        Schema::table('report_publications', function (Blueprint $table): void {
            $table->index(['student_id', 'published_at'], 'idx_report_publications_student_published');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('report_publications', function (Blueprint $table): void {
            $table->dropIndex('idx_report_publications_student_published');
        });

        Schema::table('report_drafts', function (Blueprint $table): void {
            $table->dropIndex('idx_report_drafts_enrollment');
        });

        Schema::table('subject_assignments', function (Blueprint $table): void {
            $table->dropIndex('idx_subject_assignments_semester_class');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex('idx_students_name');
            $table->dropIndex('idx_students_status_name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('idx_users_role');
        });
    }
};
