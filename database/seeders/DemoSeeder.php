<?php

namespace Database\Seeders;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/** Local demo data only:  php artisan db:seed --class=DemoSeeder   (login 9999999999 / password123) */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('DemoSeeder only runs in the local environment.');

            return;
        }

        $tenant = Tenant::create([
            'name' => 'डेमो ट्रेडर्स', 'slug' => 'demo-traders-' . substr(md5((string) microtime(true)), 0, 5),
            'business_type' => 'retail', 'phone' => '919999999999',
        ]);
        User::create(['tenant_id' => $tenant->id, 'name' => 'Demo Owner', 'phone' => '919999999999', 'role' => 'owner', 'password' => 'password123']);

        app(TenantContext::class)->run($tenant, function () {
            $invoices = app(InvoiceService::class);
            $payments = app(PaymentService::class);

            foreach ([['श्री. पाटील स्टोअर्स', '9822012345'], ['शिंदे किराणा', '9890012345'], ['देशमुख हार्डवेअर', '9923012345']] as [$name, $phone]) {
                $party = Party::create(['name' => $name, 'phone' => $phone]);
                $invoices->create($party, [
                    'issue_date' => now()->subDays(40)->toDateString(),
                    'due_date' => now()->subDays(25)->toDateString(),
                    'lines' => [['description' => 'माल', 'qty' => '10', 'rate' => '250', 'gst_rate' => '5']],
                ]);
            }

            $first = Party::orderBy('id')->first();
            $payments->record($first, 100000, ['method' => 'upi', 'paid_on' => now()->subDays(10)->toDateString(), 'reference' => 'UTR123']);
        });
    }
}
