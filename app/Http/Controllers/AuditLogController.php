<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->date('from')?->toDateString();
        $to = $request->date('to')?->toDateString();
        $userId = $request->filled('user_id') ? (int) $request->input('user_id') : null;
        $module = $request->input('module');
        $action = $request->input('action');
        $q = trim((string) $request->input('q', ''));

        $logs = AuditLog::with('user')
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->when($module, fn ($query) => $query->where('auditable_type', $module))
            ->when($action, fn ($query) => $query->where('action', $action))
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->when($q !== '', fn ($query) => $query->where('description', 'like', "%{$q}%"))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('audit_logs.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(),
            'modules' => AuditLog::MODULES,
            'actions' => AuditLog::ACTIONS,
            'from' => $from,
            'to' => $to,
        ]);
    }
}

