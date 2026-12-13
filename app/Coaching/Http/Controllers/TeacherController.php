<?php

namespace App\Coaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PayableService;
use App\Support\Money;
use App\Coaching\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeacherController extends Controller
{
    public function index(): View
    {
        return view('coaching.teachers.index', [
            'teachers' => Teacher::orderBy('name')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('coaching.teachers.form', ['teacher' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Teacher::create($this->validated($request));

        return redirect()->route('coaching.teachers.index')->with('status', __('messages.saved'));
    }

    public function edit(Teacher $teacher): View
    {
        return view('coaching.teachers.form', ['teacher' => $teacher]);
    }

    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        $teacher->update($this->validated($request));

        return redirect()->route('coaching.teachers.index')->with('status', __('messages.saved'));
    }

    public function payout(Request $request, Teacher $teacher, PayableService $payables): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['nullable', 'date'],
        ]);

        $amount = Money::toPaise($data['amount']);
        $payable = $payables->recordPayable($teacher, $amount, $data['paid_on'] ?? today()->toDateString(), null, __('coaching.teacher_pay'));
        $payables->recordOutboundPayment($teacher, $amount, [
            'method' => $data['method'], 'paid_on' => $data['paid_on'] ?? today()->toDateString(),
        ], $payable->id);

        return back()->with('status', __('coaching.payout_done'));
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        if ($teacher->batches()->exists() || $teacher->lectures()->exists()) {
            return back()->with('error', __('coaching.teacher_delete_blocked'));
        }
        $teacher->delete();

        return redirect()->route('coaching.teachers.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'pay_type' => ['required', Rule::in(Teacher::PAY_TYPES)],
            'pay' => ['required', 'numeric', 'min:0'],
        ]);

        return [
            'name' => trim($data['name']),
            'phone' => $data['phone'] ?? null,
            'pay_type' => $data['pay_type'],
            'pay_paise' => Money::toPaise($data['pay']),
        ];
    }
}
