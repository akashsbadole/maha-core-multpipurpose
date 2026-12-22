<?php

namespace App\Clinic\Http\Controllers;

use App\Clinic\Models\Department;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::withCount(['doctors', 'clinicServices'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(50);

        return view('clinic.departments.index', ['departments' => $departments]);
    }

    public function create(): View
    {
        return view('clinic.departments.form', ['department' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Department::create($this->validated($request));

        return redirect()->route('clinic.departments.index')->with('status', __('clinic.department_saved'));
    }

    public function edit(Department $department): View
    {
        return view('clinic.departments.form', ['department' => $department]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $department->update($this->validated($request));

        return redirect()->route('clinic.departments.index')->with('status', __('clinic.department_saved'));
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->doctors()->exists()
            || $department->clinicServices()->exists()
            || $department->appointments()->exists()
            || $department->visits()->exists()) {
            return back()->with('error', __('clinic.department_delete_blocked'));
        }

        $department->delete();

        return redirect()->route('clinic.departments.index')->with('status', __('clinic.department_deleted'));
    }

    /** @return array{name:string, description:?string, is_active:bool, sort_order:int} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => trim($data['name']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
