<?php

namespace App\Coaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Coaching\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(): View
    {
        return view('coaching.enquiries.index', [
            'enquiries' => Enquiry::orderBy('follow_up_on')->orderByDesc('id')->paginate(50),
            'due' => Enquiry::due(today()->toDateString())->orderBy('follow_up_on')->get(),
        ]);
    }

    public function create(): View
    {
        return view('coaching.enquiries.form', ['enquiry' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Enquiry::create($this->validated($request));

        return redirect()->route('coaching.enquiries.index')->with('status', __('messages.saved'));
    }

    public function edit(Enquiry $enquiry): View
    {
        return view('coaching.enquiries.form', ['enquiry' => $enquiry]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $enquiry->update($this->validated($request));

        return redirect()->route('coaching.enquiries.index')->with('status', __('messages.saved'));
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();

        return redirect()->route('coaching.enquiries.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(Enquiry::STATUSES)],
            'follow_up_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return [
            'name' => trim($data['name']),
            'phone' => $data['phone'] ?? null,
            'class_name' => $data['class_name'] ?? null,
            'source' => $data['source'] ?? null,
            'status' => $data['status'],
            'follow_up_on' => $data['follow_up_on'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }
}
