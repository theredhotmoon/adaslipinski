import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import { VueQueryPlugin } from '@tanstack/vue-query'
import { i18n } from '@/i18n'
import { api } from '@/lib/api'
import AdminSiteSettings from './AdminSiteSettings.vue'

const settings = {
  layout: 'classic',
  hiddenSections: [],
  options: { heroDonateButton: false, heroPaymentMethods: true, budgetFundButtons: false },
  availableLayouts: ['classic', 'editorial', 'dashboard'],
  availableSections: ['about', 'budget'],
  availableOptions: ['heroDonateButton', 'heroPaymentMethods', 'budgetFundButtons'],
}

vi.mock('@/lib/api', () => ({
  api: {
    get: vi.fn(() => Promise.resolve({ data: settings })),
    put: vi.fn(() => Promise.resolve({ data: {} })),
  },
}))

function mountSettings() {
  // The modal teleports to <body>; attach so document queries can find it.
  return mount(AdminSiteSettings, {
    props: { open: true },
    attachTo: document.body,
    global: { plugins: [VueQueryPlugin, i18n] },
  })
}

const byTestId = (id: string) => document.querySelector<HTMLInputElement>(`[data-testid="${id}"]`)!

describe('AdminSiteSettings — donation prompt options', () => {
  beforeEach(() => {
    i18n.global.locale.value = 'pl'
    vi.mocked(api.put).mockClear()
  })

  afterEach(() => {
    document.body.innerHTML = ''
  })

  it('renders one checkbox per option, seeded from the server', async () => {
    mountSettings()
    await flushPromises()

    expect(byTestId('settings-option-heroDonateButton').checked).toBe(false)
    expect(byTestId('settings-option-heroPaymentMethods').checked).toBe(true)
    expect(byTestId('settings-option-budgetFundButtons').checked).toBe(false)
  })

  it('stages toggles locally and sends them only on save', async () => {
    const wrapper = mountSettings()
    await flushPromises()

    byTestId('settings-option-heroDonateButton').click()
    byTestId('settings-option-heroPaymentMethods').click()
    await flushPromises()
    expect(api.put).not.toHaveBeenCalled()

    byTestId('admin-modal-save').click()
    await flushPromises()

    expect(api.put).toHaveBeenCalledWith('/admin/settings', {
      layout: 'classic',
      hiddenSections: [],
      options: { heroDonateButton: true, heroPaymentMethods: false, budgetFundButtons: false },
    })
    expect(wrapper.emitted('close')).toHaveLength(1)
  })
})
