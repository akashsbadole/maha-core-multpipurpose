<?php

namespace App\Catalogue\Http\Controllers;

use App\Catalogue\Models\Enquiry;
use App\Catalogue\Models\Entry;
use App\Catalogue\Services\EnquiryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function __construct(private EnquiryService $enquiries) {}

    public function index(Request $request): View
    {
        $query = Enquiry::with('entry')->orderByDesc('id');

        if ($request->boolean('due')) {
            $query->due();
        } elseif ($status = (string) $request->query('status', '')) {
            $query->where('status', $status);
        }
        if ($entryId = $request->query('entry')) {
            $query->where('catalogue_entry_id', $entryId);
        }

        return view('catalogue.enquiries.index', [
            'enquiries' => $query->paginate(25)->withQueryString(),
            'entries' => Entry::orderBy('profile_name')->pluck('profile_name', 'id'),
            'statuses' => Enquiry::STATUSES,
            'dueCount' => Enquiry::due()->count(),
            'filter' => $request->only(['status', 'entry', 'due']),
        ]);
    }

    public function create(): View
    {
        return view('catalogue.enquiries.create', [
            'entries' => Entry::orderBy('profile_name')->get(),
            'kinds' => Enquiry::KINDS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(Enquiry::KINDS)],
            'catalogue_entry_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $this->enquiries->logManual($data);

        return redirect()->route('catalogue.enquiries.index')->with('status', __('catalogue.enquiry_logged'));
    }

    public function show(Enquiry $enquiry): View
    {
        $enquiry->load(['entry', 'party']);

        return view('catalogue.enquiries.show', [
            'enquiry' => $enquiry,
            'statuses' => Enquiry::STATUSES,
            'whatsAppLink' => $this->enquiries->whatsAppReplyLink($enquiry),
        ]);
    }

    public function updateStatus(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Enquiry::STATUSES)],
            'follow_up_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $enquiry->update($data);

        return redirect()->route('catalogue.enquiries.show', $enquiry)->with('status', __('catalogue.status_saved'));
    }

    public function convert(Request $request, Enquiry $enquiry): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('parties.create'), 403);

        $this->enquiries->convert($enquiry);

        return redirect()->route('catalogue.enquiries.show', $enquiry)->with('status', __('catalogue.converted'));
    }
}
