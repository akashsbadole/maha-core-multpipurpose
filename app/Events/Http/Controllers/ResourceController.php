<?php

namespace App\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Events\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResourceController extends Controller
{
    public function index(): View
    {
        return view('events.resources.index', ['resources' => Resource::orderBy('name')->paginate(50)]);
    }

    public function create(): View
    {
        return view('events.resources.form', ['resource' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Resource::create($this->validated($request));

        return redirect()->route('events.resources.index')->with('status', __('messages.saved'));
    }

    public function edit(Resource $resource): View
    {
        return view('events.resources.form', ['resource' => $resource]);
    }

    public function update(Request $request, Resource $resource): RedirectResponse
    {
        $resource->update($this->validated($request));

        return redirect()->route('events.resources.index')->with('status', __('messages.saved'));
    }

    public function destroy(Resource $resource): RedirectResponse
    {
        if ($resource->bookings()->exists()) {
            return back()->with('error', __('events.resource_delete_blocked'));
        }
        $resource->delete();

        return redirect()->route('events.resources.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::in(Resource::KINDS)],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => trim($data['name']),
            'kind' => $data['kind'],
            'capacity' => $data['capacity'] ?? null,
            'active' => $request->boolean('active'),
        ];
    }
}
