<?php

namespace App\Retail\Support;

use DateTimeImmutable;

/** Udhari ageing: how long money has been outstanding, counted from the invoice date. */
final class Aging
{
    public const BUCKETS = ['0-30', '31-60', '61-90', '90+'];

    public static function bucket(string $issueDate, string $today): string
    {
        $diff = (new DateTimeImmutable($issueDate))->diff(new DateTimeImmutable($today));
        $days = $diff->invert ? 0 : (int) $diff->days;

        return match (true) {
            $days <= 30 => '0-30',
            $days <= 60 => '31-60',
            $days <= 90 => '61-90',
            default => '90+',
        };
    }

    /**
     * @param  array<int, array{party_id:int, issue_date:string, due_paise:int}>  $openInvoices
     * @param  array<int,int>  $openingByParty  party id => opening balance (paise); a positive amount is
     *                                          old money with no invoice date, so it is counted as 90+
     * @return array<int, array{0-30:int, 31-60:int, 61-90:int, 90+:int, total:int}>  keyed by party id
     */
    public static function summarize(array $openInvoices, string $today, array $openingByParty = []): array
    {
        $blank = ['0-30' => 0, '31-60' => 0, '61-90' => 0, '90+' => 0, 'total' => 0];
        $out = [];

        foreach ($openInvoices as $row) {
            if ($row['due_paise'] <= 0) {
                continue;
            }
            $out[$row['party_id']] ??= $blank;
            $out[$row['party_id']][self::bucket($row['issue_date'], $today)] += $row['due_paise'];
            $out[$row['party_id']]['total'] += $row['due_paise'];
        }

        foreach ($openingByParty as $partyId => $opening) {
            if ($opening > 0) {
                $out[$partyId] ??= $blank;
                $out[$partyId]['90+'] += $opening;
                $out[$partyId]['total'] += $opening;
            }
        }

        return $out;
    }
}
