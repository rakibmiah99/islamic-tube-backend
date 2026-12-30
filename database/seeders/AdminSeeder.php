<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('admin.password');

        if (! $password) {
            if (! app()->environment('local', 'testing')) {
                throw new RuntimeException('Set ADMIN_PASSWORD before seeding the admin account.');
            }

            $password = 'password';
        }

        // An existing admin keeps the password they already have.
        Admin::firstOrCreate(
            ['email' => config('admin.email')],
            ['name' => config('admin.name'), 'password' => $password],
        );
    }
}
