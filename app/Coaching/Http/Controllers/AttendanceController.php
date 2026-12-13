<?php

namespace App\Coaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Coaching\Models\Attendance;
use App\Coaching\Models\Batch;
use App\Coaching\Models\Enrollment;
use App\Coaching\Services\AttendanceService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance)
    {
    }

    public function index(Request $request): View
    {
        $batchId = (int) $request->query('batch_id', 0);
        $date = (string) $request->query('date', today()->toDateString());

        $students = [];
        if ($batchId > 0) {
            $students = Enrollment::with('student')
                ->where('batch_id', $batchId)
                ->whereDate('joined_on', '<=', $date)
                ->where(fn ($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $date))
                ->get()->pluck('student');
        }

        $marked = Attendance::whereDate('on_date', $date)->when($batchId > 0, fn ($q) => $q->where('batch_id', $batchId))
            ->get()->keyBy('student_id');

        return view('coaching.attendance.index', [
            'batches' => Batch::orderBy('name')->get(),
            'batchId' => $batchId,
            'date' => $date,
            'students' => $students,
            'marked' => $marked,
            'absent' => $this->attendance->absentWithLinks($date),
            'low' => $this->attendance->lowAttendance(substr($date, 0, 7)),
        ]);
    }

    public function mark(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer', Rule::exists('coaching_batches', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'on_date' => ['required', 'date'],
            'present' => ['nullable', 'array'],
            'present.*' => ['integer'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer'],
        ]);

        $presentIds = collect($data['present'] ?? [])->map(fn ($v) => (int) $v)->all();
        $map = [];
        foreach ($data['student_ids'] as $id) {
            $map[(int) $id] = in_array((int) $id, $presentIds, true);
        }
        $this->attendance->mark((int) $data['batch_id'], $data['on_date'], $map);

        return back()->with('status', __('messages.saved'));
    }
}
