<?php

namespace App\Providers;

use App\Tenancy\TenantContext;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->singleton(\App\Services\Pdf\PdfRenderer::class, fn () => new \App\Services\Pdf\PdfRenderer(storage_path('app/mpdf'), resource_path('fonts')));
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination::default');
        Paginator::defaultSimpleView('pagination::simple-default');

        // @inr($paise) => ₹1,23,456.00
        Blade::directive('inr', fn (string $expression) => "<?php echo e(\\App\\Support\\Money::inr((int) ({$expression}))); ?>");
    }
}
