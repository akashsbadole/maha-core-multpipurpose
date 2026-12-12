<?php

namespace App\Society\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Society\Models\Notice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(): View
    {
        return view('society.notices.index', [
            'notices' => Notice::orderByDesc('pinned')->orderByDesc('posted_on')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('society.notices.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $notice = Notice::create($this->validated($request));

        return redirect()->route('society.notices.show', $notice)->with('status', __('messages.saved'));
    }

    public function edit(Notice $notice): View
    {
        return view('society.notices.edit', ['notice' => $notice]);
    }

    public function update(Request $request, Notice $notice): RedirectResponse
    {
        $notice->update($this->validated($request));

        return redirect()->route('society.notices.show', $notice)->with('status', __('messages.saved'));
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'posted_on' => ['required', 'date'],
            'pinned' => ['nullable', 'boolean'],
        ]);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'posted_on' => $data['posted_on'],
            'pinned' => $request->boolean('pinned'),
        ];
    }

    public function show(Notice $notice): View
    {
        $text = $notice->title . "\n\n" . $notice->body . "\n\n— " . app(\App\Tenancy\TenantContext::class)->get()?->name;

        return view('society.notices.show', [
            'notice' => $notice,
            'shareLink' => 'https://wa.me/?text=' . rawurlencode($text),
        ]);
    }

    public function destroy(Notice $notice): RedirectResponse
    {
        $notice->delete();

        return redirect()->route('society.notices.index')->with('status', __('messages.saved'));
    }
}
