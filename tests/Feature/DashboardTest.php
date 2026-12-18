<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
    $user->roles()->attach($adminRole->id);

    $this->actingAs($user);

    $this->get(route('dashboard'))->assertRedirect('/admin');
    $this->get('/admin')->assertOk();
});
