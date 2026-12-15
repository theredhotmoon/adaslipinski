<?php

namespace Tests\Feature;

use App\Jobs\TriggerSiteRebuild;
use App\Models\Beneficiary;
use App\Models\User;
use App\Support\SiteTexts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Laravel\Passport\Passport;
use Tests\TestCase;

class EditableContentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function beneficiary(array $attrs = []): Beneficiary
    {
        return Beneficiary::create(['name' => 'Adaś', 'full_name' => 'Adam Lipiński', 'age' => 3, ...$attrs]);
    }

    // ── Age from birth date ─────────────────────────────────────────────────

    public function test_age_is_computed_from_birth_date_when_set(): void
    {
        Carbon::setTestNow('2026-12-15');
        $this->beneficiary(['birth_date' => '2021-12-16']);

        $this->getJson('/api/cms/site')
            ->assertOk()
            ->assertJsonPath('child.age', 4) // turns 5 tomorrow
            ->assertJsonMissingPath('child.birthDate');
    }

    public function test_birth_date_is_only_exposed_to_admins(): void
    {
        $this->beneficiary(['birth_date' => '2021-12-16']);

        $this->assertStringNotContainsString('2021-12-16', $this->getJson('/api/cms/site')->getContent());
        $this->getJson('/api/admin/beneficiary')->assertUnauthorized();

        Passport::actingAs(User::factory()->create());
        $this->getJson('/api/admin/beneficiary')->assertOk()->assertJsonPath('birth_date', '2021-12-16');
    }

    public function test_stored_age_is_the_fallback_without_a_birth_date(): void
    {
        $this->beneficiary(['age' => 3]);

        $this->getJson('/api/cms/site')->assertJsonPath('child.age', 3);
    }

    public function test_admin_can_set_birth_date_but_not_in_the_future(): void
    {
        Passport::actingAs(User::factory()->create());
        $this->beneficiary();

        $this->patchJson('/api/admin/beneficiary', ['birth_date' => '2021-05-01'])->assertOk();
        $this->assertSame('2021-05-01', Beneficiary::first()->birth_date->toDateString());

        $this->patchJson('/api/admin/beneficiary', ['birth_date' => now()->addDay()->toDateString()])
            ->assertStatus(422)
            ->assertJsonValidationErrors('birth_date');
    }

    // ── Story ───────────────────────────────────────────────────────────────

    public function test_story_is_translatable_and_exposed_per_locale(): void
    {
        Passport::actingAs(User::factory()->create());
        $this->beneficiary();

        $this->patchJson('/api/admin/beneficiary?lang=pl', ['story' => 'Adaś ma {age}.'])->assertOk();
        $this->patchJson('/api/admin/beneficiary?lang=en', ['story' => 'Adaś is {age}.'])->assertOk();

        $this->getJson('/api/cms/site?lang=pl')->assertJsonPath('child.story', 'Adaś ma {age}.');
        $this->getJson('/api/cms/site?lang=en')->assertJsonPath('child.story', 'Adaś is {age}.');
    }

    // ── Birthday rebuild ────────────────────────────────────────────────────

    public function test_rebuild_is_scheduled_on_the_birthday_only(): void
    {
        $this->beneficiary(['birth_date' => '2021-12-15']);
        Bus::fake();
        config(['services.deploy.hook_url' => 'https://example.test/hook']);

        Carbon::setTestNow('2026-12-14');
        $this->artisan('site:birthday-rebuild')->assertSuccessful();
        Bus::assertNotDispatched(TriggerSiteRebuild::class);

        Carbon::setTestNow('2026-12-15');
        Cache::forget(TriggerSiteRebuild::PENDING_KEY);
        $this->artisan('site:birthday-rebuild')->assertSuccessful();
        Bus::assertDispatched(TriggerSiteRebuild::class);
    }

    public function test_a_leap_day_birthday_is_marked_on_28_february_in_other_years(): void
    {
        $child = $this->beneficiary(['birth_date' => '2020-02-29']);

        Carbon::setTestNow('2026-02-28');
        $this->assertTrue($child->hasBirthdayToday());
        Carbon::setTestNow('2028-02-28');
        $this->assertFalse($child->hasBirthdayToday());
        Carbon::setTestNow('2028-02-29');
        $this->assertTrue($child->hasBirthdayToday());
    }

    // ── Section text overrides ──────────────────────────────────────────────

    public function test_text_overrides_are_served_for_the_request_locale_only(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->putJson('/api/admin/texts', ['values' => [
            'budget.title' => ['pl' => 'Ile kosztuje rehabilitacja', 'en' => 'What rehab costs'],
            'about.kicker' => ['pl' => 'O nas'],
        ]])->assertOk();

        $this->getJson('/api/cms/site?lang=pl')
            ->assertJsonPath('texts', ['about.kicker' => 'O nas', 'budget.title' => 'Ile kosztuje rehabilitacja']);
        // EN has no about.kicker override → absent, so the site falls back to i18n.
        $this->getJson('/api/cms/site?lang=en')
            ->assertJsonPath('texts', ['budget.title' => 'What rehab costs']);
    }

    public function test_empty_values_clear_an_override_and_other_locales_are_kept(): void
    {
        Passport::actingAs(User::factory()->create());
        $this->putJson('/api/admin/texts', ['values' => ['budget.title' => ['pl' => 'A', 'en' => 'B']]]);

        $res = $this->putJson('/api/admin/texts', ['values' => ['budget.title' => ['pl' => '']]])
            ->assertOk();
        $this->assertSame(['en' => 'B'], $res->json('values')['budget.title']);
    }

    public function test_admin_texts_lists_editable_keys_and_rejects_unknown_ones(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->getJson('/api/admin/texts')
            ->assertOk()
            ->assertJsonPath('keys', SiteTexts::KEYS);

        $this->putJson('/api/admin/texts', ['values' => ['hacker.key' => ['pl' => 'x']]])
            ->assertStatus(422);
        $this->putJson('/api/admin/texts', ['values' => ['budget.title' => ['de' => 'x']]])
            ->assertStatus(422);
    }

    public function test_texts_endpoints_require_authentication(): void
    {
        $this->getJson('/api/admin/texts')->assertUnauthorized();
        $this->putJson('/api/admin/texts', ['values' => []])->assertUnauthorized();
    }
}
