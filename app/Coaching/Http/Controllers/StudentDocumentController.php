<?php

namespace App\Coaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Pdf\PdfRenderer;
use App\Coaching\Models\Batch;
use App\Coaching\Models\Student;
use App\Coaching\Services\RolloverService;
use App\Coaching\Services\StudentPdf;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class StudentDocumentController extends Controller
{
    public function report(Student $student, StudentPdf $pdf, TenantContext $tenants): Response
    {
        abort_unless(PdfRenderer::available(), 503, __('messages.pdf_unavailable'));

        return response($pdf->reportCard($student, $tenants->get(), app()->getLocale()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="report-' . $student->id . '.pdf"',
        ]);
    }

    public function certificate(Request $request, Student $student, StudentPdf $pdf, TenantContext $tenants): Response
    {
        abort_unless(PdfRenderer::available(), 503, __('messages.pdf_unavailable'));
        $data = $request->validate([
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'date'],
        ]);

        return response($pdf->certificate(
            $student, $tenants->get(),
            $data['line1'], $data['line2'] ?? '',
            $data['date'] ?? today()->toDateString(),
            app()->getLocale(),
        ), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="certificate-' . $student->id . '.pdf"',
        ]);
    }

    public function readmit(Request $request, Student $student, RolloverService $rollover): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer', Rule::exists('coaching_batches', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'joined_on' => ['required', 'date'],
            'carry_discount' => ['nullable', 'boolean'],
        ]);

        try {
            $rollover->readmit($student, Batch::findOrFail($data['batch_id']), $data['joined_on'], $request->boolean('carry_discount', true));
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('coaching.readmitted'));
    }
}
