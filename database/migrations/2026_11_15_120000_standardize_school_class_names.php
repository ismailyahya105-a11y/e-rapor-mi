<?php

use App\Models\ReportDraft;
use App\Models\SchoolClass;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            // 1. Standardize all school_classes names to their grade_level (1-6)
            $classes = SchoolClass::query()->get();
            foreach ($classes as $class) {
                $targetName = (string) $class->grade_level;
                if ($class->name !== $targetName) {
                    $class->update(['name' => $targetName]);
                }
            }

            // 2. Refresh report_drafts snapshots with standardized class names
            $drafts = ReportDraft::query()->get();
            foreach ($drafts as $draft) {
                $snapshot = $draft->snapshot;
                if (is_array($snapshot) && isset($snapshot['enrollment'])) {
                    $grade = $snapshot['enrollment']['grade_level'] ?? null;
                    $currentName = $snapshot['enrollment']['class_name'] ?? null;
                    $standardName = SchoolClass::formatName($grade, $currentName);

                    $snapshot['enrollment']['class_name'] = $standardName;
                    $draft->snapshot = $snapshot;
                    $draft->source_fingerprint = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
                    $draft->save();
                }
            }
        });
    }

    public function down(): void
    {
        // Safe no-op: keeping standardized names maintains system consistency.
    }
};
