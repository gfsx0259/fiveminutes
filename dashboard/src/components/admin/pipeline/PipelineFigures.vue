<template>
  <StatGrid :count="4" :min="mobile ? 150 : 0" class="pfig" :class="{ 'pfig--dense': mobile }">
    <StatCard
      icon="mdi-view-column-outline"
      :label="`${plural} in the funnel`"
      :value="String(stats.total)"
      :note="`${prospects} still in KYC`"
    />
    <StatCard
      icon="mdi-timer-alert-outline"
      label="Stuck too long"
      hint="Companies that stay in a stage longer than its limit. Set the limits in Edit stages."
      :value="String(stats.stuck)"
      :note="stats.stuck ? 'Over their stage limit' : 'Everyone moves on in time'"
      tone="warning"
      :quiet="stats.stuck === 0"
      :pressed="stuckOnly"
      @click="emit('toggle-stuck')"
    />
    <StatCard
      icon="mdi-phone-return-outline"
      label="Worth winning back"
      :hint="`Companies that stopped ${role === 'partner' ? 'buying' : 'sending'}. The volume is what they did in the last 30 days.`"
      :value="String(stats.lost.length)"
      :note="stats.lost.length ? stats.lostVolume : 'Nobody has stopped'"
      tone="danger"
      :quiet="stats.lost.length === 0"
      @click="emit('show-stopped')"
    />
    <StatCard
      icon="mdi-filter-variant"
      label="Reached active stage"
      hint="From KYC to the active stage. Share of all companies in the funnel that got to the active stage, stopped ones included."
      :value="stats.conversion === null ? '—' : `${stats.conversion}%`"
      :note="`${stats.reached} of ${stats.total} got to ${activeTitle}`"
      tone="success"
    />
  </StatGrid>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { ROLE_PLURAL, type AccountRole, type DemoStage } from '@/adminDemo'
import type { PipelineStats } from '@/components/admin/pipeline/pipelineModel'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import { useViewport } from '@/viewport'

const props = defineProps<{
  role: AccountRole
  stats: PipelineStats
  stages: DemoStage[]
  prospects: number
  stuckOnly: boolean
}>()

const emit = defineEmits<{
  'toggle-stuck': []
  'show-stopped': []
}>()

const { mobile } = useViewport()
const plural = computed(() => ROLE_PLURAL[props.role])
const activeTitle = computed(() => props.stages.find((stage) => stage.id === 'active')?.title ?? 'active')
</script>

<style scoped>
.pfig {
  margin-bottom: 16px;
}

.pfig--dense :deep(.stat-grid) {
  grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
}

.pfig--dense :deep(.stat-card) {
  gap: 0;
  min-height: 0;
  padding: 14px;
}
</style>
