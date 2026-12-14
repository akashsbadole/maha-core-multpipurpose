<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = now();

        $usersByRole = array_fill_keys(User::ROLES, 0);
        foreach (User::query()->selectRaw('role, count(*) as aggregate')->groupBy('role')->pluck('aggregate', 'role') as $role => $count) {
            if (array_key_exists($role, $usersByRole)) {
                $usersByRole[$role] = (int) $count;
            }
        }

        $tenantsByType = array_fill_keys(Tenant::TYPES, 0);
        foreach (Tenant::query()->selectRaw('business_type, count(*) as aggregate')->groupBy('business_type')->pluck('aggregate', 'business_type') as $type => $count) {
            if (array_key_exists($type, $tenantsByType)) {
                $tenantsByType[$type] = (int) $count;
            }
        }

        $stats = [
            'total_tenants' => Tenant::count(),
            'active_tenants' => Tenant::where('is_active', true)->count(),
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'inactive_users' => User::where('is_active', false)->count(),
            'super_admins' => User::where('role', User::ROLE_SUPER_ADMIN)->count(),
        ];

        $data = array_merge($stats, [
            'stats' => $stats,
            'users_by_role' => $usersByRole,
            'tenants_by_type' => $tenantsByType,
            'trials_ending_soon' => Tenant::where('is_active', true)
                ->whereBetween('trial_ends_at', [$now, $now->copy()->addDays(7)])
                ->orderBy('trial_ends_at')
                ->limit(10)
                ->get(),
            'recent_tenants' => Tenant::latest()->limit(5)->get(),
            'recent_users' => User::with('tenant')->latest()->limit(5)->get(),
            'open_tickets' => \Illuminate\Support\Facades\Schema::hasTable('support_tickets') ? app(\App\Services\SupportService::class)->adminOpenCount() : 0,
            'unresolved_errors' => \Illuminate\Support\Facades\Schema::hasTable('error_issues') ? \App\Models\ErrorIssue::unresolved()->count() : 0,
        ]);

        return view('admin.dashboard', $data);
    }
}
