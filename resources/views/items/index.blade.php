@extends('layouts.app')
@section('title', 'Items / Services')
@section('content')
<div class="page-head">
    <div>
        <h1>Items / Services</h1>
        <p class="muted">Reusable items for faster invoice creation.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn secondary" href="{{ route('items.index', array_merge(request()->query(), ['export' => 'csv'])) }}">Export CSV</a>
    </div>
</div>

<form method="get" class="actions no-print" style="align-items:center;flex-wrap:wrap;margin-bottom:1rem">
    <label class="visually-hidden" for="q">Search</label>
    <input id="q" name="q" value="{{ $q ?? '' }}" placeholder="Search name / HSN" style="max-width:320px">
    <button class="btn secondary" type="submit">Search</button>
    <a class="btn secondary" href="{{ route('items.index') }}">Clear</a>
</form>

<details class="card no-print" style="margin:.75rem 0">
    <summary style="cursor:pointer;font-weight:700">Import items (CSV)</summary>
    <form method="post" action="{{ route('items.import-csv') }}" enctype="multipart/form-data" style="margin-top:.75rem;display:flex;gap:.75rem;flex-wrap:wrap;align-items:end">
        @csrf
        <div><label for="item_csv">CSV file</label><input id="item_csv" type="file" name="csv" accept=".csv,text/csv" required></div>
        <button class="btn secondary" type="submit">Import CSV</button>
    </form>
    <p class="muted" style="margin:.5rem 0 0">Columns: Name, Description, HSN/SAC, Unit, Rate (INR), GST %, Active. Existing names are skipped.</p>
</details>

<form class="card" method="post" action="{{ route('items.store') }}" style="margin-bottom:1rem">
    @csrf
    <h2 style="margin-top:0">Add item</h2>
    <div class="row">
        <div><label>Name *</label><input name="name" required maxlength="120" value="{{ old('name') }}"></div>
        <div><label>Category</label><input name="category" maxlength="60" value="{{ old('category') }}" placeholder="e.g. Service / Product"></div>
        <div><label>Description</label><input name="description" maxlength="200" value="{{ old('description') }}"></div>
        <div><label>HSN/SAC</label><input name="hsn_sac_code" maxlength="8" value="{{ old('hsn_sac_code') }}"></div>
        <div><label>Unit</label><input name="unit" maxlength="20" value="{{ old('unit', 'nos') }}"></div>
        <div><label>Rate (₹) *</label><input name="rate" type="number" step="0.01" min="0" required value="{{ old('rate', '0') }}"></div>
        <div><label>GST %</label><input name="gst_percent" type="number" step="0.01" min="0" max="100" value="{{ old('gst_percent', '0') }}"></div>
    </div>
    <label style="display:flex;gap:.5rem;align-items:center;margin-top:.5rem"><input type="checkbox" name="is_active" value="1" checked> Active</label>
    <div class="actions"><button class="btn">Save item</button></div>
</form>

<div class="card">
    <div class="table-scroll">
        <table>
            <thead><tr><th>Name</th><th>Category</th><th>Description</th><th>HSN/SAC</th><th>Unit</th><th class="right">Rate</th><th class="right">GST %</th><th>Active</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <form method="post" action="{{ route('items.update', $item) }}">
                        @csrf @method('PUT')
                        <td><input name="name" value="{{ $item->name }}" required maxlength="120"></td>
                        <td><input name="category" value="{{ $item->category }}" maxlength="60"></td>
                        <td><input name="description" value="{{ $item->description }}" maxlength="200"></td>
                        <td><input name="hsn_sac_code" value="{{ $item->hsn_sac_code }}" maxlength="8"></td>
                        <td><input name="unit" value="{{ $item->unit }}" maxlength="20"></td>
                        <td class="right"><input name="rate" type="number" step="0.01" min="0" value="{{ \App\Support\Money::fromPaise($item->rate_paise) }}" style="width:110px"></td>
                        <td class="right"><input name="gst_percent" type="number" step="0.01" min="0" max="100" value="{{ $item->gst_percent }}" style="width:90px"></td>
                        <td><input type="checkbox" name="is_active" value="1" @checked($item->is_active)></td>
                        <td style="white-space:nowrap">
                            <button class="btn secondary" type="submit">Save</button>
                    </form>
                            <form method="post" action="{{ route('items.destroy', $item) }}" style="display:inline" onsubmit="return confirm('Delete item?')">
                                @csrf @method('DELETE')
                                <button class="btn secondary" type="submit" style="color:#b42318">Delete</button>
                            </form>
                        </td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted">No items yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem">{{ $items->links() }}</div>
</div>
@endsection
