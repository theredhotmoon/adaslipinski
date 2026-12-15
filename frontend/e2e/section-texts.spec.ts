import { test, expect, type Page } from '@playwright/test'
import { login } from './helpers'

// Section-heading overrides: set one, see it persist, then clear it (restores default).

async function openTexts(page: Page) {
  await page.getByTestId('admin-texts-btn').click()
  await expect(page.getByTestId('admin-modal')).toBeVisible()
}

async function save(page: Page) {
  await Promise.all([
    page.waitForResponse((r) => r.url().includes('/admin/texts') && r.request().method() === 'PUT'),
    page.getByTestId('admin-modal-save').click(),
  ])
  await expect(page.getByTestId('admin-modal')).toHaveCount(0)
}

test.describe.serial('section texts', () => {
  test('an overridden heading persists and can be cleared', async ({ page }) => {
    await login(page)
    await openTexts(page)

    const field = page.getByTestId('text-budget.title-pl')
    await expect(field).toHaveValue('')
    await field.fill('Ile kosztuje rehabilitacja Adasia')
    await save(page)

    await page.reload()
    await openTexts(page)
    await expect(page.getByTestId('text-budget.title-pl')).toHaveValue('Ile kosztuje rehabilitacja Adasia')

    // Restore the built-in text.
    await page.getByTestId('text-budget.title-pl').fill('')
    await save(page)
  })
})
