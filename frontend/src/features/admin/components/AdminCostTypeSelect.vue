<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '@/features/auth/store'
import type { CostType } from '@/features/fundraising/types'

// Inline "cost type" picker for a budget item. Admin-only; read-only viewers see the
// plain unit label rendered by the parent instead.
defineProps<{ value: CostType; testid?: string }>()
const emit = defineEmits<{ save: [CostType] }>()

const { t } = useI18n()
const auth = useAuthStore()
const types: CostType[] = ['monthly', 'yearly', 'one_off']
</script>

<template>
  <select
    v-if="auth.isAuthenticated"
    :data-testid="testid"
    :value="value"
    :aria-label="t('budget.costType')"
    class="text-xs font-bold border border-gray-200 rounded-lg px-2 py-1 bg-white text-gray-700"
    @change="emit('save', ($event.target as HTMLSelectElement).value as CostType)"
  >
    <option v-for="type in types" :key="type" :value="type">{{ t(`budget.costTypes.${type}`) }}</option>
  </select>
</template>
