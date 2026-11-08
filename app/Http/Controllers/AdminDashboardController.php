<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminDashboardController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Overview', [
            'stats' => [
                'total_students' => Student::count(),
                'pending_verifications' => StudentProfile::where('status', 'pending')->count() ?? 1,
                'total_partners' => 12,
                'active_jobs' => 8,
            ]
        ]);
    }
}