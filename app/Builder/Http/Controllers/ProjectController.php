<?php

namespace App\Builder\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Payment;
use App\Support\Money;
use App\Builder\Models\Budget;
use App\Builder\Models\Milestone;
use App\Builder\Models\Project;
use App\Builder\Models\StockEntry;
use App\Builder\Models\Worker;
use App\Builder\Services\DailyReportService;
use App\Builder\Services\ExpenseService;
use App\Builder\Services\MilestoneService;
use App\Builder\Services\ProjectReportService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class ProjectController extends Controller
{
    public function index(): View
    {
        return view('builder.projects.index', [
            'projects' => Project::with('client')->orderByDesc('id')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('builder.projects.form', [
            'project' => null,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'client_party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'contract' => ['nullable', 'numeric', 'min:0'],
        ]);

        $project = Project::create([
            'name' => trim($data['name']),
            'client_party_id' => $data['client_party_id'] ?? null,
            'contract_paise' => Money::toPaise($data['contract'] ?? 0),
        ]);

        return redirect()->route('builder.projects.show', $project)->with('status', __('messages.saved'));
    }

    public function show(Project $project, ProjectReportService $reports, DailyReportService $reportService): View
    {
        $project->load([
            'client', 'budgets', 'expenses.vendor', 'expenses.payable',
            'milestones.invoice', 'milestones.runningBills.invoice', 'boqItems', 'stockEntries', 'reports',
        ]);
        $summary = $reports->summary($project);

        $links = [];
        foreach ($project->reports as $report) {
            $links[$report->id] = $reportService->whatsappLink($report);
        }

        $client = $project->client;
        $balance = $client ? (int) Party::withBalance()->whereKey($client->id)->value('balance_paise') : 0;

        return view('builder.projects.show', [
            'project' => $project,
            'summary' => $summary,
            'balance' => $balance,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'workers' => Worker::orderBy('name')->get(),
            'reportLinks' => $links,
        ]);
    }

    public function budgets(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'budgets' => ['required', 'array'],
            'budgets.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach (Project::HEADS as $head) {
            Budget::updateOrCreate(
                ['project_id' => $project->id, 'head' => $head],
                ['budget_paise' => Money::toPaise($data['budgets'][$head] ?? 0)],
            );
        }

        return back()->with('status', __('messages.saved'));
    }

    public function expense(Request $request, Project $project, ExpenseService $service): RedirectResponse
    {
        $tid = app(TenantContext::class)->id();
        $data = $request->validate([
            'head' => ['required', Rule::in(Project::HEADS)],
            'vendor_party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tid)],
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'spent_on' => ['required', 'date'],
            'paid_now' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'bill_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
        ]);

        try {
            $service->record(
                $project, $data['head'],
                ! empty($data['vendor_party_id']) ? Party::findOrFail($data['vendor_party_id']) : null,
                $data['label'], $data['amount'], $data['spent_on'],
                $data['paid_now'] ?? 0, $data['method'] ?? 'cash',
                $request->file('bill_photo'),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function milestone(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_on' => ['nullable', 'date'],
            'tds_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gst_rate' => ['nullable', Rule::in(\App\Support\InvoiceCalculator::ALLOWED_GST)],
        ]);

        Milestone::create([
            'project_id' => $project->id, 'label' => trim($data['label']),
            'amount_paise' => Money::toPaise($data['amount']), 'due_on' => $data['due_on'] ?? null,
            'tds_pct' => $data['tds_pct'] ?? 0, 'tds_paise' => 0,
            'gst_rate' => $data['gst_rate'] ?? '0',
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function invoiceMilestone(Request $request, Project $project, Milestone $milestone, MilestoneService $service): RedirectResponse
    {
        abort_unless($milestone->project_id === $project->id, 404);
        $data = $request->validate(['issue_date' => ['required', 'date']]);

        try {
            $service->invoiceMilestone($milestone, $data['issue_date']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function stock(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'item_name' => ['required', 'string', 'max:120'],
            'direction' => ['required', Rule::in(StockEntry::DIRECTIONS)],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'unit' => ['nullable', 'string', 'max:30'],
            'on_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        StockEntry::create([
            'project_id' => $project->id,
            'item_name' => trim($data['item_name']),
            'direction' => $data['direction'],
            'qty' => $data['qty'],
            'unit' => $data['unit'] ?? null,
            'on_date' => $data['on_date'],
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function report(Request $request, Project $project, DailyReportService $service): RedirectResponse
    {
        $data = $request->validate([
            'on_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
        ]);

        $service->store($project, $data['on_date'], $data['notes'] ?? null, $request->file('photos', []));

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();

        return redirect()->route('builder.projects.index')->with('status', __('messages.saved'));
    }
}
