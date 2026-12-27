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
            CompanyBankAccountSeeder::class,
            SaasProductSeeder::class,
        ]);

        if (app()->isProduction()) {
            return;
        }

        $this->call([
            PublicContentSeeder::class,
            ExpenseCategorySeeder::class,
            MaintenancePackageSeeder::class,
        ]);
    }
}
