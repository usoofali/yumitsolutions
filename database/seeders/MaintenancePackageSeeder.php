<?php

namespace Database\Seeders;

use App\Models\MaintenancePackage;
use Illuminate\Database\Seeder;

class MaintenancePackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Basic Care',
                'slug' => 'basic-care',
                'description' => 'Essential maintenance coverage for websites and smaller business applications.',
                'features' => [
                    'Routine updates',
                    'Periodic backups',
                    'Basic troubleshooting',
                    'Agreed bug fixes',
                    'Basic system health checks',
                ],
                'default_monthly_price' => '75000.00',
                'default_annual_price' => '800000.00',
                'currency' => 'NGN',
                'sla_response_hours' => 48,
                'is_active' => true,
            ],
            [
                'name' => 'Professional Care',
                'slug' => 'professional-care',
                'description' => 'Comprehensive support, security reviews, and performance monitoring for growing organizations.',
                'features' => [
                    'Everything in Basic Care',
                    'Regular security reviews',
                    'Frequent automated backups',
                    'Performance monitoring',
                    'Priority technical support',
                    'Minor improvements',
                ],
                'default_monthly_price' => '150000.00',
                'default_annual_price' => '1600000.00',
                'currency' => 'NGN',
                'sla_response_hours' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Enterprise Care',
                'slug' => 'enterprise-care',
                'description' => 'Dedicated SLA support, proactive monitoring, and scheduled security assessments for mission-critical systems.',
                'features' => [
                    'Everything in Professional Care',
                    'Proactive 24/7 monitoring',
                    'Advanced recovery planning',
                    'Scheduled security assessments',
                    'Dedicated support arrangements',
                    'Planned system improvements',
                ],
                'default_monthly_price' => '350000.00',
                'default_annual_price' => '3800000.00',
                'currency' => 'NGN',
                'sla_response_hours' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            MaintenancePackage::query()->updateOrCreate(
                ['slug' => $pkg['slug']],
                $pkg,
            );
        }
    }
}
