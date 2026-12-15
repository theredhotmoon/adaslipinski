<?php

namespace App\Support;

use App\Models\SiteConfig;

/**
 * Admin-controlled site settings, stored as rows in `site_configs`:
 *   - `layout`          → which desktop layout the SPA renders (single active one)
 *   - `hidden_sections` → JSON array of public sections hidden on the Astro site
 *   - `site_options`    → JSON map of boolean display options (see OPTIONS)
 *
 * Reads are tolerant: unknown/invalid values fall back to safe defaults, so a bad
 * row can never break rendering. Exposed publicly via /cms/site and written via the
 * admin SettingsController.
 */
class SiteSettings
{
    /** Desktop layouts the SPA can render. */
    public const LAYOUTS = ['classic', 'editorial', 'dashboard'];

    public const DEFAULT_LAYOUT = 'classic';

    /** Public sections an admin may hide on the Astro site (also the render order). */
    public const SECTIONS = [
        'about', 'budget', 'progress', 'expenses', 'tax',
        'testimonials', 'foundation', 'partners', 'faq', 'gallery',
    ];

    /**
     * Boolean display options for the public site, with their defaults. Donation
     * CTAs beyond the always-on sticky "donate" bar are opt-in: the family felt the
     * page asked for money too often, so they start disabled.
     *
     * @var array<string, bool>
     */
    public const OPTIONS = [
        'heroDonateButton' => false,
        'heroPaymentMethods' => false,
        'budgetFundButtons' => false,
        // Budget section's totals card (monthly / yearly / one-off sums).
        'budgetSummary' => true,
        // Expenses section's "received / spent / left" figures. Off by default: seeing
        // how much has been raised can put potential donors off.
        'expensesSummary' => false,
    ];

    public static function layout(): string
    {
        $value = SiteConfig::get('layout');

        return in_array($value, self::LAYOUTS, true) ? $value : self::DEFAULT_LAYOUT;
    }

    /** @return list<string> */
    public static function hiddenSections(): array
    {
        $raw = SiteConfig::get('hidden_sections');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;

        if (! is_array($decoded)) {
            return [];
        }

        // Keep only known section keys, deduped, in canonical order.
        return array_values(array_intersect(self::SECTIONS, $decoded));
    }

    /**
     * Stored options over the defaults. Unknown keys and non-boolean values are
     * ignored, so every known option is always present and always a bool.
     *
     * @return array<string, bool>
     */
    public static function options(): array
    {
        $raw = SiteConfig::get('site_options');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        $stored = is_array($decoded) ? $decoded : [];

        $options = self::OPTIONS;
        foreach ($options as $key => $default) {
            if (is_bool($stored[$key] ?? null)) {
                $options[$key] = $stored[$key];
            }
        }

        return $options;
    }

    /**
     * Merge a partial set of (already validated) options into the stored ones.
     *
     * @param  array<string, bool>  $changes
     */
    public static function updateOptions(array $changes): void
    {
        SiteConfig::set('site_options', json_encode([...self::options(), ...$changes]));
    }

    /** @return array{layout: string, hiddenSections: list<string>, options: array<string, bool>} */
    public static function current(): array
    {
        return [
            'layout' => self::layout(),
            'hiddenSections' => self::hiddenSections(),
            'options' => self::options(),
        ];
    }
}
