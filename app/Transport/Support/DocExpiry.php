<?php

namespace App\Transport\Support;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Pure vehicle-document alerts: given vehicles (models or plain arrays with
 * registration + the *_on date fields) and today's date, return one row per
 * document that is already expired or expires within the window.
 */
final class DocExpiry
{
    public const DOCS = ['insurance_on', 'fitness_on', 'permit_on', 'puc_on'];

    /**
     * @param  iterable<Model|array<string,mixed>>  $vehicles
     * @return array<int, array{vehicle_id:?int, registration:string, doc:string, expires_on:string, days_until:int, status:string}>
     */
    public static function alerts(iterable $vehicles, string|DateTimeInterface $today, int $windowDays = 30): array
    {
        $todayDate = $today instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($today)->setTime(0, 0)
            : new DateTimeImmutable($today);

        $rows = [];

        foreach ($vehicles as $vehicle) {
            $isModel = $vehicle instanceof Model;
            $registration = (string) ($isModel ? $vehicle->registration : ($vehicle['registration'] ?? ''));
            $vehicleId = $isModel ? (int) $vehicle->getKey() : (isset($vehicle['id']) ? (int) $vehicle['id'] : null);

            foreach (self::DOCS as $doc) {
                $value = $isModel ? $vehicle->{$doc} : ($vehicle[$doc] ?? null);
                if ($value === null || $value === '') {
                    continue;
                }

                $expiry = $value instanceof DateTimeInterface
                    ? DateTimeImmutable::createFromInterface($value)->setTime(0, 0)
                    : new DateTimeImmutable((string) $value);

                $diff = $todayDate->diff($expiry);
                $days = $diff->invert ? -(int) $diff->days : (int) $diff->days;

                if ($days < 0) {
                    $status = 'expired';
                } elseif ($days <= $windowDays) {
                    $status = 'due';
                } else {
                    continue;
                }

                $rows[] = [
                    'vehicle_id' => $vehicleId,
                    'registration' => $registration,
                    'doc' => $doc,
                    'expires_on' => $expiry->format('Y-m-d'),
                    'days_until' => $days,
                    'status' => $status,
                ];
            }
        }

        usort($rows, fn (array $a, array $b) => strcmp($a['expires_on'], $b['expires_on']));

        return $rows;
    }
}
