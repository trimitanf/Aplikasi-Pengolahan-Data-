<?php

namespace App\Http\Controllers\Iklan;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        if (! Schema::hasTable('audit_logs')) {
            return view('iklan::audit_log.index', [
                'logs' => new LengthAwarePaginator([], 0, 25),
                'modules' => collect(),
                'actions' => collect(),
                'cari' => $request->query('cari'),
                'filterModule' => $request->query('module'),
                'filterAction' => $request->query('action'),
                'tableMissing' => true,
            ]);
        }
        $query = AuditLog::query()->latest('created_at')->latest('id');

        if ($request->filled('cari')) {
            $keyword = '%'.trim((string) $request->query('cari')).'%';
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', $keyword)
                    ->orWhere('action', 'like', $keyword)
                    ->orWhere('description', 'like', $keyword)
                    ->orWhere('ip_address', 'like', $keyword);
            });
        }

        if ($request->filled('module')) {
            $query->where('module', $request->query('module'));
        }

        if ($request->filled('action')) {
            $query->where('action', $request->query('action'));
        }

        $logs = $query->paginate(25)->withQueryString();

        $modules = AuditLog::select('module')->distinct()->orderBy('module')->pluck('module');
        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('iklan::audit_log.index', [
            'logs' => $logs,
            'modules' => $modules,
            'actions' => $actions,
            'cari' => $request->query('cari'),
            'filterModule' => $request->query('module'),
            'filterAction' => $request->query('action'),
        ]);
    }
}
