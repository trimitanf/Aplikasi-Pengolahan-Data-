<?php

namespace App\Http\Controllers\Penandaan\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class PenandaanTargetIkuController extends Controller
{
    /**
     * Tampilkan laman target IKU pengawasan penandaan.
     */
    public function index(Request $request): View
    {
        return view('penandaan::admin.target_iku.index', [
            'items' => DB::table('penandaan_targets')->orderByDesc('id')->paginate(30),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => 'required|integer|between:1900,2200',
            'indikator' => 'required|string|max:150',
            'target' => 'required|numeric|min:0|max:999999999999.99|decimal:0,2',
            'satuan' => 'required|string|max:30',
        ]);
        DB::table('penandaan_targets')->upsert([$data], ['tahun', 'indikator']);

        return back()->with('success', 'Data tersimpan.');
    }

    public function destroy(int $id): RedirectResponse
    {
        abort_unless(DB::table('penandaan_targets')->where('id', $id)->delete(), 404);

        return back()->with('success', 'Data dihapus.');
    }
}
