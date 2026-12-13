<?php

namespace App\Builder\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Builder\Models\DailyReport;
use App\Builder\Models\Expense;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Private-disk photo download (tenant-scoped via the owning models). */
class FileController extends Controller
{
    public function show(string $path): BinaryFileResponse
    {
        $found = Expense::where('bill_photo_path', $path)->exists()
            || DailyReport::whereJsonContains('photo_paths', $path)->exists();

        abort_unless($found, 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->download(Storage::disk('local')->path($path));
    }
}
