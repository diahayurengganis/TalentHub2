<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Inertia\Inertia;

class StudentController extends Controller
{
    public function index()
    {
        $students = Student::query()
            ->with('profile')
            ->orderBy('name')
            ->get();

        return Inertia::render('Landing/StudentDirectory', [
            'students' => $students,
        ]);
    }
}