<?php

namespace App\Providers;

use App\Services\Pdf\PdfRenderer;
use App\Tenancy\TenantContext;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->singleton(PdfRenderer::class, fn () => new PdfRenderer(storage_path('app/mpdf'), resource_path('fonts')));
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination::default');
        Paginator::defaultSimpleView('pagination::simple-default');

        // @inr($paise) => ₹1,23,456.00
        Blade::directive('inr', fn (string $expression) => "<?php echo e(\\App\\Support\\Money::inr((int) ({$expression}))); ?>");

        // @inr1($paise) => ₹1,23,456.0
        Blade::directive('inr1', fn (string $expression) => "<?php echo e(\\App\\Support\\Money::inr1((int) ({$expression}))); ?>");
    }
}
