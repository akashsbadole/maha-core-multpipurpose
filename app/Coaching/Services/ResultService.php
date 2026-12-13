<?php

namespace App\Coaching\Services;

use App\Coaching\Models\Test;
use App\Coaching\Support\Rank;
use App\Support\Money;
use App\Support\WhatsAppLink;

class ResultService
{
    /** @return array<int, array{mark: \App\Coaching\Models\TestMark, rank:int, link:?string}> keyed by mark id, marks desc */
    public function ranked(Test $test): array
    {
        $test->loadMissing('batch');
        $marks = $test->marks()->with(['student.party'])->orderByDesc('marks_obtained')->orderBy('id')->get();
        $ranks = Rank::ranks($marks->mapWithKeys(fn ($m) => [$m->id => (float) $m->marks_obtained])->all());

        $out = [];
        foreach ($marks as $mark) {
            $guardian = $mark->student?->party;
            $out[$mark->id] = [
                'mark' => $mark,
                'rank' => $ranks[$mark->id],
                'link' => $guardian ? WhatsAppLink::to($guardian->phone, __('coaching.result_msg', [
                    'name' => $mark->student?->name ?? '',
                    'test' => $test->name,
                    'marks' => rtrim(rtrim((string) $mark->marks_obtained, '0'), '.'),
                    'max' => rtrim(rtrim((string) $test->max_marks, '0'), '.'),
                    'rank' => $ranks[$mark->id],
                ], 'mr')) : null,
            ];
        }

        return $out;
    }
}
