<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ReportCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View|StreamedResponse
    {
        $query = DB::table('audit_logs as a')->leftJoin('users as u', 'u.user_id', '=', 'a.user_id')
            ->when($request->filled('action'), fn ($q) => $q->where('a.action', $request->string('action')->toString()))
            ->orderByDesc('a.audit_id');
        if ($request->boolean('export')) {
            Gate::authorize('audit.export');

            return ReportCsv::download('audit-log.csv', ['Waktu', 'Pengguna', 'Aksi', 'Entitas', 'ID', 'Deskripsi'],
                $query->select('a.created_at', 'u.name', 'a.action', 'a.entity_name', 'a.entity_id', 'a.description')->cursor());
        }

        return view('admin.audit', ['logs' => $query->paginate(25, ['a.*', 'u.name'])->withQueryString(),
            'actions' => DB::table('audit_logs')->distinct()->orderBy('action')->pluck('action')]);
    }
}
