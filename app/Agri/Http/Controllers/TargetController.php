<?php

namespace App\Agri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Support\Money;
use App\Agri\Models\Product;
use App\Agri\Models\Season;
use App\Agri\Models\Target;
use App\Agri\Services\TargetService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TargetController extends Controller
{
    public function index(TargetService $service): View
    {
        $targets = Target::with(['company', 'season'])->orderByDesc('id')->paginate(30);

        return view('agri.targets.index', [
            'targets' => $targets,
            'progress' => $targets->getCollection()->mapWithKeys(fn (Target $t) => [$t->id => $service->progress($t)]),
            'companies' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'seasons' => Season::orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tid = app(TenantContext::class)->id();
        $data = $request->validate([
            'company_party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tid)],
            'season_id' => ['nullable', 'integer', Rule::exists('agri_seasons', 'id')->where('tenant_id', $tid)],
            'category' => ['nullable', Rule::in(Product::CATEGORIES)],
            'target_qty' => ['nullable', 'numeric', 'min:0'],
            'target_amount' => ['nullable', 'numeric', 'min:0'],
            'scheme_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        Target::create([
            'company_party_id' => $data['company_party_id'],
            'season_id' => $data['season_id'] ?? null,
            'category' => $data['category'] ?? null,
            'target_qty' => $data['target_qty'] ?? null,
            'target_amount_paise' => isset($data['target_amount']) ? Money::toPaise($data['target_amount']) : null,
            'scheme_notes' => $data['scheme_notes'] ?? null,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Target $target): RedirectResponse
    {
        $target->delete();

        return back()->with('status', __('messages.saved'));
    }
}
