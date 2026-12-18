<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            CompanySettingsSeeder::class,
            PublicContentSeeder::class,
            ExpenseCategorySeeder::class,
            MaintenancePackageSeeder::class,
        ]);
    }
}
