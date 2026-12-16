<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SetsUpPassport;
use Tests\TestCase;

class AdminSetPasswordTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassport;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPassport();
        config(['cms.admin_emails' => ['admin@example.com']]);
        $this->file = tempnam(sys_get_temp_dir(), 'pw');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    private function setPassword(string $email, string $password): \Illuminate\Testing\PendingCommand
    {
        file_put_contents($this->file, $password . "\n");

        return $this->artisan('admin:set-password', ['email' => $email, '--from' => $this->file]);
    }

    public function test_creates_an_allowlisted_admin_who_can_then_log_in(): void
    {
        $this->setPassword('Admin@Example.com', 'a-long-enough-password')->assertSuccessful();

        $user = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('a-long-enough-password', $user->password));

        $this->postJson('/api/auth/login', [
            'email'    => 'admin@example.com',
            'password' => 'a-long-enough-password',
        ])->assertOk();
    }

    public function test_reset_changes_the_password_and_revokes_tokens(): void
    {
        $user = User::factory()->create([
            'email'    => 'admin@example.com',
            'password' => Hash::make('the-old-password'),
        ]);
        $user->createToken('api-token');

        $this->setPassword('admin@example.com', 'the-new-password!')->assertSuccessful();

        $user->refresh();
        $this->assertTrue(Hash::check('the-new-password!', $user->password));
        $this->assertSame(0, $user->tokens()->where('revoked', false)->count());
    }

    public function test_refuses_an_email_outside_the_allowlist(): void
    {
        $this->setPassword('stranger@example.com', 'a-long-enough-password')->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'stranger@example.com']);
    }

    public function test_refuses_a_short_password(): void
    {
        $this->setPassword('admin@example.com', 'short')->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'admin@example.com']);
    }
}
