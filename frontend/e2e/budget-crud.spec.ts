import { test, expect } from '@playwright/test'
import { login } from './helpers'

// Budget items: add a one-off cost (e.g. orthoses), change its cost type, delete it.
// Uses a unique name and removes the item, so it nets to zero.
test.describe.serial('budget CRUD', () => {
  test('add a one-off item, change its cost type, then delete it', async ({ page }) => {
    await login(page)
    await page.getByTestId('nav-budget').click()

    const name = `E2E ortezy ${Date.now()}`

    // ── Create ──────────────────────────────────────────────────────────────
    await page.getByTestId('budget-add').scrollIntoViewIfNeeded()
    await page.getByTestId('budget-add').click()
    await expect(page.getByTestId('admin-modal')).toBeVisible()
    await page.getByTestId('budget-new-name').fill(name)
    await page.getByTestId('budget-new-cost').fill('3200')
    await page.getByTestId('budget-new-type').selectOption('one_off')
    await Promise.all([
      page.waitForResponse(
        (r) => r.url().includes('/admin/budget-items') && r.request().method() === 'POST' && r.ok(),
      ),
      page.getByTestId('admin-modal-save').click(),
    ])

    const row = page.getByTestId('budget-row').filter({ hasText: name })
    await expect(row).toBeVisible()
    await expect(row.locator('select')).toHaveValue('one_off')

    // ── Update the cost type ────────────────────────────────────────────────
    await Promise.all([
      page.waitForResponse(
        (r) => r.url().includes('/admin/budget-items') && r.request().method() === 'PATCH' && r.ok(),
      ),
      row.locator('select').selectOption('yearly'),
    ])
    await page.reload()
    await page.getByTestId('nav-budget').click()
    await expect(
      page.getByTestId('budget-row').filter({ hasText: name }).locator('select'),
    ).toHaveValue('yearly')

    // ── Delete (native confirm → auto-accept) ───────────────────────────────
    page.once('dialog', (d) => d.accept())
    await Promise.all([
      page.waitForResponse(
        (r) => r.url().includes('/admin/budget-items') && r.request().method() === 'DELETE',
      ),
      page.getByTestId('budget-row').filter({ hasText: name })
        .getByRole('button', { name: /usuń|delete/i }).click(),
    ])
    await expect(page.getByTestId('budget-row').filter({ hasText: name })).toHaveCount(0)
  })
})
