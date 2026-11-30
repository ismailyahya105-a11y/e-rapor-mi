<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;

class AiConversationLogger
{
    /**
     * Catat interaksi pesan tanya jawab AI ke database.
     */
    public function log(
        User $user,
        string $message,
        string $answer,
        ?Student $student = null,
        ?Semester $semester = null,
        ?string $contextSummary = null,
        ?string $sourcePeriod = null,
        ?int $responseTimeMs = null,
        ?string $errorCode = null,
        string $status = 'completed'
    ): AiMessage {
        // Cari percakapan aktif hari ini untuk user, student, dan semester terkait, atau buat baru
        $conversation = AiConversation::query()
            ->where('user_id', $user->id)
            ->where('student_id', $student?->id)
            ->where('semester_id', $semester?->id)
            ->whereDate('created_at', now()->toDateString())
            ->first();

        if (! $conversation) {
            $conversation = AiConversation::create([
                'user_id' => $user->id,
                'role' => $user->role ?? 'wali',
                'student_id' => $student?->id,
                'semester_id' => $semester?->id,
                'provider' => config('ai.provider', 'openai'),
                'model' => config('ai.model', 'gpt-4o-mini'),
                'status' => $status,
            ]);
        } else {
            $conversation->update([
                'status' => $status,
            ]);
        }

        return AiMessage::create([
            'ai_conversation_id' => $conversation->id,
            'sender_type' => $user->role ?? 'user',
            'message' => $message,
            'answer' => $answer,
            'context_summary' => $contextSummary,
            'source_period' => $sourcePeriod,
            'response_time_ms' => $responseTimeMs,
            'error_code' => $errorCode,
        ]);
    }
}
