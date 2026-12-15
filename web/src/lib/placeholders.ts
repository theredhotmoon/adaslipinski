import type { SiteContent } from './types'
import type { Locale } from '../i18n/config'

// Family-written texts may contain `{name}` and `{age}` placeholders, so they never
// need yearly edits: "Adaś, {age}." → "Adaś, 5 lat." The age comes from the CMS
// (computed from the birth date at build time).

/** Age with its unit, using the locale's plural rules (PL: 1 rok, 2 lata, 5 lat). */
export function formatAge(age: number, locale: Locale): string {
  const plural = new Intl.PluralRules(locale).select(age)
  if (locale === 'pl') {
    const unit = plural === 'one' ? 'rok' : plural === 'few' ? 'lata' : 'lat'
    return `${age} ${unit}`
  }
  return `${age} ${plural === 'one' ? 'year' : 'years'} old`
}

/** Replace `{name}` / `{age}` in a text; unknown placeholders are left as-is. */
export function fillPlaceholders(text: string, vars: { name: string; age: string }): string {
  return text.replace(/\{(name|age)\}/g, (_, key: 'name' | 'age') => vars[key])
}

/** Return a copy of the payload with the child's free-text fields' placeholders filled. */
export function resolvePlaceholders(site: SiteContent, locale: Locale): SiteContent {
  const { child } = site
  const vars = {
    name: child.name,
    age: child.age != null ? formatAge(child.age, locale) : '',
  }
  const fill = (s: string | null | undefined) => (s ? fillPlaceholders(s, vars) : s)

  return {
    ...site,
    child: {
      ...child,
      heroKicker: fill(child.heroKicker) ?? '',
      heroTitle: fill(child.heroTitle) ?? '',
      heroSubtitle: fill(child.heroSubtitle) ?? '',
      story: fill(child.story) ?? null,
    },
  }
}
