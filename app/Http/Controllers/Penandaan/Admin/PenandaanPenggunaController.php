<?php

namespace App\Http\Controllers\Penandaan\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenandaanPenggunaController extends Controller
{
    /**
     * Tampilkan daftar tim pengawasan penandaan (Admin & Evaluator Penandaan).
     */
    public function index(Request $request): View
    {
        $users = User::query()
            ->whereIn('role', ['admin_penandaan', 'evaluator_penandaan'])
            ->orderBy('role', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        return view('penandaan::admin.pengguna.index', [
            'users' => $users,
        ]);
    }
}
