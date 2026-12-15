import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { VueQueryPlugin } from '@tanstack/vue-query'
import { i18n } from '@/i18n'
import { api } from '@/lib/api'
import AdminSectionTexts from './AdminSectionTexts.vue'

const texts = {
  keys: ['budget.kicker', 'budget.title'],
  values: { 'budget.title': { pl: 'Ile kosztuje rehabilitacja', en: 'What rehab costs' } },
}

vi.mock('@/lib/api', () => ({
  api: {
    get: vi.fn(() => Promise.resolve({ data: texts })),
    put: vi.fn(() => Promise.resolve({ data: texts })),
  },
}))

const field = (id: string) => document.querySelector<HTMLInputElement>(`[data-testid="${id}"]`)!

async function type(id: string, value: string) {
  const el = field(id)
  el.value = value
  el.dispatchEvent(new Event('input'))
  await flushPromises()
}

describe('AdminSectionTexts', () => {
  beforeEach(() => {
    i18n.global.locale.value = 'pl'
    vi.mocked(api.put).mockClear()
  })
  afterEach(() => {
    document.body.innerHTML = ''
  })

  function mountEditor() {
    return mount(AdminSectionTexts, {
      props: { open: true },
      attachTo: document.body,
      global: { plugins: [VueQueryPlugin, i18n] },
    })
  }

  it('seeds inputs from stored overrides and shows built-in text as placeholder', async () => {
    mountEditor()
    await flushPromises()

    expect(field('text-budget.title-pl').value).toBe('Ile kosztuje rehabilitacja')
    expect(field('text-budget.kicker-pl').value).toBe('')
    expect(field('text-budget.kicker-pl').placeholder).toBe(i18n.global.t('budget.kicker'))
  })

  it('sends only changed fields; an emptied field clears the override', async () => {
    const wrapper = mountEditor()
    await flushPromises()

    await type('text-budget.kicker-pl', '  Koszty  ')
    await type('text-budget.title-en', '')
    field('admin-modal-save').click()
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/admin/texts', {
      values: {
        'budget.kicker': { pl: 'Koszty' },
        'budget.title': { en: '' },
      },
    })
    expect(wrapper.emitted('close')).toHaveLength(1)
  })

  it('closes without a request when nothing changed', async () => {
    const wrapper = mountEditor()
    await flushPromises()

    field('admin-modal-save').click()
    await flushPromises()

    expect(api.put).not.toHaveBeenCalled()
    expect(wrapper.emitted('close')).toHaveLength(1)
  })
})
