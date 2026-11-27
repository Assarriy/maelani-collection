<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_does_not_create_sample_products(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('categories', 6);
    }
}
