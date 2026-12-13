<?php

namespace App\Builder\Services;

use App\Support\WhatsAppLink;
use App\Builder\Models\DailyReport;
use App\Builder\Models\Project;
use Illuminate\Http\UploadedFile;

class DailyReportService
{
    /** @param array<int,UploadedFile> $photos */
    public function store(Project $project, string $date, ?string $notes, array $photos = []): DailyReport
    {
        $paths = [];
        foreach ($photos as $photo) {
            $paths[] = $photo->store('builder/reports', 'local');
        }

        return DailyReport::create([
            'project_id' => $project->id,
            'on_date' => $date,
            'notes' => $notes,
            'photo_paths' => $paths !== [] ? $paths : null,
        ]);
    }

    public function whatsappLink(DailyReport $report): ?string
    {
        $report->loadMissing('project.client');
        $client = $report->project->client;
        if (! $client) {
            return null;
        }

        return WhatsAppLink::to($client->phone, __('builder.report_msg', [
            'project' => $report->project->name,
            'date' => $report->on_date->format('d/m/Y'),
            'notes' => \Illuminate\Support\Str::limit((string) $report->notes, 200),
        ], 'mr'));
    }
}
