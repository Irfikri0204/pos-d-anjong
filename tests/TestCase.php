<?php

namespace Tests;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Role & permission selalu tersedia di setiap test yang memakai RefreshDatabase.
     */
    protected bool $seed = true;

    protected string $seeder = RolePermissionSeeder::class;
}
