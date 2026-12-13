<?php

namespace App\Coaching\Services;

use App\Models\Tenant;
use App\Services\Pdf\PdfRenderer;
use App\Coaching\Models\Student;
use Illuminate\Support\Facades\App;

class StudentPdf
{
    public function __construct(
        private readonly PdfRenderer $renderer,
        private readonly ProgressService $progress,
    ) {
    }

    public function reportCard(Student $student, Tenant $tenant, string $locale = 'mr'): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            return $this->renderer->render(view('pdf.coaching-report', [
                'tenant' => $tenant,
                'data' => $this->progress->report($student),
            ])->render());
        } finally {
            App::setLocale($original);
        }
    }

    public function certificate(Student $student, Tenant $tenant, string $line1, string $line2, string $date, string $locale = 'mr'): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            $student->loadMissing(['party', 'enrollments.batch']);

            return $this->renderer->render(view('pdf.coaching-certificate', [
                'tenant' => $tenant,
                'student' => $student,
                'line1' => $line1,
                'line2' => $line2,
                'date' => $date,
            ])->render());
        } finally {
            App::setLocale($original);
        }
    }
}
