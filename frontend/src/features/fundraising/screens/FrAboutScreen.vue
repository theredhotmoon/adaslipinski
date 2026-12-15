<script setup lang="ts">
import { ref, inject, computed } from 'vue'
import type { Ref } from 'vue'
import { useI18n } from 'vue-i18n'
import FrCard from '../components/FrCard.vue'
import FrBtn from '../components/FrBtn.vue'
import FrIcon from '../components/FrIcon.vue'
import FrPh from '../components/FrPh.vue'
import FrSectionLabel from '../components/FrSectionLabel.vue'
import InlineText from '@/features/admin/components/InlineText.vue'
import AdminAdd from '@/features/admin/components/AdminAdd.vue'
import AdminDelete from '@/features/admin/components/AdminDelete.vue'
import AdminFormModal from '@/features/admin/components/AdminFormModal.vue'
import AdminImageUpload from '@/features/admin/components/AdminImageUpload.vue'
import {
  useUpdateBeneficiary, useAdminBeneficiary,
  useUpdateMilestone, useCreateMilestone, useDeleteMilestone,
  useUpdateTestimonial, useCreateGalleryImage, useDeleteGalleryImage,
} from '@/features/admin/useCmsApi'
import { siteConfig } from '@/config/site'
import { theme, data as staticData } from '../data'
import type { SiteContent } from '../types'

const { c, r, f } = theme
const { t } = useI18n()
const name = siteConfig.beneficiary.name
const emit = defineEmits<{ donate: [{ amount: number; freq: 'once' | 'monthly' }] }>()

const siteData = inject<Ref<SiteContent>>('siteData')
const child = computed(() => siteData?.value?.child ?? staticData.child as any)
const milestones = computed<SiteContent['milestones']>(
  () => siteData?.value?.milestones ?? staticData.milestones.map((m, i) => ({ id: i + 1, year: m.year, text: m.text }))
)
const galleryLabels = computed(() => [t('about.g1'), t('about.g2'), t('about.g3'), t('about.g4')])
const testimonial = computed(() => siteData?.value?.testimonials?.[0])
const gallery = computed(() => siteData?.value?.gallery ?? [])

const { mutate: patchBeneficiary } = useUpdateBeneficiary()
// The birth date isn't in the public payload — read it from the admin endpoint.
const { data: adminChild } = useAdminBeneficiary()
const birthDate = computed(() => adminChild.value?.birth_date?.slice(0, 10) ?? '')

// The story is edited raw, with {name}/{age} placeholders visible — the public site
// fills them in. Until the family writes one, start from the built-in default.
const raw = { name: '{name}', age: '{age}' }
const storyRaw = computed<string>(
  () => child.value.story
    ?? [t('about.story1', raw), t('about.story2', raw), t('about.story3', raw)].join('\n\n'),
)

function saveBirthDate(e: Event) {
  const value = (e.target as HTMLInputElement).value
  patchBeneficiary({ birth_date: value || null })
}
const today = new Date().toISOString().slice(0, 10)
const { mutate: updateMilestone } = useUpdateMilestone()
const { mutate: createMilestone, isPending: creating } = useCreateMilestone()
const { mutate: deleteMilestone } = useDeleteMilestone()
const { mutate: updateTestimonial } = useUpdateTestimonial()
const { mutate: createGalleryImage } = useCreateGalleryImage()
const { mutate: deleteGalleryImage } = useDeleteGalleryImage()

const showAdd = ref(false)
const newMs = ref({ year: '', label: '' })
function submitMilestone() {
  if (!newMs.value.year || !newMs.value.label) return
  createMilestone({ year: newMs.value.year, label: newMs.value.label }, {
    onSuccess: () => { showAdd.value = false; newMs.value = { year: '', label: '' } }
  })
}
</script>

