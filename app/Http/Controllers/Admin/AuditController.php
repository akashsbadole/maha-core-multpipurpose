<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\FiltersAuditLogs;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    use FiltersAuditLogs;

    public function index(Request $request): View
    {
        $filters = $this->auditFilters($request, true);

        $query = AuditLog::query()->with(['tenant', 'user']);
        $this->applyAuditFilters($query, $filters);

        $types = AuditLog::query()
            ->whereNotNull('auditable_type')
            ->distinct()
            ->orderBy('auditable_type')
            ->pluck('auditable_type')
            ->all();

        return view('admin.audit.index', [
            'logs' => $query->orderByDesc('id')->paginate(30)->withQueryString(),
            'filters' => $filters,
            'types' => $types,
            'tenants' => Tenant::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
