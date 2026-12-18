<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Hosting and Infrastructure',
            'Domain Registration',
            'Software Subscriptions',
            'Internet and Communication',
            'Office Rent',
            'Equipment',
            'Transportation',
            'Staff Expenses',
            'Marketing',
            'Other Operational Expenses',
        ];

        foreach ($categories as $name) {
            ExpenseCategory::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true],
            );
        }
    }
}
