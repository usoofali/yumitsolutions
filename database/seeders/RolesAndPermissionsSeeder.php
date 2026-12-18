<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissionGroups = [
            'dashboard' => ['dashboard.view'],
            'clients' => ['clients.view', 'clients.create', 'clients.update', 'clients.delete'],
            'leads' => ['leads.view', 'leads.update', 'leads.convert', 'leads.delete'],
            'services' => ['services.view', 'services.create', 'services.update', 'services.delete'],
            'projects' => ['projects.view', 'projects.create', 'projects.update', 'projects.delete'],
            'quotations' => ['quotations.view', 'quotations.create', 'quotations.update', 'quotations.delete'],
            'invoices' => ['invoices.view', 'invoices.create', 'invoices.update', 'invoices.cancel'],
            'payments' => ['payments.view', 'payments.create', 'payments.delete'],
            'maintenance' => ['maintenance.view', 'maintenance.create', 'maintenance.update', 'maintenance.delete'],
            'saas' => ['saas.view', 'saas.create', 'saas.update', 'saas.delete'],
            'tickets' => ['tickets.view', 'tickets.create', 'tickets.update', 'tickets.delete'],
            'expenses' => ['expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete'],
            'reports' => ['reports.view', 'reports.export'],
            'cms' => ['cms.view', 'cms.create', 'cms.update', 'cms.delete'],
            'users' => ['users.view', 'users.create', 'users.update', 'users.delete'],
            'settings' => ['settings.view', 'settings.update'],
            'audit' => ['audit.view'],
        ];

        $allPermissionIds = [];
        $permissionsBySlug = [];

        foreach ($permissionGroups as $group => $slugs) {
            foreach ($slugs as $slug) {
                $permission = Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => ucwords(str_replace(['.', '_'], ' ', $slug)),
                        'group' => $group,
                    ],
                );
                $allPermissionIds[] = $permission->id;
                $permissionsBySlug[$slug] = $permission->id;
            }
        }

        $roles = [
            'super-admin' => [
                'name' => 'Super Administrator',
                'description' => 'Full unrestricted access to all modules, settings, and business records.',
                'permissions' => $allPermissionIds,
            ],
            'admin' => [
                'name' => 'Administrator',
                'description' => 'Operational management across clients, projects, quotations, invoices, services, and website content.',
                'permissions' => collect($permissionsBySlug)
                    ->except(['users.delete', 'settings.update'])
                    ->values()
                    ->all(),
            ],
            'finance-officer' => [
                'name' => 'Finance Officer',
                'description' => 'Access to quotations, invoices, payments, expenses, and financial reports.',
                'permissions' => collect($permissionsBySlug)
                    ->only([
                        'dashboard.view', 'clients.view',
                        'quotations.view', 'quotations.create', 'quotations.update',
                        'invoices.view', 'invoices.create', 'invoices.update', 'invoices.cancel',
                        'payments.view', 'payments.create',
                        'expenses.view', 'expenses.create', 'expenses.update',
                        'reports.view', 'reports.export',
                    ])
                    ->values()
                    ->all(),
            ],
            'project-manager' => [
                'name' => 'Project Manager',
                'description' => 'Access to assigned projects, tasks, milestones, leads, and client project records.',
                'permissions' => collect($permissionsBySlug)
                    ->only([
                        'dashboard.view', 'clients.view', 'leads.view', 'leads.update',
                        'services.view', 'projects.view', 'projects.create', 'projects.update',
                        'tickets.view', 'tickets.update',
                    ])
                    ->values()
                    ->all(),
            ],
            'technical-support' => [
                'name' => 'Technical Support',
                'description' => 'Access to support tickets, technical records, and maintenance activities.',
                'permissions' => collect($permissionsBySlug)
                    ->only([
                        'dashboard.view', 'clients.view', 'projects.view',
                        'maintenance.view', 'maintenance.update',
                        'saas.view',
                        'tickets.view', 'tickets.create', 'tickets.update',
                    ])
                    ->values()
                    ->all(),
            ],
        ];

        foreach ($roles as $slug => $data) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'is_system' => true,
                ],
            );

            $role->permissions()->sync($data['permissions']);
        }

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@yumitsolutions.com'],
            [
                'name' => 'YUM Super Admin',
                'job_title' => 'Managing Director',
                'phone' => '+234 800 000 0000',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ],
        );

        $superAdminRole = Role::query()->where('slug', 'super-admin')->firstOrFail();
        $admin->roles()->syncWithoutDetaching([$superAdminRole->id]);
    }
}
