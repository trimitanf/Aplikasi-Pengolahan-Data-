<?php

namespace App\Http\Controllers\Penandaan\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenandaanAturanStandarisasiController extends Controller
{
    /**
     * Tampilkan laman aturan standarisasi, pembersihan data, dan penarikan insight penandaan.
     */
    public function index(Request $request): View
    {
        return view('penandaan::admin.aturan_standarisasi.index');
    }
}
