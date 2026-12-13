<?php

namespace App\Coaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Coaching\Models\Batch;
use App\Coaching\Models\Teacher;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BatchController extends Controller
{
    public function index(): View
    {
        return view('coaching.batches.index', [
            'batches' => Batch::with('teacher')->orderBy('name')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('coaching.batches.form', ['batch' => null, 'teachers' => Teacher::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Batch::create($this->validated($request));

        return redirect()->route('coaching.batches.index')->with('status', __('messages.saved'));
    }

    public function edit(Batch $batch): View
    {
        return view('coaching.batches.form', ['batch' => $batch, 'teachers' => Teacher::orderBy('name')->get()]);
    }

    public function update(Request $request, Batch $batch): RedirectResponse
    {
        $batch->update($this->validated($request));

        return redirect()->route('coaching.batches.index')->with('status', __('messages.saved'));
    }

    public function destroy(Batch $batch): RedirectResponse
    {
        if ($batch->enrollments()->exists()) {
            return back()->with('error', __('coaching.batch_delete_blocked'));
        }
        $batch->delete();

        return redirect()->route('coaching.batches.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'fee' => ['required', 'numeric', 'min:0'],
            'timing' => ['nullable', 'string', 'max:100'],
            'teacher_id' => ['nullable', 'integer', Rule::exists('coaching_teachers', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ]);

        return [
            'name' => trim($data['name']),
            'fee_paise' => Money::toPaise($data['fee']),
            'timing' => $data['timing'] ?? null,
            'teacher_id' => $data['teacher_id'] ?? null,
            'gst_rate' => $data['gst_rate'] ?? '0',
        ];
    }
}
