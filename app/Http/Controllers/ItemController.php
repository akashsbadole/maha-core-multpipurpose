<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = Item::query()
            ->when($q !== '', function ($qq) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $qq->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('category', 'like', $like)->orWhere('description', 'like', $like)->orWhere('hsn_sac_code', 'like', $like));
            })
            ->orderBy('name');

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($query) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Name', 'Category', 'Description', 'HSN/SAC', 'Unit', 'Rate (INR)', 'GST %', 'Active']);
                foreach ($query->cursor() as $it) {
                    fputcsv($out, [$it->name, $it->category, $it->description, $it->hsn_sac_code, $it->unit, Money::fromPaise($it->rate_paise), $it->gst_percent, $it->is_active ? '1' : '0']);
                }
                fclose($out);
            }, 'items.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $items = $query->paginate(50)->withQueryString();
        return view('items.index', compact('items', 'q'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:200'],
            'hsn_sac_code' => ['nullable', 'string', 'regex:/^\d{4}(?:\d{2}){0,2}$/'],
            'unit' => ['nullable', 'string', 'max:20'],
            'rate' => ['required', 'numeric', 'min:0'],
            'gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Item::create([
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'description' => $data['description'] ?? null,
            'hsn_sac_code' => $data['hsn_sac_code'] ?? null,
            'unit' => $data['unit'] ?: 'nos',
            'rate_paise' => Money::toPaise((float) $data['rate']),
            'gst_percent' => $data['gst_percent'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:200'],
            'hsn_sac_code' => ['nullable', 'string', 'regex:/^\d{4}(?:\d{2}){0,2}$/'],
            'unit' => ['nullable', 'string', 'max:20'],
            'rate' => ['required', 'numeric', 'min:0'],
            'gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $item->update([
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'description' => $data['description'] ?? null,
            'hsn_sac_code' => $data['hsn_sac_code'] ?? null,
            'unit' => $data['unit'] ?: 'nos',
            'rate_paise' => Money::toPaise((float) $data['rate']),
            'gst_percent' => $data['gst_percent'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Item $item): RedirectResponse
    {
        $item->delete();
        return back()->with('status', __('messages.deleted'));
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        if (! $handle) return back()->with('error', 'Could not read CSV file.');
        $header = fgetcsv($handle);
        if (! $header) { fclose($handle); return back()->with('error', 'CSV file is empty.'); }
        $map = [];
        foreach ($header as $i => $col) { $map[preg_replace('/[^a-z0-9]+/', '_', strtolower(trim((string)$col)))] = $i; }
        $get = function(array $row, array $keys) use ($map): string { foreach ($keys as $k) { if (isset($map[$k], $row[$map[$k]])) return trim((string)$row[$map[$k]]); } return ''; };

        $created=0; $skipped=0;
        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                if (count(array_filter($row, fn($v)=>trim((string)$v)!==''))===0) continue;
                $name = $get($row, ['name','item_name','service_name']);
                if ($name==='') { $skipped++; continue; }
                $exists = Item::whereRaw('LOWER(name)=?', [strtolower($name)])->exists();
                if ($exists) { $skipped++; continue; }
                $rate = (float) str_replace([',','₹',' '], '', $get($row, ['rate_inr','rate','price']));
                $gst = $get($row, ['gst_percent','gst','tax_percent']);
                Item::create([
                    'name' => $name,
                    'category' => $get($row, ['category']) ?: null,
                    'description' => $get($row, ['description']) ?: null,
                    'hsn_sac_code' => $get($row, ['hsn_sac','hsn_sac_code','hsn']) ?: null,
                    'unit' => $get($row, ['unit']) ?: 'nos',
                    'rate_paise' => Money::toPaise($rate),
                    'gst_percent' => $gst === '' ? 0 : (float)$gst,
                    'is_active' => $get($row, ['active','is_active']) === '0' ? false : true,
                ]);
                $created++;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack(); fclose($handle);
            return back()->with('error', 'Import failed: '.$e->getMessage());
        }
        fclose($handle);
        return back()->with('status', "Imported {$created} items. Skipped {$skipped}.");
    }
}
