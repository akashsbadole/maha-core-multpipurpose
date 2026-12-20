<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait FiltersAuditLogs
{
    /**
     * @return array{event: string, type: string, q: string, from: string, to: string, tenant_id?: int|null}
     */
    protected function auditFilters(Request $request, bool $includeTenant = false): array
    {
        $event = (string) $request->query('event', '');
        $type = trim((string) $request->query('type', ''));
        $q = trim((string) $request->query('q', ''));
        $from = $this->validAuditDate((string) $request->query('from', ''));
        $to = $this->validAuditDate((string) $request->query('to', ''));

        $filters = [
            'event' => in_array($event, AuditLog::EVENTS, true) ? $event : '',
            'type' => Str::limit($type, 190, ''),
            'q' => Str::limit($q, 120, ''),
            'from' => $from,
            'to' => $to,
        ];

        if ($includeTenant) {
            $tenant = $request->query('tenant_id');
            $filters['tenant_id'] = is_numeric($tenant) && (int) $tenant > 0 ? (int) $tenant : null;
        }

        return $filters;
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @param  array<string, mixed>  $filters
     */
    protected function applyAuditFilters(Builder $query, array $filters): void
    {
        $query
            ->when(($filters['event'] ?? '') !== '', fn (Builder $q) => $q->where('event', $filters['event']))
            ->when(($filters['type'] ?? '') !== '', fn (Builder $q) => $q->where('auditable_type', $filters['type']))
            ->when(($filters['q'] ?? '') !== '', function (Builder $q) use ($filters): void {
                $like = '%' . $filters['q'] . '%';
                $q->where(function (Builder $inner) use ($like): void {
                    $inner->where('actor_name', 'like', $like)
                        ->orWhere('auditable_label', 'like', $like)
                        ->orWhere('auditable_type', 'like', $like)
                        ->orWhere('event', 'like', $like)
                        ->orWhere('ip_address', 'like', $like);
                });
            })
            ->when(($filters['from'] ?? '') !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when(($filters['to'] ?? '') !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->when(! empty($filters['tenant_id']), fn (Builder $q) => $q->where('tenant_id', (int) $filters['tenant_id']));
    }

    private function validAuditDate(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return ($date !== false && $date->format('Y-m-d') === $value) ? $value : '';
    }
}
