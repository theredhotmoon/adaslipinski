<?php

namespace App\Support;

use App\Models\SiteConfig;

/**
 * Admin overrides for the public site's section headings, stored as one JSON row in
 * `site_configs` (`text_overrides`): { "budget.title": { "pl": "...", "en": "..." } }.
 *
 * Only whitelisted keys can be overridden; a missing or empty value means "use the
 * site's built-in i18n string". Keys match the Astro site's i18n keys, so the site
 * can look an override up by the same key it already translates.
 */
class SiteTexts
{
    public const LOCALES = ['pl', 'en'];

    /** @var list<string> */
    public const KEYS = [
        'about.kicker', 'about.title',
        'budget.kicker', 'budget.title', 'budget.subtitle',
        'progress.kicker', 'progress.title', 'progress.subtitle',
        'expenses.kicker', 'expenses.title', 'expenses.subtitle',
        'tax.kicker', 'tax.title', 'tax.subtitle',
        'foundation.kicker', 'foundation.title', 'foundation.subtitle',
    ];

    private const CONFIG_KEY = 'text_overrides';

    /**
     * All stored overrides, cleaned: known keys and locales only, non-empty strings.
     *
     * @return array<string, array<string, string>>
     */
    public static function all(): array
    {
        $raw = SiteConfig::get(self::CONFIG_KEY);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($decoded)) {
            return [];
        }

        $clean = [];
        foreach (self::KEYS as $key) {
            foreach (self::LOCALES as $locale) {
                $value = $decoded[$key][$locale] ?? null;
                if (is_string($value) && trim($value) !== '') {
                    $clean[$key][$locale] = $value;
                }
            }
        }

        return $clean;
    }

    /** @return array<string, string> overrides for one locale, keyed by i18n key */
    public static function forLocale(string $locale): array
    {
        $out = [];
        foreach (self::all() as $key => $values) {
            if (isset($values[$locale])) {
                $out[$key] = $values[$locale];
            }
        }

        return $out;
    }

    /**
     * Merge (already validated) changes; an empty/null value clears that locale.
     *
     * @param  array<string, array<string, ?string>>  $changes
     */
    public static function update(array $changes): void
    {
        $all = self::all();
        foreach ($changes as $key => $values) {
            foreach ($values as $locale => $value) {
                if ($value === null || trim($value) === '') {
                    unset($all[$key][$locale]);
                } else {
                    $all[$key][$locale] = trim($value);
                }
            }
            if (empty($all[$key])) {
                unset($all[$key]);
            }
        }

        SiteConfig::set(self::CONFIG_KEY, json_encode($all, JSON_UNESCAPED_UNICODE));
    }
}
