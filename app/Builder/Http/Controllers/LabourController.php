<?php

namespace App\Builder\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PayableService;
use App\Builder\Models\Attendance;
use App\Builder\Models\Project;
use App\Builder\Models\Worker;
use App\Builder\Services\LabourService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LabourController extends Controller
{
    public function __construct(private readonly LabourService $labour)
    {
    }

    public function attendance(Request $request): View
    {
        $projectId = (int) $request->query('project_id', 0);
        $date = (string) $request->query('date', today()->toDateString());

        $marked = $projectId > 0
            ? Attendance::where('project_id', $projectId)->whereDate('on_date', $date)->get()->keyBy('worker_id')
            : collect();

        return view('builder.labour.attendance', [
            'projects' => Project::orderBy('name')->get(),
            'projectId' => $projectId,
            'date' => $date,
            'workers' => Worker::orderBy('name')->get(),
            'marked' => $marked,
        ]);
    }

    public function mark(Request $request): RedirectResponse
    {
        $tid = app(TenantContext::class)->id();
        $data = $request->validate([
            'project_id' => ['required', 'integer', Rule::exists('builder_projects', 'id')->where('tenant_id', $tid)],
            'on_date' => ['required', 'date'],
            'rows' => ['required', 'array'],
            'rows.*.worker_id' => ['required', 'integer'],
            'rows.*.kind' => ['required', Rule::in(Attendance::KINDS)],
            'rows.*.qty' => ['nullable', 'numeric', 'min:0'],
            'rows.*.rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $project = Project::findOrFail($data['project_id']);
        DB::transaction(function () use ($data, $project) {
            foreach ($data['rows'] as $row) {
                if (empty($row['qty']) || (float) $row['qty'] <= 0) {
                    continue;
                }
                $worker = Worker::find($row['worker_id']);
                if (! $worker) {
                    continue;
                }
                $this->labour->markAttendance(
                    $worker, $project, $data['on_date'], $row['kind'], $row['qty'],
                    isset($row['rate']) && $row['rate'] !== '' ? \App\Support\Money::toPaise($row['rate']) : null,
                );
            }
        });

        return back()->with('status', __('messages.saved'));
    }

    public function wages(Request $request, PayableService $payables): View
    {
        $projectId = (int) $request->query('project_id', 0);
        $from = (string) $request->query('from', today()->startOfWeek()->toDateString());
        $to = (string) $request->query('to', today()->toDateString());
        $project = $projectId > 0 ? Project::find($projectId) : null;

        $sheet = [];
        $advances = [];
        if ($project) {
            $sheet = $this->labour->weeklySheet($project, $from, $to);
            foreach (Worker::orderBy('name')->get() as $worker) {
                $advances[$worker->id] = $payables->advance($worker);
            }
        }

        return view('builder.labour.wages', [
            'projects' => Project::orderBy('name')->get(),
            'project' => $project,
            'from' => $from, 'to' => $to,
            'sheet' => $sheet,
            'advances' => $advances,
            'workers' => Worker::orderBy('name')->get(),
        ]);
    }

    public function advance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'worker_id' => ['required', 'integer', Rule::exists('builder_workers', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date'],
        ]);

        $this->labour->workerAdvance(Worker::findOrFail($data['worker_id']), $data['amount'], $data['method'], $data['paid_on']);

        return back()->with('status', __('messages.saved'));
    }

    public function payout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'worker_id' => ['required', 'integer', Rule::exists('builder_workers', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date'],
        ]);

        $this->labour->payoutWorker(Worker::findOrFail($data['worker_id']), $data['amount'], $data['method'], $data['paid_on']);

        return back()->with('status', __('messages.saved'));
    }

    public function payVendor(Request $request): RedirectResponse
    {
        $tid = app(TenantContext::class)->id();
        $data = $request->validate([
            'vendor_party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tid)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date'],
        ]);

        app(PayableService::class)->recordOutboundPayment(
            \App\Models\Party::findOrFail($data['vendor_party_id']),
            \App\Support\Money::toPaise($data['amount']),
            ['method' => $data['method'], 'paid_on' => $data['paid_on']],
        );

        return back()->with('status', __('messages.saved'));
    }
}
