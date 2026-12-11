<template>
  <section class="risk">
    <div class="risk__gauge" role="img" :aria-label="`${view.label}: ${risk.score} out of 100`">
      <svg viewBox="0 0 120 70" aria-hidden="true">
        <path class="risk__track" d="M 8 62 A 52 52 0 0 1 112 62" />
        <path class="risk__value" d="M 8 62 A 52 52 0 0 1 112 62" :stroke="view.color" :stroke-dasharray="`${(risk.score / 100) * ARC} ${ARC}`" />
      </svg>
      <strong :style="{ color: view.color }">{{ risk.score }}%</strong>
      <span :style="{ color: view.color }">{{ view.label }}</span>
    </div>
    <div class="risk__body">
      <p class="risk__lead">A hint before you approve anything. The manager decides, nothing is blocked automatically.</p>
      <ul>
        <li v-for="factor in risk.factors" :key="factor.label">
          <v-icon :icon="factor.points > 0 ? 'mdi-arrow-up-circle-outline' : 'mdi-arrow-down-circle-outline'" size="17" :color="factor.points > 0 ? 'warning' : 'success'" />
          <span>{{ factor.label }}. {{ factor.detail }}.</span>
          <b :data-up="factor.points > 0">{{ factor.points > 0 ? '+' : '−' }}{{ Math.abs(factor.points) }}</b>
        </li>
      </ul>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { DemoRisk } from '@/adminDemo'
import { RISK_VIEW } from '@/components/admin/accounts/accountFacts'

const ARC = 163.4

const props = defineProps<{
  risk: DemoRisk
}>()

const view = computed(() => RISK_VIEW[props.risk.level])
</script>

<style scoped>
.risk {
  align-items: center;
  display: grid;
  gap: 16px 22px;
  grid-template-columns: 150px minmax(0, 1fr);
}

.risk__gauge {
  align-items: center;
  display: flex;
  flex-direction: column;
  position: relative;
}

.risk__gauge svg {
  display: block;
  width: 150px;
}

.risk__gauge path {
  fill: none;
  stroke-linecap: round;
  stroke-width: 11;
}

.risk__track {
  stroke: var(--lm-lavender);
}

.risk__gauge strong {
  font-size: 26px;
  font-variant-numeric: tabular-nums;
  letter-spacing: -0.5px;
  line-height: 1;
  margin-top: -34px;
}

.risk__gauge span {
  font-size: 12.5px;
  font-weight: 700;
  margin-top: 4px;
}

.risk__lead {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: 0 0 8px;
}

.risk ul {
  display: flex;
  flex-direction: column;
  gap: 7px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.risk li {
  align-items: flex-start;
  display: flex;
  font-size: 13.5px;
  gap: 8px;
  line-height: 1.4;
}

.risk li .v-icon {
  flex: 0 0 auto;
  margin-top: 1px;
}

.risk li span {
  flex: 1;
  min-width: 0;
}

.risk li b {
  color: var(--success-strong);
  flex: 0 0 auto;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
}

.risk li b[data-up='true'] {
  color: var(--yellow-strong);
}

@container (max-width: 520px) {
  .risk {
    grid-template-columns: minmax(0, 1fr);
    justify-items: center;
  }

  .risk__body {
    justify-self: stretch;
  }
}
</style>
