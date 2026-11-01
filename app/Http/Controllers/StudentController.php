<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use App\Models\StudentProfile;

class StudentController extends Controller
{
    public function index()
    {
        // Ambil data mahasiswa yang sedang login (sesuaikan dengan guard auth kamu)
        $student = Auth::guard('student')->user() ?? Auth::user();

        if ($student) {
            // Pastikan profil otomatis dibuat/diambil berdasarkan id_mhs (NIM)
            StudentProfile::firstOrCreate(
                ['id_mhs' => $student->id],
                [
                    'profile' => '-',
                    'gpa' => 0.00,
                    'personal_email' => '-',
                    'profile_picture' => 'default.jpg',
                    'address' => '-',
                    'phone' => '-',
                    'skill' => '-',
                ]
            );
        }

        return Inertia::render('Student/Dashboard');
    }
}