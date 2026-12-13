<?php

namespace App\Coaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Coaching\Models\Batch;
use App\Coaching\Models\Test;
use App\Coaching\Models\TestMark;
use App\Coaching\Services\ResultService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TestController extends Controller
{
    public function __construct(private readonly ResultService $results)
    {
    }

    public function index(): View
    {
        return view('coaching.tests.index', [
            'tests' => Test::with('batch')->orderByDesc('on_date')->orderByDesc('id')->paginate(50),
            'batches' => Batch::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer', Rule::exists('coaching_batches', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'name' => ['required', 'string', 'max:150'],
            'on_date' => ['required', 'date'],
            'max_marks' => ['required', 'numeric', 'min:0'],
        ]);

        $test = Test::create($data);

        return redirect()->route('coaching.tests.show', $test)->with('status', __('messages.saved'));
    }

    public function show(Test $test): View
    {
        $test->load('batch');
        $enrolled = \App\Coaching\Models\Enrollment::with('student')
            ->where('batch_id', $test->batch_id)
            ->where(fn ($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $test->on_date->toDateString()))
            ->whereDate('joined_on', '<=', $test->on_date->toDateString())
            ->get()->pluck('student');

        return view('coaching.tests.show', [
            'test' => $test,
            'students' => $enrolled,
            'marks' => $test->marks()->get()->keyBy('student_id'),
            'ranked' => $this->results->ranked($test),
        ]);
    }

    public function marks(Request $request, Test $test): RedirectResponse
    {
        $data = $request->validate([
            'marks' => ['required', 'array'],
            'marks.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach ($data['marks'] as $studentId => $marks) {
            if ($marks === null || $marks === '') {
                continue;
            }
            TestMark::updateOrCreate(
                ['test_id' => $test->id, 'student_id' => (int) $studentId],
                ['marks_obtained' => $marks],
            );
        }

        return back()->with('status', __('messages.saved'));
    }
}
