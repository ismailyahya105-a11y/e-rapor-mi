<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentChatbotPolicy
{
    /**
     * Determine whether the user can chat with AI regarding the student's report data.
     */
    public function chat(User $user, Student $student): bool
    {
        if ($user->isWali()) {
            return $user->students()->where('students.id', $student->id)->exists();
        }

        return false;
    }
}
