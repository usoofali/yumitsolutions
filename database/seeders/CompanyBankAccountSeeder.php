<?php

namespace Database\Seeders;

use App\Models\CompanyBankAccount;
use Illuminate\Database\Seeder;

class CompanyBankAccountSeeder extends Seeder
{
    public function run(): void
    {
        CompanyBankAccount::withTrashed()->firstOrCreate(
            ['account_number' => '3000137593', 'currency' => 'NGN'],
            [
                'label' => 'Corporate NGN Account',
                'bank_name' => 'GT Bank Plc',
                'account_name' => 'YUM IT SOLUTIONS LTD',
                'account_type' => 'Current',
                'is_default' => true,
                'is_active' => true,
            ],
        );

        CompanyBankAccount::withTrashed()->firstOrCreate(
            ['account_number' => '210195588566', 'currency' => 'USD'],
            [
                'label' => 'USD Checking Account',
                'bank_name' => 'Lead',
                'account_name' => 'Aliyu Yusuf',
                'account_type' => 'Checking',
                'routing_number' => '101019644',
                'wire_routing_number' => '101019644',
                'bank_address' => '1801 Main St., Kansas City, MO 64108',
                'is_default' => true,
                'is_active' => true,
            ],
        );
    }
}
