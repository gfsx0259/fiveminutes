<template>
  <StatGrid :count="figures.length" :hero="figures[0]?.hero === true">
    <StatCard
      v-for="figure in figures"
      :key="figure.label"
      :icon="figure.icon"
      :label="figure.label"
      :value="figure.value"
      :note="figure.note"
      :hint="figure.hint"
      :tone="figure.tone"
      :hero="figure.hero"
      :main="figure.main"
      :loading="loading"
    />
  </StatGrid>
</template>

<script setup lang="ts">
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'

export interface FundsFigure {
  label: string
  value: string
  note: string
  icon: string
  hint?: string
  tone?: 'primary' | 'success' | 'danger' | 'warning' | 'info'
  main?: boolean
  hero?: boolean
}

withDefaults(defineProps<{
  figures: FundsFigure[]
  loading?: boolean
}>(), {
  loading: false,
})
</script>
