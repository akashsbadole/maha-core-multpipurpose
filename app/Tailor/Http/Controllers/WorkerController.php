<?php

namespace App\Tailor\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Tailor\Models\Worker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkerController extends Controller
{
    public function index(): View
    {
        return view('tailor.workers.index', ['workers' => Worker::orderBy('name')->paginate(50)]);
    }

    public function create(): View
    {
        return view('tailor.workers.form', ['worker' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Worker::create($this->validated($request));

        return redirect()->route('tailor.workers.index')->with('status', __('messages.saved'));
    }

    public function edit(Worker $worker): View
    {
        return view('tailor.workers.form', ['worker' => $worker]);
    }

    public function update(Request $request, Worker $worker): RedirectResponse
    {
        $worker->update($this->validated($request));

        return redirect()->route('tailor.workers.index')->with('status', __('messages.saved'));
    }

    public function destroy(Worker $worker): RedirectResponse
    {
        if ($worker->orders()->exists() || $worker->items()->exists()) {
            return back()->with('error', __('tailor.worker_delete_blocked'));
        }

        $worker->delete();

        return redirect()->route('tailor.workers.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'piece_rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        return [
            'name' => trim($data['name']),
            'phone' => $data['phone'] ?? null,
            'piece_rate_paise' => Money::toPaise($data['piece_rate'] ?? 0),
        ];
    }
}
