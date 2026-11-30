<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\SecurityHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $entity = trim((string) $request->query('entity', ''));
        $search = SecurityHelper::sanitizeSearch($request->query('q', ''));

        $query = AuditLog::query()->with('user')->orderByDesc('created_at')->orderByDesc('id');

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($entity !== '') {
            $query->where('entity_type', $entity);
        }

        if (($like = SecurityHelper::likePattern($search)) !== null) {
            $query->where('description', 'like', $like);
        }

        return view('admin.audit-logs.index', [
            'logs' => $query->paginate(20)->withQueryString(),
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'entities' => AuditLog::query()->select('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type'),
            'action' => $action,
            'entity' => $entity,
            'search' => $search,
        ]);
    }
}
