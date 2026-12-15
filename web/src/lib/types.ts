// Mirror of frontend/src/features/fundraising/types.ts. Kept in sync by hand so the
// Astro render layer and the SPA can't silently drift apart. If the CMS payload
// shape changes, update BOTH this file and the SPA's types.ts.

export interface BudgetItemData {
  dbId: number
  id: string
  name: string
  freq: string
  cost: number
  note: string
  icon: string
  /** How `cost` recurs. Absent (older API) → monthly. */
  costType?: CostType
}

export type CostType = 'monthly' | 'yearly' | 'one_off'

export interface ProgressPost {
  id: number
  date: string
  tag: string
  title: string
  body: string
  img: string
  imgUrl?: string
  amount: number | null
  /** Diary photo gallery, in admin order. Absent on older APIs. */
  photos?: { id: number; url: string; alt?: string | null }[]
  /** YouTube video id (embedded via youtube-nocookie.com). */
  videoId?: string | null
}

export interface ExpenseData {
  id: number
  date: string
  desc: string
  amount: number
  place: string
  invoice: boolean
  invoiceUrl?: string
}

export interface FaqItem {
  id: number
  q: string
  a: string
}

export interface FoundationData {
  name: string
  krs: string
  nip: string
  regon: string
  cel: string
  address: string
  web: string
  blikPhone: string
  email: string
  phone: string
  accounts: { cur: string; iban: string }[]
  links: { label: string; href: string }[]
}

export interface MilestoneData {
  id: number
  year: string
  text: string
}

export interface PartnerData {
  id: number
  name: string
  logoUrl?: string
}

export interface SiteContent {
  child: {
    name: string
    fullName: string
    age: number
    /** ISO date; when set, `age` is computed from it by the CMS. */
    birthDate?: string | null
    /** Family-written story (paragraphs split by blank lines); null → i18n default. */
    story?: string | null
    diagnosis: string
    diagnosisPlain: string
    heroKicker: string
    heroTitle: string
    heroSubtitle: string
    ctaLabel: string
    ctaBarLabel: string
    recurringDefault: boolean
    heroImageUrl?: string
  }
  budget: {
    total: number
    nfz: number
    gap: number
    totals?: { monthly: number; yearly: number; oneOff: number }
    items: BudgetItemData[]
  }
  milestones: MilestoneData[]
  progress: ProgressPost[]
  expenses: ExpenseData[]
  yearSummary: { year: number; in: number; out: number; left: number; tax: number } | null
  faq: FaqItem[]
  partners: PartnerData[]
  foundation: FoundationData
  amounts: number[]
  testimonials: { id: number; quote: string; authorName: string; authorRole: string; photoUrl?: string }[]
  gallery: { id: number; url: string }[]
  settings: SiteSettings
  /** Admin overrides of section headings, keyed by i18n key (e.g. "budget.title"). */
  texts?: Record<string, string>
}

export interface SiteSettings {
  /** SPA-only; the Astro site has a single design. Included for completeness. */
  layout: 'classic' | 'editorial' | 'dashboard'
  /** Public sections the admin has hidden on this site. */
  hiddenSections: string[]
  /** Boolean display options; absent (older API) means off. */
  options?: Partial<Record<SiteOption, boolean>>
}

/** Admin display options (opt-in donation CTAs, summary cards). */
export type SiteOption =
  | 'heroDonateButton'
  | 'heroPaymentMethods'
  | 'budgetFundButtons'
  | 'budgetSummary'
  | 'expensesSummary'

/** Defaults, mirroring backend SiteSettings::OPTIONS — used when the API omits a key. */
export const SITE_OPTION_DEFAULTS: Record<SiteOption, boolean> = {
  heroDonateButton: false,
  heroPaymentMethods: false,
  budgetFundButtons: false,
  budgetSummary: true,
  expensesSummary: false,
}

/** Whether an admin display option is on (falls back to the backend default). */
export function siteOption(site: Pick<SiteContent, 'settings'>, key: SiteOption): boolean {
  const value = site.settings?.options?.[key]
  return typeof value === 'boolean' ? value : SITE_OPTION_DEFAULTS[key]
}

/** Budget items grouped by how their cost recurs, in display order; empty groups dropped. */
export function groupBudgetItems(items: BudgetItemData[]) {
  const order: CostType[] = ['monthly', 'yearly', 'one_off']
  return order
    .map((type) => {
      const groupItems = items.filter((it) => (it.costType ?? 'monthly') === type)
      return { type, items: groupItems, total: groupItems.reduce((sum, it) => sum + it.cost, 0) }
    })
    .filter((g) => g.items.length > 0)
}

/**
 * Everything for the Gallery section: the standalone gallery photos first, then every
 * diary post's photos (newest post first), without duplicates.
 */
export function galleryImages(site: Pick<SiteContent, 'gallery' | 'progress'>) {
  const seen = new Set<string>()
  const out: { url: string; alt?: string | null }[] = []
  const add = (url: string | undefined, alt?: string | null) => {
    if (url && !seen.has(url)) {
      seen.add(url)
      out.push({ url, alt })
    }
  }
  site.gallery.forEach((g) => add(g.url))
  site.progress.forEach((p) => p.photos?.forEach((ph) => add(ph.url, ph.alt)))
  return out
}
