<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Buat user dengan role tertentu (role & permission sudah di-seed oleh TestCase).
 */
function userWithRole(Role $role, array $attributes = []): User
{
    return User::factory()->create($attributes)->assignRole($role->value);
}

/**
 * Login sebagai user baru dengan role tertentu.
 */
function loginAs(Role $role): User
{
    $user = userWithRole($role);
    test()->actingAs($user);

    return $user;
}
