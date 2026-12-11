<template>
  <span class="risk-pill" :style="{ color: view.color, background: view.soft }" :title="`${view.label}: ${risk.score}% (a hint, never a block)`">
    <i :style="{ background: view.color }" />{{ risk.score }}%
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { DemoRisk } from '@/adminDemo'
import { RISK_VIEW } from '@/components/admin/accounts/accountFacts'

const props = defineProps<{
  risk: DemoRisk
}>()

const view = computed(() => RISK_VIEW[props.risk.level])
</script>

<style scoped>
.risk-pill {
  align-items: center;
  border-radius: 999px;
  display: inline-flex;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  gap: 5px;
  padding: 2px 9px 2px 7px;
  white-space: nowrap;
}

.risk-pill i {
  border-radius: 50%;
  flex: 0 0 6px;
  height: 6px;
}
</style>
