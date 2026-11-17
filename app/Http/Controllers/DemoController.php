<?php

namespace App\Http\Controllers;

use App\Services\DemoDataService;

class DemoController extends Controller
{
    public function __construct(private readonly DemoDataService $demo)
    {
    }

    public function load()
    {
        try {
            $this->demo->load();

            return back()->with('success', 'Data demo berhasil dimuat. HPP default, 12 baris pesanan contoh, dan data iklan sudah tersedia.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memuat data demo: '.$e->getMessage());
        }
    }
}
