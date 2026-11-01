<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class PartnerManagementController extends Controller
{
    public function index()
    {
        $partners = [
            ['id' => 1, 'name' => 'PT Batam Digital Solusi', 'sector' => 'Software House', 'status' => 'Active', 'email' => 'hr@batamdigital.com'],
            ['id' => 2, 'name' => 'PT PLN Batam', 'sector' => 'Energy & Utility', 'status' => 'Active', 'email' => 'recruitment@plnbatam.com'],
            ['id' => 3, 'name' => 'Infinite Studios', 'sector' => 'Animation & Tech', 'status' => 'Pending', 'email' => 'talent@infinitestudios.id'],
        ];

        return Inertia::render('Admin/Partners', [
            'partners' => $partners
        ]);
    }
}