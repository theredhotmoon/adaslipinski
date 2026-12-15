import { test, expect } from '@playwright/test'

// CI flow: the site is built against a freshly seeded backend, where the admin display
// options are at their defaults. Only the sticky bottom donate bar should ask for
// money; the hero and the budget items stay free of donate buttons, and the budget
// shows real costs grouped by how they recur.

test('optional donation CTAs are off by default; the sticky donate bar remains', async ({ page }) => {
  await page.goto('/pl', { waitUntil: 'networkidle' })

  await expect(page.locator('main h1')).toBeVisible()
  await expect(page.locator('.hero button')).toHaveCount(0)
  await expect(page.locator('[data-cta="hero-methods"]')).toHaveCount(0)
  await expect(page.locator('#budget')).toHaveCount(1)
  await expect(page.locator('#budget button')).toHaveCount(0)

  await expect(page.locator('.donate-bar button')).toHaveCount(1)
})

test('{age} in CMS texts is filled in from the birth date', async ({ page }) => {
  await page.goto('/pl', { waitUntil: 'networkidle' })

  // Seeded hero title is "Adaś, {age}. …" — built as e.g. "Adaś, 5 lat. …".
  const h1 = page.locator('main h1')
  await expect(h1).not.toContainText('{age}')
  await expect(h1).toContainText(/\d+ (rok|lata|lat)\./)
  await expect(page.locator('#about')).not.toContainText('{age}')
})

test('budget groups real costs by type with a summary card', async ({ page }) => {
  await page.goto('/pl', { waitUntil: 'networkidle' })

  // Seed data has monthly, yearly and one-off items.
  await expect(page.locator('#budget [data-cost-type]')).toHaveCount(3)
  await expect(page.locator('#budget [data-cost-type="one_off"] li')).not.toHaveCount(0)
  await expect(page.locator('#budget [data-budget-summary]')).toHaveCount(1)
})
