<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ErrorIssue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ErrorController extends Controller
{
    public function index(Request $request): View
    {
        $query = ErrorIssue::with('tenant')->orderByRaw("CASE status WHEN 'unresolved' THEN 0 WHEN 'resolved' THEN 1 ELSE 2 END");

        if ($status = (string) $request->query('status', '')) {
            $query->where('status', $status);
        }

        $issues = $query->orderByDesc('occurrences')->orderByDesc('last_seen_at')->paginate(25)->withQueryString();

        return view('admin.errors.index', [
            'issues' => $issues,
            'statuses' => ErrorIssue::STATUSES,
            'filterStatus' => $status,
        ]);
    }

    public function show(ErrorIssue $error): View
    {
        $error->load(['tenant', 'user']);

        return view('admin.errors.show', compact('error'));
    }

    public function update(Request $request, ErrorIssue $error): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(ErrorIssue::STATUSES)]]);
        $error->update(['status' => $data['status']]);

        return redirect()->route('admin.errors.show', $error)->with('status', __('support.errors_status_saved'));
    }
}
