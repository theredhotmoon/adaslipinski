<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_endpoints_require_authentication(): void
    {
        $this->getJson('/api/admin/settings')->assertUnauthorized();
        $this->putJson('/api/admin/settings', ['layout' => 'editorial'])->assertUnauthorized();
    }

    public function test_show_returns_defaults_and_available_choices(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->getJson('/api/admin/settings')
            ->assertOk()
            ->assertJsonPath('layout', 'classic')
            ->assertJsonPath('hiddenSections', [])
            ->assertJsonPath('availableLayouts', ['classic', 'editorial', 'dashboard'])
            ->assertJsonStructure(['availableSections']);
    }

    public function test_update_persists_layout_and_hidden_sections(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->putJson('/api/admin/settings', [
            'layout' => 'dashboard',
            'hiddenSections' => ['expenses', 'faq'],
        ])
            ->assertOk()
            ->assertJsonPath('layout', 'dashboard')
            ->assertJsonPath('hiddenSections', ['expenses', 'faq']);

        // Reflected in the public payload that both the SPA and Astro site read.
        $this->getJson('/api/cms/site')
            ->assertOk()
            ->assertJsonPath('settings.layout', 'dashboard')
            ->assertJsonPath('settings.hiddenSections', ['expenses', 'faq']);
    }

    public function test_hidden_sections_are_normalized_to_canonical_order(): void
    {
        Passport::actingAs(User::factory()->create());

        // Out of order + duplicate → deduped and returned in canonical section order.
        $this->putJson('/api/admin/settings', ['hiddenSections' => ['faq', 'budget', 'faq']])
            ->assertOk()
            ->assertJsonPath('hiddenSections', ['budget', 'faq']);
    }

    public function test_newly_added_sections_are_toggleable(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->getJson('/api/admin/settings')
            ->assertOk()
            ->assertJsonPath('availableSections', [
                'about', 'budget', 'progress', 'expenses', 'tax',
                'testimonials', 'foundation', 'partners', 'faq', 'gallery',
            ]);

        $this->putJson('/api/admin/settings', ['hiddenSections' => ['about', 'gallery', 'testimonials']])
            ->assertOk()
            ->assertJsonPath('hiddenSections', ['about', 'testimonials', 'gallery']);
    }

    public function test_donation_ctas_are_off_by_default(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->getJson('/api/admin/settings')
            ->assertOk()
            ->assertJsonPath('options', [
                'heroDonateButton' => false,
                'heroPaymentMethods' => false,
                'budgetFundButtons' => false,
                'budgetSummary' => true,
                'expensesSummary' => false,
            ])
            ->assertJsonPath('availableOptions', [
                'heroDonateButton', 'heroPaymentMethods', 'budgetFundButtons',
                'budgetSummary', 'expensesSummary',
            ]);

        $this->getJson('/api/cms/site')
            ->assertOk()
            ->assertJsonPath('settings.options.heroDonateButton', false);
    }

    public function test_update_merges_options_over_stored_values(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->putJson('/api/admin/settings', ['options' => ['heroDonateButton' => true]])
            ->assertOk()
            ->assertJsonPath('options.heroDonateButton', true)
            ->assertJsonPath('options.budgetFundButtons', false);

        // A partial update keeps the other options as they were.
        $this->putJson('/api/admin/settings', ['options' => ['budgetFundButtons' => true]])
            ->assertOk()
            ->assertJsonPath('options.heroDonateButton', true)
            ->assertJsonPath('options.budgetFundButtons', true);

        $this->getJson('/api/cms/site')
            ->assertJsonPath('settings.options.heroDonateButton', true)
            ->assertJsonPath('settings.options.budgetFundButtons', true);
    }

    public function test_update_rejects_unknown_or_non_boolean_options(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->putJson('/api/admin/settings', ['options' => ['nope' => true]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('options');

        $this->putJson('/api/admin/settings', ['options' => ['heroDonateButton' => 'yes']])
            ->assertStatus(422)
            ->assertJsonValidationErrors('options.heroDonateButton');
    }

    public function test_invalid_stored_options_fall_back_to_defaults(): void
    {
        \App\Models\SiteConfig::set('site_options', '{"heroDonateButton":"garbage","unknown":true}');

        $this->getJson('/api/cms/site')
            ->assertOk()
            ->assertJsonPath('settings.options', [
                'heroDonateButton' => false,
                'heroPaymentMethods' => false,
                'budgetFundButtons' => false,
                'budgetSummary' => true,
                'expensesSummary' => false,
            ]);
    }

    public function test_update_rejects_an_invalid_layout(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->putJson('/api/admin/settings', ['layout' => 'fancy'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('layout');
    }

    public function test_update_rejects_an_unknown_section(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->putJson('/api/admin/settings', ['hiddenSections' => ['budget', 'nope']])
            ->assertStatus(422)
            ->assertJsonValidationErrors('hiddenSections.1');
    }
}
