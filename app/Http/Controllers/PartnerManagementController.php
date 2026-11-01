<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class PartnerManagementController extends Controller
{
    // Menampilkan daftar mitra
    public function index()
    {
        // Contoh data sementara atau ambil dari database model Partner
        $partners = [
            ['id' => 1, 'name' => 'PT Batam Digital Solusi', 'sector' => 'Software House', 'email' => 'hr@batamdigital.com', 'status' => 'active'],
            ['id' => 2, 'name' => 'PT PLN Batam', 'sector' => 'Energy & Utility', 'email' => 'recruitment@plnbatam.com', 'status' => 'active'],
            ['id' => 3, 'name' => 'Infinite Studios', 'sector' => 'Animation & Tech', 'email' => 'talent@infinitestudios.id', 'status' => 'pending'],
        ];

        return Inertia::render('Admin/Partners', [
            'partners' => $partners
        ]);
    }

    // 🌟 TAMBAHKAN METHOD MANAGE INI UNTUK MENGATASI ERROR
    public function manage($id)
    {
        // Di sini kamu bisa mengambil data mitra berdasarkan ID dari database
        // Untuk sementara kita kembalikan response atau inertia view kelola mitra
        return Inertia::render('Admin/PartnerManage', [
            'partnerId' => $id
        ]);
    }
}