<?php

namespace App\Http\Controllers\Penandaan\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenandaanKamusKategoriController extends Controller
{
    /**
     * Tampilkan laman kamus kategori dan master data pengawasan penandaan.
     */
    public function index(Request $request): View
    {
        return view('penandaan::admin.kamus_kategori.index');
    }
}
