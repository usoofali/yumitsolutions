<?php

namespace Database\Seeders;

use App\Models\SaasProduct;
use Illuminate\Database\Seeder;

class SaasProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'slug' => 'advanced-college-management-system',
                'name' => 'Advanced College Management System',
                'target_audience' => 'Colleges of Education & Health',
                'description' => 'A comprehensive academic and administrative SaaS platform engineered for Colleges of Education and Health — covering admissions, student records, course registration, results, transcripts, fee billing, and reporting.',
                'features' => [
                    'Online Admissions & Applicant Screening',
                    'Student Information & Course Registration',
                    'Exams, Grading, GPA & Transcript Processing',
                    'Tuition & Fee Payment Tracking',
                    'Department & Staff Management',
                    'Dedicated Subdomain/Domain, Hosting & SSL Support',
                ],
                'supported_billing_cycles' => ['annual', 'quarterly', 'monthly'],
                'default_setup_fee' => '350000.00',
                'usd_setup_fee' => '500.00',
                'default_annual_fee' => '450000.00',
                'usd_annual_fee' => '650.00',
                'default_termly_fee' => '0.00',
                'usd_termly_fee' => null,
                'default_quarterly_fee' => '130000.00',
                'usd_quarterly_fee' => '180.00',
                'default_monthly_fee' => '45000.00',
                'usd_monthly_fee' => '65.00',
                'default_hosting_fee' => '120000.00',
                'usd_hosting_fee' => '180.00',
                'default_domain_fee' => '25000.00',
                'usd_domain_fee' => '25.00',
                'default_ssl_fee' => '20000.00',
                'usd_ssl_fee' => '30.00',
                'default_maintenance_fee' => '100000.00',
                'usd_maintenance_fee' => '150.00',
                'is_active' => true,
                'is_public' => true,
            ],
            [
                'slug' => 'advanced-school-management-system',
                'name' => 'Advanced School Management System',
                'target_audience' => 'Primary & Secondary Schools',
                'description' => 'An easy-to-use school management SaaS platform tailored for primary and secondary schools — supporting termly billing, student enrollment, attendance, report cards, CBT/assessments, and school fee tracking.',
                'features' => [
                    'Student Enrollment & Class Management',
                    'Attendance & Termly Continuous Assessment',
                    'Automated Result Sheets & Report Cards',
                    'School Fees Billing & Receipt Tracking',
                    'Teacher & Subject Assignments',
                    'Managed Hosting, Domain & SSL Setup',
                ],
                'supported_billing_cycles' => ['termly', 'annual', 'quarterly', 'monthly'],
                'default_setup_fee' => '150000.00',
                'usd_setup_fee' => '250.00',
                'default_annual_fee' => '240000.00',
                'usd_annual_fee' => '350.00',
                'default_termly_fee' => '90000.00',
                'usd_termly_fee' => '130.00',
                'default_quarterly_fee' => '75000.00',
                'usd_quarterly_fee' => '110.00',
                'default_monthly_fee' => '25000.00',
                'usd_monthly_fee' => '40.00',
                'default_hosting_fee' => '80000.00',
                'usd_hosting_fee' => '120.00',
                'default_domain_fee' => '25000.00',
                'usd_domain_fee' => '25.00',
                'default_ssl_fee' => '15000.00',
                'usd_ssl_fee' => '20.00',
                'default_maintenance_fee' => '60000.00',
                'usd_maintenance_fee' => '90.00',
                'is_active' => true,
                'is_public' => true,
            ],
        ];

        foreach ($products as $data) {
            SaasProduct::query()->firstOrCreate(
                ['slug' => $data['slug']],
                $data,
            );
        }
    }
}
