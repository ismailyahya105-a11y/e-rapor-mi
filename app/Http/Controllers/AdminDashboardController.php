<?php

namespace App\Http\Controllers;

use App\Services\ReferenceDataCache;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(ReferenceDataCache $cache): View
    {
        $activeSemester = $cache->activeSemester();
        $activeAcademicYear = $activeSemester?->academicYear ?? $cache->activeAcademicYear();
        $stats = $cache->adminDashboardStats();

        return view('admin.dashboard', [
            'adminCount' => $stats['adminCount'],
            'waliCount' => $stats['waliCount'],
            'userCount' => $stats['userCount'],
            'studentsCount' => $stats['studentsCount'],
            'activeStudentsCount' => $stats['activeStudentsCount'],
            'classesCount' => $stats['classesCount'],
            'activeSubjectsCount' => $stats['activeSubjectsCount'],
            'activeSemester' => $activeSemester,
            'activeAcademicYear' => $activeAcademicYear,
            'activeEnrollmentCount' => $stats['activeEnrollmentCount'],
            'recentStudents' => $stats['recentStudents'],
        ]);
    }
}
