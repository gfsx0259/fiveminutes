<template>
  <div class="risk-gauge" :data-level="level" :class="{ 'risk-gauge--small': small }" role="img" :aria-label="`Risk ${score}%`">
    <svg viewBox="0 0 64 64" aria-hidden="true">
      <circle class="risk-gauge__track" cx="32" cy="32" r="26" />
      <circle class="risk-gauge__arc" cx="32" cy="32" r="26" :stroke-dasharray="`${arc} ${circle}`" />
    </svg>
    <span class="risk-gauge__value"><b :class="{ 'risk-gauge__full': score >= 100 }">{{ score }}</b><small>%</small></span>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  score: number
  level: 'low' | 'medium' | 'high'
  small?: boolean
}>()

const circle = 2 * Math.PI * 26
const arc = computed(() => (Math.max(0, Math.min(100, props.score)) / 100) * circle)
</script>

<style scoped>
.risk-gauge {
  --tone: var(--success-strong);
  flex: none;
  height: 76px;
  position: relative;
  width: 76px;
}

.risk-gauge--small {
  height: 60px;
  width: 60px;
}

.risk-gauge[data-level='medium'] {
  --tone: #d98a00;
}

.risk-gauge[data-level='high'] {
  --tone: #d6324f;
}

.risk-gauge svg {
  display: block;
  height: 100%;
  transform: rotate(-90deg);
  width: 100%;
}

.risk-gauge circle {
  fill: none;
  stroke-width: 7;
}

.risk-gauge__track {
  stroke: var(--lm-lavender);
}

.risk-gauge__arc {
  stroke: var(--tone);
  stroke-linecap: round;
}

.risk-gauge__value {
  align-items: baseline;
  color: var(--lm-foreground);
  display: flex;
  inset: 0;
  justify-content: center;
  padding-top: 25px;
  position: absolute;
}

.risk-gauge--small .risk-gauge__value {
  padding-top: 22px;
}

.risk-gauge__value b {
  font-size: 22px;
  font-variant-numeric: tabular-nums;
  line-height: 1;
}

.risk-gauge__value .risk-gauge__full {
  font-size: 18px;
}

.risk-gauge--small .risk-gauge__value b {
  font-size: 14px;
}

.risk-gauge__value small {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 600;
}
</style>
