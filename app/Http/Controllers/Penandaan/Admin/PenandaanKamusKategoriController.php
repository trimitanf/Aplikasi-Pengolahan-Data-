<?php

namespace App\Http\Controllers\Penandaan\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PenandaanKamusKategoriController extends Controller
{
    /**
     * Tampilkan laman kamus kategori dan master data pengawasan penandaan.
     */
    public function index(Request $request): View
    {
        return view('penandaan::admin.kamus_kategori.index', [
            'items' => DB::table('penandaan_categories')->orderByDesc('id')->paginate(30),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'alias' => 'required|string|max:150|not_in:-',
            'kategori' => 'required|in:Mayor,Minor,TIE',
        ]);
        $data['alias'] = Str::lower(Str::squish($data['alias']));
        DB::table('penandaan_categories')->upsert([$data], ['alias']);

        return back()->with('success', 'Data tersimpan.');
    }

    public function destroy(int $id): RedirectResponse
    {
        abort_unless(DB::table('penandaan_categories')->where('id', $id)->delete(), 404);

        return back()->with('success', 'Data dihapus.');
    }
}
