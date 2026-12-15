<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import AdminFormModal from './AdminFormModal.vue'
import { useAdminTexts, useUpdateAdminTexts, type TextLocale, type TextValues } from '../useCmsApi'

// Edit the public site's section headings (kicker / title / subtitle) in both
// languages. Empty field = the site's built-in text, shown as the placeholder.
const props = defineProps<{ open: boolean }>()
const emit = defineEmits<{ close: [] }>()
const { t } = useI18n()

const { data, isLoading } = useAdminTexts()
const { mutateAsync, isPending } = useUpdateAdminTexts()

const LOCALES: TextLocale[] = ['pl', 'en']
const draft = ref<Record<string, Record<TextLocale, string>>>({})

// Keys grouped by section ("budget.title" → "budget"), in server order.
const groups = computed(() => {
  const out = new Map<string, string[]>()
  for (const key of data.value?.keys ?? []) {
    const section = key.split('.')[0]
    out.set(section, [...(out.get(section) ?? []), key])
  }
  return [...out.entries()]
})

watch(
  () => [props.open, data.value] as const,
  () => {
    if (!props.open || !data.value) return
    draft.value = Object.fromEntries(
      data.value.keys.map((key) => [
        key,
        { pl: data.value!.values[key]?.pl ?? '', en: data.value!.values[key]?.en ?? '' },
      ]),
    )
  },
  { immediate: true },
)

/** The built-in text for a key, shown as a placeholder (placeholders kept raw). */
function builtIn(key: string, locale: TextLocale) {
  return t(key, { name: '{name}', age: '{age}' }, { locale })
}

const fieldLabel = (key: string) => t(`admin.texts.fields.${key.split('.')[1]}`)

async function save() {
  // Send only what changed; an emptied field clears the override.
  const changes: TextValues = {}
  for (const [key, values] of Object.entries(draft.value)) {
    for (const locale of LOCALES) {
      const before = data.value?.values[key]?.[locale] ?? ''
      if (values[locale].trim() !== before) {
        changes[key] = { ...changes[key], [locale]: values[locale].trim() }
      }
    }
  }
  if (Object.keys(changes).length > 0) await mutateAsync(changes)
  emit('close')
}
</script>

<template>
  <AdminFormModal
    :title="t('admin.texts.title')"
    :open="open"
    :saving="isPending"
    @close="emit('close')"
    @save="save"
  >
    <div v-if="isLoading" class="text-sm text-gray-400">{{ t('common.loading') }}</div>
    <template v-else>
      <p class="text-xs text-gray-400 mb-4">{{ t('admin.texts.hint') }}</p>
      <section v-for="[section, keys] in groups" :key="section" class="mb-5">
        <p class="text-xs font-bold text-gray-500 mb-2 uppercase tracking-wide">
          {{ t(`admin.settings.sections.${section}`) }}
        </p>
        <div v-for="key in keys" :key="key" class="mb-3">
          <span class="text-xs font-semibold text-gray-700 mb-1 block">{{ fieldLabel(key) }}</span>
          <div class="flex flex-col gap-1.5">
            <label v-for="locale in LOCALES" :key="locale" class="flex items-center gap-2">
              <span class="w-6 text-[11px] font-bold text-gray-400 uppercase">{{ locale }}</span>
              <input
                v-if="draft[key]"
                v-model="draft[key][locale]"
                :data-testid="`text-${key}-${locale}`"
                :placeholder="builtIn(key, locale)"
                class="flex-1 border border-gray-200 rounded-xl px-3 py-2 text-sm outline-none focus:border-emerald-400"
              />
            </label>
          </div>
        </div>
      </section>
    </template>
  </AdminFormModal>
</template>
