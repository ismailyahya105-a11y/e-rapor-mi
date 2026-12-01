<?php

namespace App\Http\Controllers;

use App\Services\ReferenceDataCache;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaliDashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, ReferenceDataCache $cache): View
    {
        $activeSemester = $cache->activeSemester();

        $children = $request->user()->students()
            ->with([
                'enrollments' => function ($query) use ($activeSemester): void {
                    if ($activeSemester) {
                        $query->where('semester_id', $activeSemester->id)
                            ->with(['schoolClass', 'semester.academicYear']);
                    } else {
                        $query->with(['schoolClass', 'semester.academicYear']);
                    }
                },
                'reportPublications' => function ($query): void {
                    $query->select(['id', 'student_id', 'semester_id', 'published_at'])
                        ->with('semester.academicYear')
                        ->latest('published_at');
                },
            ])
            ->get();

        return view('wali.dashboard', [
            'children' => $children,
            'activeSemester' => $activeSemester,
        ]);
    }
}
