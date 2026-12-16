<template>
  <UiEmpty
    v-if="filtered"
    icon="mdi-filter-variant-remove"
    :title="`No ${noun} match`"
    :text="filterText"
    compact
    plain
  >
    <UiButton variant="outline" icon="mdi-refresh" @click="emit('reset')">Reset filters</UiButton>
  </UiEmpty>
  <UiEmpty
    v-else
    :icon="emptyIcon"
    :title="emptyTitle"
    :text="emptyText"
    compact
    plain
  >
    <slot />
  </UiEmpty>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'

const props = withDefaults(defineProps<{
  /** Plural entity for the filtered title, e.g. "orders" → "No orders match". */
  noun: string
  filtered: boolean
  /** Singular for the filter subtext, e.g. "order" → "…every order." */
  unit?: string
  emptyIcon?: string
  emptyTitle?: string
  emptyText?: string
  filterText?: string
}>(), {
  unit: '',
  emptyIcon: 'mdi-table-off',
  emptyTitle: '',
  emptyText: '',
  filterText: '',
})

const emit = defineEmits<{
  reset: []
}>()

const emptyTitle = computed(() => props.emptyTitle || `No ${props.noun} yet`)

const filterText = computed(() => {
  if (props.filterText) return props.filterText
  const every = props.unit || props.noun
  return `Nothing fits these filters and this search. Clear them to see every ${every}.`
})
</script>
