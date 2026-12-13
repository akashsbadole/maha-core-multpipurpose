<?php

namespace App\Coaching\Support;

/** Competition ranking ("1224"): equal marks share a rank, next rank skips. */
final class Rank
{
    /**
     * @param  array<int, float|int>  $marksById  id => marks
     * @return array<int, int> id => rank, input order preserved
     */
    public static function ranks(array $marksById): array
    {
        $sorted = $marksById;
        arsort($sorted);

        $ranks = [];
        $prevMarks = null;
        $prevRank = 0;
        $pos = 0;
        foreach ($sorted as $id => $marks) {
            $pos++;
            if ($prevMarks !== null && (float) $marks === (float) $prevMarks) {
                $ranks[$id] = $prevRank;
            } else {
                $ranks[$id] = $pos;
                $prevRank = $pos;
                $prevMarks = $marks;
            }
        }

        $out = [];
        foreach (array_keys($marksById) as $id) {
            $out[$id] = $ranks[$id];
        }

        return $out;
    }
}
