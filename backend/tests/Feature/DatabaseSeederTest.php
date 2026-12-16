<?php

namespace Tests\Feature;

use App\Models\Beneficiary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_the_demo_admin_outside_production(): void
    {
        $this->seed();

        $this->assertTrue(User::where('email', 'admin@example.com')->exists());
    }

    public function test_production_seed_loads_content_without_the_demo_admin(): void
    {
        // A well-known admin/password123 login must never reach a live server —
        // production admins come from the ADMIN_EMAILS allowlist instead.
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertFalse(User::where('email', 'admin@example.com')->exists());
        $this->assertTrue(Beneficiary::exists());
    }
}
