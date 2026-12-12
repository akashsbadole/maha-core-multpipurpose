<?php

namespace App\Http\Controllers;

use App\Services\SummaryService;
use App\Support\DateInput;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SummaryController extends Controller
{
    public function index(Request $request, SummaryService $service, TenantContext $tenants): View
    {
        $tenant = $tenants->get();
        $date = DateInput::pastOrToday($request->query('date'), today()->toDateString());
        $data = $service->build($date, $tenant->business_type);

        $label = \Illuminate\Support\Carbon::parse($date)->format('d/m/Y');
        $lines = [
            $tenant->name . ' — ' . $label,
            __('summary.billed') . ': ' . $data['billed_count'] . ' · ' . Money::inr($data['billed_paise']),
            __('summary.collected') . ': ' . Money::inr($data['collected_paise'])
                . ($data['by_method'] ? ' (' . collect($data['by_method'])->map(fn ($v, $m) => __('messages.method_' . $m) . ' ' . Money::inr($v))->implode(', ') . ')' : ''),
            __('summary.new_udhari') . ': ' . Money::inr($data['still_due_paise']),
            __('summary.receivable') . ': ' . Money::inr($data['receivable_paise']),
            __('summary.overdue') . ': ' . Money::inr($data['overdue_paise']),
        ];
        foreach ($data['top_debtors'] as $d) {
            $lines[] = '• ' . $d['name'] . ': ' . Money::inr($d['balance_paise']);
        }
        foreach ($data['extras'] as $e) {
            $lines[] = __('summary.x_' . $e['key']) . ': ' . $e['value'];
        }

        $text = implode("\n", $lines);
        $phone = $request->user()->phone;

        return view('summary.index', [
            'data' => $data,
            'date' => $date,
            'shareLink' => $phone ? 'https://wa.me/' . $phone . '?text=' . rawurlencode($text) : null,
        ]);
    }
}
