<?php

namespace App\Coaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Support\Money;
use App\Support\Phone;
use App\Coaching\Models\Batch;
use App\Coaching\Models\Enrollment;
use App\Coaching\Models\Student;
use App\Coaching\Support\StudentCsv;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(): View
    {
        return view('coaching.students.index', [
            'students' => Student::with(['party', 'enrollments.batch'])->orderBy('name')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('coaching.students.form', [
            'student' => null,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'batches' => Batch::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['nullable', 'date'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'batch_id' => ['nullable', 'integer', Rule::exists('coaching_batches', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'joined_on' => ['nullable', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'fee_due_day' => ['nullable', 'integer', 'min:1', 'max:31'],
        ]);

        $student = DB::transaction(function () use ($data) {
            $partyId = $data['party_id'] ?? null;
            if (! $partyId && filled($data['guardian_name'] ?? null)) {
                $phone = Phone::normalize($data['guardian_phone'] ?? null);
                $party = $phone
                    ? Party::where('phone', $phone)->first()
                    : null;
                $party ??= Party::create(['name' => trim($data['guardian_name']), 'phone' => $phone]);
                $partyId = $party->id;
            }
            if (! $partyId) {
                throw ValidationException::withMessages(['party_id' => __('coaching.guardian_required')]);
            }

            $student = Student::create([
                'party_id' => $partyId,
                'name' => trim($data['name']),
                'phone' => $data['phone'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'class_name' => $data['class_name'] ?? null,
            ]);

            if (! empty($data['batch_id'])) {
                Enrollment::create([
                    'student_id' => $student->id,
                    'batch_id' => $data['batch_id'],
                    'joined_on' => $data['joined_on'] ?? today()->toDateString(),
                    'discount_paise' => Money::toPaise($data['discount'] ?? 0),
                    'fee_due_day' => $data['fee_due_day'] ?? null,
                ]);
            }

            return $student;
        });

        return redirect()->route('coaching.students.index')->with('status', __('messages.saved'));
    }

    public function show(Student $student): View
    {
        $student->load(['party', 'enrollments.batch', 'testMarks.test']);

        return view('coaching.students.show', [
            'student' => $student,
            'batches' => Batch::orderBy('name')->get(),
        ]);
    }

    public function enroll(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer', Rule::exists('coaching_batches', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'joined_on' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'fee_due_day' => ['nullable', 'integer', 'min:1', 'max:31'],
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'batch_id' => $data['batch_id'],
            'joined_on' => $data['joined_on'],
            'discount_paise' => Money::toPaise($data['discount'] ?? 0),
            'fee_due_day' => $data['fee_due_day'] ?? null,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function importForm(): View
    {
        return view('coaching.students.import');
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate(['rows' => ['required', 'string', 'max:200000']]);
        $parsed = StudentCsv::parse($data['rows']);

        if ($parsed['errors'] !== []) {
            $messages = array_map(function (string $e) {
                [$line, $code] = array_pad(explode(':', $e, 2), 2, '');

                return $line . ': ' . ($code === 'bad_phone' ? __('coaching.import_bad_phone') : __('coaching.import_bad_row'));
            }, $parsed['errors']);

            return back()->withInput()->with('import_errors', $messages);
        }
        if ($parsed['rows'] === []) {
            throw ValidationException::withMessages(['rows' => __('coaching.import_empty')]);
        }

        $created = 0;
        DB::transaction(function () use ($parsed, &$created) {
            foreach ($parsed['rows'] as $row) {
                $party = null;
                if ($row['phone']) {
                    $party = Party::where('phone', $row['phone'])->first();
                }
                $party ??= Party::create(['name' => $row['name'], 'phone' => $row['phone']]);

                $student = Student::create([
                    'party_id' => $party->id,
                    'name' => $row['name'],
                    'phone' => $row['phone'],
                    'class_name' => $row['class_name'] !== '' ? $row['class_name'] : null,
                ]);
                $created++;

                if ($row['batch_name'] !== '') {
                    $batch = Batch::where('name', $row['batch_name'])->first();
                    if ($batch) {
                        Enrollment::create([
                            'student_id' => $student->id,
                            'batch_id' => $batch->id,
                            'joined_on' => today()->toDateString(),
                        ]);
                    }
                }
            }
        });

        return redirect()->route('coaching.students.index')->with('status', __('coaching.import_done', ['count' => $created]));
    }

    public function destroy(Student $student): RedirectResponse
    {
        if ($student->attendance()->exists() || $student->testMarks()->exists()) {
            return back()->with('error', __('coaching.student_delete_blocked'));
        }
        $student->enrollments()->delete();
        $student->delete();

        return redirect()->route('coaching.students.index')->with('status', __('messages.saved'));
    }
}
