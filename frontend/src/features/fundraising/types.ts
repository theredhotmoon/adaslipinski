export interface BudgetItemData {
  dbId: number
  id: string
  name: string
  freq: string
  cost: number
  note: string
  icon: string
  /** How `cost` recurs. Absent (static fallback) → monthly. */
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
  /** Diary photo gallery, in admin order. */
  photos?: { id: number; url: string; alt?: string | null }[]
  /** YouTube video id, when the post has a video. */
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
    /** Family-written story ({name}/{age} placeholders); null → i18n default. */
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
  /** Admin overrides of the public site's section headings (by i18n key). */
  texts?: Record<string, string>
}

export type LayoutId = 'classic' | 'editorial' | 'dashboard'

export interface SiteSettings {
  /** Active desktop layout (admin-controlled; visitors no longer switch). */
  layout: LayoutId
  /** Public sections hidden on the Astro site (SPA still renders everything). */
  hiddenSections: string[]
  /** Boolean display options for the Astro site (e.g. opt-in donation CTAs). */
  options: Record<SiteOption, boolean>
}

export type SiteOption =
  | 'heroDonateButton'
  | 'heroPaymentMethods'
  | 'budgetFundButtons'
  | 'budgetSummary'
  | 'expensesSummary'
