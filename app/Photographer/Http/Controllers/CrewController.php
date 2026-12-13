<?php

namespace App\Photographer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Photographer\Models\Crew;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CrewController extends Controller
{
    public function index(): View
    {
        return view('photographer.crew.index', [
            'crew' => Crew::orderBy('name')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('photographer.crew.form', ['crewMember' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Crew::create($this->validated($request));

        return redirect()->route('photographer.crew.index')->with('status', __('messages.saved'));
    }

    public function edit(Crew $crew): View
    {
        return view('photographer.crew.form', ['crewMember' => $crew]);
    }

    public function update(Request $request, Crew $crew): RedirectResponse
    {
        $crew->update($this->validated($request));

        return redirect()->route('photographer.crew.index')->with('status', __('messages.saved'));
    }

    public function destroy(Crew $crew): RedirectResponse
    {
        if ($crew->assignments()->exists()) {
            return back()->with('error', __('photographer.crew_delete_blocked'));
        }

        $crew->delete();

        return redirect()->route('photographer.crew.index')->with('status', __('messages.saved'));
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_note' => ['nullable', 'string', 'max:120'],
        ]);

        return [
            'name' => trim($data['name']),
            'phone' => $data['phone'] ?? null,
            'role_note' => $data['role_note'] ?? null,
        ];
    }
}
