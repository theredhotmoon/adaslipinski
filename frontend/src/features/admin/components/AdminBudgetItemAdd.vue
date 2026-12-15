<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AdminAdd from './AdminAdd.vue'
import AdminFormModal from './AdminFormModal.vue'
import { useCreateBudgetItem, type NewBudgetItem } from '../useCmsApi'
import type { CostType } from '@/features/fundraising/types'

// "Add budget item" affordance + its form. Only shown to admins (AdminAdd gates it).
const { t } = useI18n()
const { mutate, isPending } = useCreateBudgetItem()

const types: CostType[] = ['monthly', 'yearly', 'one_off']
const blank = (): NewBudgetItem => ({ name: '', cost_pln: 0, cost_type: 'monthly', frequency: '', note: '' })

const open = ref(false)
const form = ref<NewBudgetItem>(blank())

function submit() {
  if (!form.value.name.trim() || form.value.cost_pln < 0) return
  mutate(
    { ...form.value, name: form.value.name.trim() },
    { onSuccess: () => { open.value = false; form.value = blank() } },
  )
}

const input = 'w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:border-emerald-400'
const label = 'text-xs font-bold text-gray-500 mb-1 block'
</script>

<template>
  <AdminAdd :label="t('budget.addItem')" testid="budget-add" @click="open = true" />

  <AdminFormModal :title="t('budget.addItem')" :open="open" :saving="isPending" @close="open = false" @save="submit">
    <label class="block mb-3">
      <span :class="label">{{ t('budget.itemName') }}</span>
      <input v-model="form.name" data-testid="budget-new-name" :class="input" />
    </label>
    <div class="flex gap-3 mb-3">
      <label class="block flex-1">
        <span :class="label">{{ t('budget.itemCost') }}</span>
        <input v-model.number="form.cost_pln" data-testid="budget-new-cost" type="number" min="0" :class="input" />
      </label>
      <label class="block flex-1">
        <span :class="label">{{ t('budget.costType') }}</span>
        <select v-model="form.cost_type" data-testid="budget-new-type" :class="input">
          <option v-for="type in types" :key="type" :value="type">{{ t(`budget.costTypes.${type}`) }}</option>
        </select>
      </label>
    </div>
    <label class="block mb-3">
      <span :class="label">{{ t('budget.itemFreq') }}</span>
      <input v-model="form.frequency" :class="input" />
    </label>
    <label class="block">
      <span :class="label">{{ t('budget.itemNote') }}</span>
      <textarea v-model="form.note" rows="2" :class="input" />
    </label>
  </AdminFormModal>
</template>
