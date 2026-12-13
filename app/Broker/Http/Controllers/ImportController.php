<?php

namespace App\Broker\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Broker\Models\Lead;
use App\Broker\Support\LeadCsv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function form(): View
    {
        return view('broker.leads.import');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['rows' => ['required', 'string', 'max:200000']]);
        $parsed = LeadCsv::parse($data['rows']);

        if ($parsed['errors'] !== []) {
            $messages = array_map(fn (string $e) => explode(':', $e)[0] . ': ' . __('broker.import_bad_row'), $parsed['errors']);

            return back()->withInput()->with('import_errors', $messages);
        }
        if ($parsed['rows'] === []) {
            throw ValidationException::withMessages(['rows' => __('broker.import_empty')]);
        }

        $created = 0;
        DB::transaction(function () use ($parsed, &$created) {
            foreach ($parsed['rows'] as $row) {
                // Portals often repeat numbers — duplicates are skipped, not fatal here.
                if (Lead::where('phone', $row['phone'])->exists()) {
                    continue;
                }
                Lead::create([
                    'name' => $row['name'],
                    'phone' => $row['phone'],
                    'intent' => $row['intent'],
                    'budget_max_paise' => $row['budget_max'] !== '' && is_numeric($row['budget_max']) ? Money::toPaise($row['budget_max']) : null,
                    'locality' => $row['locality'] !== '' ? $row['locality'] : null,
                    'bhk' => $row['bhk'] !== '' ? $row['bhk'] : null,
                    'source' => $row['source'] !== '' ? $row['source'] : 'import',
                    'stage' => 'new',
                ]);
                $created++;
            }
        });

        return redirect()->route('broker.leads.index')->with('status', __('broker.import_done', ['count' => $created]));
    }
}
