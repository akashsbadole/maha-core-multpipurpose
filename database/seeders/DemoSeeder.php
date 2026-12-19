<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Local demo data only:  php artisan db:seed --class=DemoSeeder
 *  Delegates to DemoModuleSeeder (incremental). Logins: demo-retail owner
 *  919000000101 / RetailOwner@123, or platform admin 919000000900 /
 *  SuperAdmin@123. Use `php artisan demo:seed --reset` for a demo-only reset. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('DemoSeeder only runs in the local environment.');

            return;
        }

        $seeder = new DemoModuleSeeder();
        $seeder->setContainer($this->container)->setCommand($this->command);
        $seeder->run();
    }
}
