<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\Student;
use App\Models\User;

class AiAuthorizationService
{
    /**
     * Memeriksa apakah wali berhak mengakses data anak tertentu.
     */
    public function canAccessStudent(User $user, Student|int $student): bool
    {
        if (! $user->isWali()) {
            return false;
        }

        $studentId = $student instanceof Student ? $student->id : (int) $student;

        return $user->students()->where('students.id', $studentId)->exists();
    }

    /**
     * Memeriksa apakah user berhak melihat log percakapan tertentu.
     */
    public function canViewConversation(User $user, AiConversation $conversation): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isWali()) {
            return $conversation->user_id === $user->id;
        }

        return false;
    }

    /**
     * Memeriksa apakah user berhak menghapus log percakapan.
     */
    public function canDeleteConversation(User $user, AiConversation $conversation): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isWali()) {
            return $conversation->user_id === $user->id;
        }

        return false;
    }

    /**
     * Memeriksa hak akses untuk halaman monitoring admin.
     */
    public function canAccessMonitoring(User $user): bool
    {
        return $user->isAdmin();
    }
}
