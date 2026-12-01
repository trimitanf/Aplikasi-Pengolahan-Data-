<?php

namespace App\Http\Controllers\Penandaan\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenandaanReportEvaluatorController extends Controller
{
    /**
     * Tampilkan laman report evaluator pengawasan penandaan.
     */
    public function index(Request $request): View
    {
        return view('penandaan::admin.report_evaluator.index');
    }
}
