<?php

namespace App\Console\Commands;

use Database\Seeders\DemoModuleSeeder;
use Illuminate\Console\Command;

class DemoSeedCommand extends Command
{
    protected $signature = 'demo:seed
        {--reset : Wipe demo-* tenants and reseed them}';

    protected $description = 'Seed comprehensive local/testing demo data for the core platform and all modules';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Demo data can only be seeded in local or testing environments.');

            return self::FAILURE;
        }

        $seeder = app()->makeWith(DemoModuleSeeder::class, ['reset' => (bool) $this->option('reset')]);
        $seeder->setContainer($this->laravel)->setCommand($this);
        $seeder->run();

        return self::SUCCESS;
    }
}