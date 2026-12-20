<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltersAuditLogs;
use App\Models\AuditLog;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    use FiltersAuditLogs;

    public function index(Request $request, TenantContext $tenants): View
    {
        $tenantId = $tenants->id();
        $filters = $this->auditFilters($request);

        $query = AuditLog::query()
            ->where('tenant_id', $tenantId)
            ->with('user');
        $this->applyAuditFilters($query, $filters);

        $types = AuditLog::query()
            ->where('tenant_id', $tenantId)
            ->whereNotNull('auditable_type')
            ->distinct()
            ->orderBy('auditable_type')
            ->pluck('auditable_type')
            ->all();

        return view('audit.index', [
            'logs' => $query->orderByDesc('id')->paginate(30)->withQueryString(),
            'filters' => $filters,
            'types' => $types,
        ]);
    }
}
