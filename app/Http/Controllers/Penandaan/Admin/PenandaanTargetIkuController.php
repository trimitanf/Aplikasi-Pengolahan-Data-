<?php

namespace App\Http\Controllers\Penandaan\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenandaanTargetIkuController extends Controller
{
    /**
     * Tampilkan laman target IKU pengawasan penandaan.
     */
    public function index(Request $request): View
    {
        return view('penandaan::admin.target_iku.index');
    }
}
