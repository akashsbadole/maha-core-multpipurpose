<?php

namespace App\Salon\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Salon\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('salon.staff.index', ['staff' => Staff::orderBy('name')->paginate(50)]);
    }

    public function create(): View
    {
        return view('salon.staff.form', ['staffMember' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Staff::create($this->validated($request));

        return redirect()->route('salon.staff.index')->with('status', __('messages.saved'));
    }

    public function edit(Staff $staff): View
    {
        return view('salon.staff.form', ['staffMember' => $staff]);
    }

    public function update(Request $request, Staff $staff): RedirectResponse
    {
        $staff->update($this->validated($request));

        return redirect()->route('salon.staff.index')->with('status', __('messages.saved'));
    }

    public function destroy(Staff $staff): RedirectResponse
    {
        if ($staff->lines()->exists() || $staff->appointments()->exists()) {
            return back()->with('error', __('salon.staff_delete_blocked'));
        }
        $staff->delete();

        return redirect()->route('salon.staff.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'commission_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'working_hours' => ['nullable', 'string', 'max:1000'],
        ]);

        return [
            'name' => trim($data['name']),
            'phone' => $data['phone'] ?? null,
            'commission_pct' => $data['commission_pct'] ?? 0,
            'working_hours' => $data['working_hours'] ?? null,
        ];
    }
}
