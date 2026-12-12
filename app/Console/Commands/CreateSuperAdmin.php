<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Console\Command;

class CreateSuperAdmin extends Command
{
    protected $signature = 'admin:create-super-admin {phone} {--name=Platform Admin} {--password=}';

    protected $description = 'Create or update the platform super admin login';

    public function handle(): int
    {
        $phone = Phone::normalize((string) $this->argument('phone'));

        if ($phone === null) {
            $this->error('Please enter a valid 10-digit Indian mobile number.');

            return self::FAILURE;
        }

        $name = trim((string) $this->option('name'));
        if ($name === '') {
            $name = trim((string) $this->ask('Name', 'Platform Admin'));
            if ($name === '') {
                $name = 'Platform Admin';
            }
        }

        $password = (string) $this->option('password');
        if ($password !== '') {
            if (strlen($password) < 8) {
                $this->error('Password must be at least 8 characters.');

                return self::FAILURE;
            }
        } else {
            $attempts = 0;
            do {
                $password = (string) $this->secret('Password');
                $attempts++;

                if (strlen($password) >= 8) {
                    break;
                }

                $this->error('Password must be at least 8 characters.');
            } while ($attempts < 3);

            if (strlen($password) < 8) {
                return self::FAILURE;
            }
        }

        $created = ! User::where('phone', $phone)->exists();

        $user = User::updateOrCreate(
            ['phone' => $phone],
            [
                'tenant_id' => null,
                'name' => $name,
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
                'permissions' => null,
                'password' => $password,
            ]
        );

        $this->info(($created ? 'Super admin created' : 'Super admin updated')
            . ": {$user->name} ({$user->phone}) role={$user->role} id={$user->id}");

        return self::SUCCESS;
    }
}
