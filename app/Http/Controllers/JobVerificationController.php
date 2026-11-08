<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class JobVerificationController extends Controller
{
    public function index()
    {
        $jobs = [
            ['id' => 1, 'company' => 'PT Batam Digital Solusi', 'title' => 'Laravel Fullstack Developer Intern', 'type' => 'Magang MBKM', 'status' => 'Menunggu'],
            ['id' => 2, 'company' => 'PT PLN Batam', 'title' => 'IT Infrastructure Support', 'type' => 'Full Time', 'status' => 'Menunggu'],
        ];

        return Inertia::render('Admin/JobVerifications', [
            'jobs' => $jobs
        ]);
    }
}