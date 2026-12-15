import { test, expect } from '@playwright/test'
import { login } from './helpers'

// 1×1 transparent PNG.
const PNG = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
  'base64',
)

// Diary multimedia: add two photos and a YouTube link to the first post, check they
// persist, then remove them again so the run nets to zero.
test.describe.serial('diary multimedia', () => {
  test('add photos and a YouTube link to a post, then remove them', async ({ page }) => {
    // Count photos only once the live CMS payload has replaced the static preview.
    const siteLoaded = page.waitForResponse((r) => r.url().includes('/cms/site') && r.ok())
    await login(page)
    await siteLoaded
    await page.getByTestId('nav-progress').click()

    const post = page.getByTestId('progress-row').first()
    const photos = post.getByTestId('post-photo')
    const before = await photos.count()

    // ── Upload two photos at once ───────────────────────────────────────────
    await Promise.all([
      page.waitForResponse(
        (r) => r.url().includes('/admin/progress/') && r.request().method() === 'PUT' && r.ok(),
      ),
      post.getByTestId('post-photos-input').setInputFiles([
        { name: 'a.png', mimeType: 'image/png', buffer: PNG },
        { name: 'b.png', mimeType: 'image/png', buffer: PNG },
      ]),
    ])
    await expect(photos).toHaveCount(before + 2)

    // ── YouTube link ────────────────────────────────────────────────────────
    const video = post.getByTestId('post-video-url')
    await video.fill('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
    await Promise.all([
      page.waitForResponse(
        (r) => r.url().includes('/admin/progress/') && r.request().method() === 'PUT' && r.ok(),
      ),
      video.press('Enter').then(() => video.blur()),
    ])

    const reloadedSite = page.waitForResponse((r) => r.url().includes('/cms/site') && r.ok())
    await page.reload()
    await reloadedSite
    await page.getByTestId('nav-progress').click()
    const reloaded = page.getByTestId('progress-row').first()
    await expect(reloaded.getByTestId('post-photo')).toHaveCount(before + 2)
    await expect(reloaded.getByTestId('post-video-url')).toHaveValue('https://youtu.be/dQw4w9WgXcQ')

    // ── Clean up ────────────────────────────────────────────────────────────
    for (let i = 0; i < 2; i++) {
      await Promise.all([
        page.waitForResponse(
          (r) => r.url().includes('/admin/progress/') && r.request().method() === 'PUT' && r.ok(),
        ),
        reloaded.getByTestId('post-photo').last().getByRole('button').click(),
      ])
    }
    await expect(reloaded.getByTestId('post-photo')).toHaveCount(before)

    const clearVideo = reloaded.getByTestId('post-video-url')
    await clearVideo.fill('')
    await Promise.all([
      page.waitForResponse(
        (r) => r.url().includes('/admin/progress/') && r.request().method() === 'PUT' && r.ok(),
      ),
      clearVideo.blur(),
    ])
  })
})
