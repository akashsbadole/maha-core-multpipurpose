<?php

namespace App\Coaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Coaching\Models\Batch;
use App\Coaching\Models\Homework;
use App\Coaching\Models\Notice;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(): View
    {
        return view('coaching.notices.index', [
            'batches' => Batch::orderBy('name')->get(),
            'notices' => Notice::with('batch')->orderByDesc('on_date')->orderByDesc('id')->paginate(30),
            'homework' => Homework::with('batch')->orderBy('due_on')->orderByDesc('id')->paginate(30),
        ]);
    }

    public function storeNotice(Request $request): RedirectResponse
    {
        $data = $request->validate($this->batchRules() + [
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'on_date' => ['required', 'date'],
        ]);
        Notice::create($data);

        return back()->with('status', __('messages.saved'));
    }

    public function storeHomework(Request $request): RedirectResponse
    {
        $data = $request->validate($this->batchRules() + [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_on' => ['nullable', 'date'],
        ]);
        $data['batch_id'] = (int) $data['batch_id'];
        Homework::create($data);

        return back()->with('status', __('messages.saved'));
    }

    public function destroyNotice(Notice $notice): RedirectResponse
    {
        $notice->delete();

        return back()->with('status', __('messages.saved'));
    }

    public function destroyHomework(Homework $homework): RedirectResponse
    {
        $homework->delete();

        return back()->with('status', __('messages.saved'));
    }

    private function batchRules(): array
    {
        return [
            'batch_id' => ['nullable', 'integer', Rule::exists('coaching_batches', 'id')->where('tenant_id', app(TenantContext::class)->id())],
        ];
    }
}
