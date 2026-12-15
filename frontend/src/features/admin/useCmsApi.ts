import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { api } from '@/lib/api'
import type { CostType, LayoutId, SiteOption } from '@/features/fundraising/types'

const QK = ['cms-site']

function useInvalidating<T>(fn: (data: T) => Promise<unknown>) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: fn,
    onSuccess: () => qc.invalidateQueries({ queryKey: QK }),
  })
}

// ── Site settings (layout + hidden sections) ───────────────────────────────────
export interface AdminSettings {
  layout: LayoutId
  hiddenSections: string[]
  options: Record<SiteOption, boolean>
  availableLayouts: LayoutId[]
  availableSections: string[]
  availableOptions: SiteOption[]
}

export interface AdminSettingsUpdate {
  layout?: LayoutId
  hiddenSections?: string[]
  options?: Partial<Record<SiteOption, boolean>>
}

export const useSiteSettings = () =>
  useQuery({
    queryKey: ['admin-settings'],
    queryFn: () => api.get<AdminSettings>('/admin/settings').then((r) => r.data),
  })

export const useUpdateSiteSettings = () => {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (data: AdminSettingsUpdate) =>
      api.put('/admin/settings', data).then((r) => r.data),
    onSuccess: () => {
      // Refresh both the admin panel's view and the live site content.
      qc.invalidateQueries({ queryKey: ['admin-settings'] })
      qc.invalidateQueries({ queryKey: QK })
    },
  })
}

// ── Section texts (heading overrides for the public site) ────────────────────
export type TextLocale = 'pl' | 'en'
export type TextValues = Record<string, Partial<Record<TextLocale, string>>>

export interface AdminTexts {
  keys: string[]
  values: TextValues
}

export const useAdminTexts = () =>
  useQuery({
    queryKey: ['admin-texts'],
    queryFn: () => api.get<AdminTexts>('/admin/texts').then((r) => r.data),
  })

export const useUpdateAdminTexts = () => {
  const qc = useQueryClient()
  return useMutation({
    // An empty string clears that locale's override (back to the built-in text).
    mutationFn: (values: TextValues) =>
      api.put<AdminTexts>('/admin/texts', { values }).then((r) => r.data),
    onSuccess: (data) => {
      qc.setQueryData(['admin-texts'], data)
      qc.invalidateQueries({ queryKey: QK })
    },
  })
}

// ── Media (image upload) ──────────────────────────────────────────────────────
export const useUploadMedia = () =>
  useMutation({
    mutationFn: ({ file, altText }: { file: File; altText?: string }) => {
      const fd = new FormData()
      fd.append('file', file)
      if (altText) fd.append('alt_text', altText)
      // Override the client's default JSON content-type so axios sets the
      // multipart boundary itself.
      return api
        .post<{ id: number; url: string }>('/admin/media', fd, {
          headers: { 'Content-Type': 'multipart/form-data' },
        })
        .then((r) => r.data)
    },
  })

// ── Beneficiary ───────────────────────────────────────────────────────────────
export const useUpdateBeneficiary = () => {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (data: Record<string, unknown>) => api.patch('/admin/beneficiary', data),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: QK })
      qc.invalidateQueries({ queryKey: ['admin-beneficiary'] })
    },
  })
}

/** Admin-only beneficiary fields that aren't public (e.g. the exact birth date). */
export const useAdminBeneficiary = () =>
  useQuery({
    queryKey: ['admin-beneficiary'],
    queryFn: () =>
      api.get<{ birth_date: string | null }>('/admin/beneficiary').then((r) => r.data),
  })

// ── Foundation ────────────────────────────────────────────────────────────────
export const useUpdateFoundation = () =>
  useInvalidating((data: Record<string, unknown>) =>
    api.patch('/admin/foundation', data))

// ── Progress posts ────────────────────────────────────────────────────────────
export const useUpdateProgress = () =>
  useInvalidating(({ id, ...data }: { id: number } & Record<string, unknown>) =>
    api.put(`/admin/progress/${id}`, data))

export const useCreateProgress = () =>
  useInvalidating((data: Record<string, unknown>) =>
    api.post('/admin/progress', data))

export const useDeleteProgress = () =>
  useInvalidating((id: number) =>
    api.delete(`/admin/progress/${id}`))

// ── Budget items ──────────────────────────────────────────────────────────────
export const useUpdateBudgetItem = () =>
  useInvalidating(({ id, ...data }: { id: number } & Record<string, unknown>) =>
    api.patch(`/admin/budget-items/${id}`, data))

export interface NewBudgetItem {
  name: string
  cost_pln: number
  cost_type: CostType
  frequency?: string
  note?: string
}

export const useCreateBudgetItem = () =>
  useInvalidating((data: NewBudgetItem) =>
    api.post('/admin/budget-items', data))

export const useDeleteBudgetItem = () =>
  useInvalidating((id: number) =>
    api.delete(`/admin/budget-items/${id}`))

// ── Milestones ────────────────────────────────────────────────────────────────
export const useUpdateMilestone = () =>
  useInvalidating(({ id, ...data }: { id: number } & Record<string, unknown>) =>
    api.put(`/admin/milestones/${id}`, data))

export const useCreateMilestone = () =>
  useInvalidating((data: { year: string; label: string }) =>
    api.post('/admin/milestones', data))

export const useDeleteMilestone = () =>
  useInvalidating((id: number) =>
    api.delete(`/admin/milestones/${id}`))

// ── Expenses ──────────────────────────────────────────────────────────────────
export const useUpdateExpense = () =>
  useInvalidating(({ id, ...data }: { id: number } & Record<string, unknown>) =>
    api.put(`/admin/expenses/${id}`, data))

export const useCreateExpense = () =>
  useInvalidating((data: Record<string, unknown>) =>
    api.post('/admin/expenses', data))

export const useDeleteExpense = () =>
  useInvalidating((id: number) =>
    api.delete(`/admin/expenses/${id}`))

// ── FAQ ───────────────────────────────────────────────────────────────────────
export const useUpdateFaq = () =>
  useInvalidating(({ id, ...data }: { id: number } & Record<string, unknown>) =>
    api.put(`/admin/faq/${id}`, data))

export const useCreateFaq = () =>
  useInvalidating((data: { question: string; answer: string }) =>
    api.post('/admin/faq', data))

export const useDeleteFaq = () =>
  useInvalidating((id: number) =>
    api.delete(`/admin/faq/${id}`))

// ── Partners ──────────────────────────────────────────────────────────────────
export const useCreatePartner = () =>
  useInvalidating((data: { name: string }) =>
    api.post('/admin/partners', data))

export const useUpdatePartner = () =>
  useInvalidating(({ id, ...data }: { id: number } & Record<string, unknown>) =>
    api.put(`/admin/partners/${id}`, data))

export const useDeletePartner = () =>
  useInvalidating((id: number) =>
    api.delete(`/admin/partners/${id}`))

// ── Testimonials ──────────────────────────────────────────────────────────────
export const useUpdateTestimonial = () =>
  useInvalidating(({ id, ...data }: { id: number } & Record<string, unknown>) =>
    api.put(`/admin/testimonials/${id}`, data))

// ── Gallery ───────────────────────────────────────────────────────────────────
export const useCreateGalleryImage = () =>
  useInvalidating((mediaId: number) =>
    api.post('/admin/gallery', { media_id: mediaId }))

export const useDeleteGalleryImage = () =>
  useInvalidating((id: number) =>
    api.delete(`/admin/gallery/${id}`))