<template>
  <div style="padding-bottom: 28px;">
    <div style="padding: 16px 18px 6px;">
      <div :style="{ fontSize: '12.5px', fontWeight: 800, color: c.primary, textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: '6px' }">{{ t('about.kicker') }}</div>
      <h1 :style="{ margin: 0, fontFamily: f.heading, fontWeight: f.hWeight, fontSize: '30px', lineHeight: 1.08, letterSpacing: f.hLetter, color: c.ink }">{{ t('about.title', { name }) }}</h1>
    </div>

    <div style="padding: 14px 18px 0;">
      <FrPh :label="t('about.photoAlt', { name })" :h="200" />
      <InlineText
        tag="div"
        data-testid="about-story"
        :value="storyRaw"
        :multiline="true"
        @save="patchBeneficiary({ story: $event })"
        :style="{ marginTop: '16px', color: c.ink, fontSize: '15.5px', lineHeight: 1.65, whiteSpace: 'pre-wrap' }"
      />
      <p :style="{ margin: '6px 0 0', color: c.inkSoft, fontSize: '12px' }">{{ t('about.storyHint') }}</p>

      <label class="flex items-center gap-2 mt-3 text-xs font-bold" :style="{ color: c.inkSoft }">
        {{ t('about.birthDate') }}
        <input
          type="date"
          data-testid="about-birth-date"
          :value="birthDate"
          :max="today"
          class="border border-gray-200 rounded-lg px-2 py-1 text-xs font-semibold text-gray-700"
          @change="saveBirthDate"
        />
        <span v-if="birthDate" class="font-normal">{{ t('about.birthDateHint', { age: child.age }) }}</span>
      </label>
    </div>

    <div style="padding: 18px 18px 0;">
      <FrCard>
        <div :style="{ fontSize: '12.5px', fontWeight: 800, color: c.primary, textTransform: 'uppercase', letterSpacing: '0.04em' }">{{ t('about.diagnosisLabel') }}</div>
        <InlineText
          tag="div"
          :value="child.diagnosis"
          :multiline="true"
          @save="patchBeneficiary({ diagnosis: $event })"
          :style="{ marginTop: '6px', fontWeight: 700, color: c.ink, fontSize: '16px', lineHeight: 1.35 }"
        />
        <InlineText
          tag="p"
          :value="child.diagnosisPlain"
          :multiline="true"
          @save="patchBeneficiary({ diagnosis_plain: $event })"
          :style="{ margin: '8px 0 0', color: c.inkSoft, fontSize: '14px', lineHeight: 1.5 }"
        />
      </FrCard>
    </div>

    <!-- Quote -->
    <div style="padding: 18px 18px 0;">
      <FrCard :style="{ background: c.primarySoft, border: 'none' }">
        <div :style="{ fontFamily: f.heading, fontWeight: f.hWeight, fontSize: '18px', color: c.ink, lineHeight: 1.4, letterSpacing: f.hLetter }">
          {{ testimonial?.quote ?? t('about.quote', { name }) }}
        </div>
        <div :style="{ marginTop: '12px', display: 'flex', alignItems: 'center', gap: '10px' }">
          <FrPh label="foto" :src="testimonial?.photoUrl" :h="42" :radius="999" style="width: 42px; flex-shrink: 0;" />
          <div style="font-size: 12.5px; flex: 1;">
            <div :style="{ fontWeight: 800, color: c.ink }">{{ testimonial?.authorName ?? t('about.quoteAuthor') }}</div>
            <div :style="{ color: c.inkSoft }">{{ testimonial?.authorRole ?? t('about.quoteRole') }}</div>
          </div>
          <AdminImageUpload v-if="testimonial?.id" label="" :alt="testimonial?.authorName" @uploaded="updateTestimonial({ id: testimonial!.id, photo_id: $event.id })" />
        </div>
      </FrCard>
    </div>

    <!-- Milestones -->
    <div style="padding: 24px 18px 0;">
      <FrSectionLabel>{{ t('about.milestones') }}</FrSectionLabel>
      <div style="display: flex; flex-direction: column;">
        <div v-for="(m, i) in milestones" :key="i" style="display: flex; gap: 14px;">
          <div style="display: flex; flex-direction: column; align-items: center;">
            <div :style="{ width: '14px', height: '14px', borderRadius: '999px', background: c.primary, marginTop: '3px', flexShrink: 0, border: `3px solid ${c.primarySoft}` }" />
            <div v-if="i < milestones.length - 1" :style="{ width: '2px', flex: 1, background: c.line, minHeight: '28px' }" />
          </div>
          <div style="padding-bottom: 18px; flex: 1;">
            <div style="display: flex; align-items: center; gap: 8px;">
              <InlineText :value="m.year" @save="updateMilestone({ id: m.id, year: $event })" :style="{ fontWeight: 800, color: c.primary, fontSize: '13px' }" />
              <AdminDelete :label="t('admin.del.milestone')" @click="deleteMilestone(m.id)" />
            </div>
            <InlineText tag="div" :value="m.text" @save="updateMilestone({ id: m.id, label: $event })" :style="{ color: c.ink, fontSize: '15px', marginTop: '1px' }" />
          </div>
        </div>
      </div>
      <AdminAdd :label="t('about.addMilestone')" @click="showAdd = true" />
    </div>

    <!-- Gallery -->
    <div style="padding: 8px 18px 0;">
      <FrSectionLabel>{{ t('about.gallery') }}</FrSectionLabel>
      <div :style="{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px' }">
        <div v-for="g in gallery" :key="g.id" style="position: relative;">
          <FrPh label="" :src="g.url" :h="110" />
          <div style="position: absolute; top: 6px; right: 6px;">
            <AdminDelete :label="t('about.galleryPhotoDel')" @click="deleteGalleryImage(g.id)" />
          </div>
        </div>
        <template v-if="gallery.length === 0">
          <FrPh v-for="(l, i) in galleryLabels" :key="'ph' + i" :label="l" :h="110" />
        </template>
      </div>
      <AdminImageUpload :label="t('about.addGalleryPhoto')" @uploaded="createGalleryImage($event.id)" />
    </div>

    <div style="padding: 22px 18px 0;">
      <FrBtn variant="primary" :full="true" size="lg" :style="{ borderRadius: r + 'px' }" @click="emit('donate', { amount: 100, freq: 'monthly' })">
        <FrIcon name="heart" :size="18" :color="c.primaryInk" /> {{ t('about.donateMonthly', { name }) }}
      </FrBtn>
    </div>

    <!-- Add milestone modal -->
    <AdminFormModal :title="t('about.addMilestone')" :open="showAdd" :saving="creating" @close="showAdd = false" @save="submitMilestone">
      <label class="block mb-3">
        <span class="text-xs font-bold text-gray-500 mb-1 block">{{ t('about.yearLabel') }}</span>
        <input v-model="newMs.year" maxlength="4" placeholder="2026" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:border-emerald-400" />
      </label>
      <label class="block">
        <span class="text-xs font-bold text-gray-500 mb-1 block">{{ t('about.descLabel') }}</span>
        <input v-model="newMs.label" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:border-emerald-400" />
      </label>
    </AdminFormModal>
  </div>
</template>
