<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\AiMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class AdminAiMonitoringService
{
    /**
     * Mengambil statistik monitoring operasional AI untuk Admin.
     *
     * @return array<string, mixed>
     */
    public function getMonitoringStats(): array
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $msgAgg = AiMessage::query()
            ->selectRaw(
                'SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as today_count, '
                .'SUM(CASE WHEN error_code IS NOT NULL THEN 1 ELSE 0 END) as failed_count, '
                .'AVG(response_time_ms) as avg_ms',
                [$todayStart, $todayEnd]
            )
            ->first();

        $totalToday = (int) ($msgAgg->today_count ?? 0);
        $failedCount = (int) ($msgAgg->failed_count ?? 0);
        $avgResponseTime = (int) round($msgAgg->avg_ms ?? 0);

        $totalConversationsToday = AiConversation::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $noDataCount = AiMessage::query()
            ->where(function (Builder $query): void {
                $query->where('error_code', 'no_data')
                    ->orWhere('error_code', 'unpublished')
                    ->orWhere('answer', 'like', '%belum diterbitkan%')
                    ->orWhere('answer', 'like', '%belum tersedia%');
            })
            ->count();

        $latestMessage = AiMessage::query()->latest('id')->first(['id', 'created_at']);

        return [
            'is_enabled' => (bool) config('ai.enabled', false) && ! empty(config('ai.api_key')),
            'provider' => config('ai.provider', 'openai'),
            'model' => config('ai.model', 'gpt-4o-mini'),
            'rate_limit' => (int) config('ai.rate_limit_per_minute', 10),
            'questions_today' => $totalToday,
            'conversations_today' => $totalConversationsToday,
            'failed_count' => $failedCount,
            'no_data_count' => $noDataCount,
            'avg_response_time_ms' => $avgResponseTime,
            'last_active_at' => $latestMessage?->created_at?->diffForHumans() ?? 'Belum ada aktivitas',
        ];
    }

    /**
     * Mengambil daftar log percakapan dengan filter.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<AiConversation>
     */
    public function getFilteredConversations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = AiConversation::query()
            ->with(['user', 'student.enrollments.schoolClass', 'semester.academicYear', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->withCount('messages')
            ->orderByDesc('updated_at');

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', $term))
                    ->orWhereHas('student', fn ($s) => $s->where('name', 'like', $term)->orWhere('nis', 'like', $term))
                    ->orWhereHas('messages', fn ($m) => $m->where('message', 'like', $term)->orWhere('answer', 'like', $term));
            });
        }

        if (! empty($filters['student_id'])) {
            $query->where('student_id', (int) $filters['student_id']);
        }

        if (! empty($filters['semester_id'])) {
            $query->where('semester_id', (int) $filters['semester_id']);
        }

        if (! empty($filters['school_class_id'])) {
            $classId = (int) $filters['school_class_id'];
            $query->whereHas('student.enrollments', function ($q) use ($classId, $filters): void {
                $q->where('school_class_id', $classId);
                if (! empty($filters['semester_id'])) {
                    $q->where('semester_id', (int) $filters['semester_id']);
                }
            });
        }

        if (! empty($filters['date_filter'])) {
            match ($filters['date_filter']) {
                'today' => $query->whereDate('created_at', now()->toDateString()),
                '7days' => $query->where('created_at', '>=', now()->subDays(7)),
                '30days' => $query->where('created_at', '>=', now()->subDays(30)),
                default => null,
            };
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Mengambil detail percakapan lengkap.
     */
    public function getConversationDetail(AiConversation $conversation): AiConversation
    {
        return $conversation->load([
            'user',
            'student.enrollments.schoolClass',
            'semester.academicYear',
            'messages',
        ]);
    }

    /**
     * Tambah/update catatan internal admin pada percakapan.
     */
    public function updateAdminNote(AiConversation $conversation, ?string $note): bool
    {
        return $conversation->update([
            'notes' => $note,
        ]);
    }

    /**
     * Hapus log percakapan untuk kebijakan privasi.
     */
    public function deleteConversation(AiConversation $conversation): bool
    {
        return (bool) $conversation->delete();
    }
}
