<template>
  <v-dialog :model-value="request !== null" max-width="560" scrollable @update:model-value="!$event && emit('close')">
    <v-card v-if="request" class="risk-sheet" rounded="xl">
      <header class="risk-sheet__head">
        <RiskGauge :score="request.risk.score" :level="request.risk.level" />
        <div class="risk-sheet__title">
          <span>{{ request.buyer.email || 'Affiliate' }} · {{ request.geo }} {{ verticalLabel(request.vertical) }} {{ modelLabel(request.paymentModel) }}, {{ request.volume }} a day</span>
          <strong>{{ riskLabel(request.risk.level) }}</strong>
          <small>A hint, not a verdict: you can approve at any score.</small>
        </div>
        <button type="button" class="risk-sheet__close" aria-label="Close" @click="emit('close')">
          <v-icon icon="mdi-close" size="20" />
        </button>
      </header>

      <div class="risk-sheet__body">
        <p class="risk-sheet__start"><span>Every company starts at</span><b>{{ RISK_START }}</b></p>

        <section v-if="raising.length" class="risk-sheet__group">
          <h3><v-icon icon="mdi-arrow-up-circle-outline" size="16" />What raises the score</h3>
          <ul>
            <li v-for="row in raising" :key="row.label">
              <div>
                <strong>{{ row.text }}</strong>
                <small>{{ row.tip }}</small>
              </div>
              <b class="risk-sheet__up">+{{ row.points }}</b>
            </li>
          </ul>
        </section>

        <section v-if="lowering.length" class="risk-sheet__group">
          <h3><v-icon icon="mdi-arrow-down-circle-outline" size="16" />What lowers it</h3>
          <ul>
            <li v-for="row in lowering" :key="row.label">
              <div>
                <strong>{{ row.text }}</strong>
                <small>{{ row.tip }}</small>
              </div>
              <b :class="row.points < 0 ? 'risk-sheet__down' : 'risk-sheet__flat'">{{ row.points < 0 ? '−' : '' }}{{ Math.abs(row.points) }}</b>
            </li>
          </ul>
        </section>

        <p class="risk-sheet__sum">
          <span>{{ sumText }}</span>
          <b>{{ request.risk.score }}%</b>
        </p>

        <div class="risk-sheet__bands" aria-hidden="true">
          <span data-level="low">Low · under 35</span>
          <span data-level="medium">Medium · 35 to 59</span>
          <span data-level="high">High · 60 and more</span>
        </div>
      </div>

      <footer class="risk-sheet__foot">
        <UiButton @click="emit('close')">Close</UiButton>
      </footer>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import RiskGauge from '@/components/admin/approvals/RiskGauge.vue'
import { RISK_START, riskLabel, riskRows, type CapApprovalItem } from '@/components/admin/approvals/approvalsModel'
import UiButton from '@/components/ui/UiButton.vue'
import { modelLabel, verticalLabel } from '@/marketOptions'

const props = defineProps<{
  request: CapApprovalItem | null
}>()

const emit = defineEmits<{
  close: []
}>()

const rows = computed(() => (props.request ? riskRows(props.request.risk) : []))
const raising = computed(() => rows.value.filter((row) => row.points > 0))
const lowering = computed(() => rows.value.filter((row) => row.points <= 0))
const sumText = computed(() => {
  const total = rows.value.reduce((sum, row) => sum + row.points, RISK_START)
  const parts = [String(RISK_START), ...rows.value.map((row) => `${row.points < 0 ? '−' : '+'} ${Math.abs(row.points)}`)]
  const clipped = total < 0 ? ' (never below 0)' : total > 100 ? ' (never above 100)' : ''
  return `${parts.join(' ')}${clipped} =`
})
</script>

<style scoped>
.risk-sheet {
  overflow: hidden;
}

.risk-sheet__head {
  align-items: flex-start;
  background: #fafaff;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  gap: 14px;
  padding: 20px 20px 16px;
}

.risk-sheet__title {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.risk-sheet__title span {
  color: var(--lm-muted);
  font-size: 13px;
  line-height: 1.35;
}

.risk-sheet__title strong {
  font-size: 18px;
}

.risk-sheet__title small {
  color: var(--lm-muted);
  font-size: 12.5px;
}

.risk-sheet__close {
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  flex: none;
  height: 36px;
  margin: -6px -6px 0 0;
  width: 36px;
}

.risk-sheet__close:hover {
  background: var(--lm-lavender);
  color: var(--lm-foreground);
}

.risk-sheet__body {
  display: flex;
  flex-direction: column;
  gap: 18px;
  padding: 18px 20px 8px;
}

.risk-sheet__start {
  align-items: center;
  display: flex;
  gap: 8px;
  justify-content: space-between;
  margin: 0;
}

.risk-sheet__start span {
  color: var(--lm-muted);
  font-size: 13px;
}

.risk-sheet__start b {
  font-size: 16px;
  font-variant-numeric: tabular-nums;
}

.risk-sheet__group h3 {
  align-items: center;
  display: flex;
  font-size: 13px;
  font-weight: 600;
  gap: 6px;
  margin: 0 0 10px;
}

.risk-sheet__group ul {
  display: flex;
  flex-direction: column;
  gap: 10px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.risk-sheet__group li {
  align-items: flex-start;
  display: flex;
  gap: 12px;
  justify-content: space-between;
}

.risk-sheet__group li div {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.risk-sheet__group strong {
  font-size: 13.5px;
  font-weight: 600;
  line-height: 1.35;
}

.risk-sheet__group small {
  color: var(--lm-muted);
  font-size: 12px;
  line-height: 1.35;
}

.risk-sheet__up,
.risk-sheet__down,
.risk-sheet__flat {
  flex: none;
  font-size: 14px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.risk-sheet__up {
  color: #d6324f;
}

.risk-sheet__down {
  color: var(--success-strong);
}

.risk-sheet__flat {
  color: var(--lm-muted);
}

.risk-sheet__sum {
  align-items: center;
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 12px;
  display: flex;
  gap: 12px;
  justify-content: space-between;
  margin: 0;
  padding: 12px 14px;
}

.risk-sheet__sum span {
  color: var(--lm-muted);
  font-size: 12.5px;
  font-variant-numeric: tabular-nums;
  line-height: 1.4;
}

.risk-sheet__sum b {
  font-size: 20px;
  font-variant-numeric: tabular-nums;
}

.risk-sheet__bands {
  display: grid;
  gap: 6px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.risk-sheet__bands span {
  border-radius: 8px;
  font-size: 11.5px;
  font-weight: 600;
  padding: 8px 10px;
  text-align: center;
}

.risk-sheet__bands span[data-level='low'] {
  background: color-mix(in srgb, var(--success-strong) 14%, white);
  color: var(--success-strong);
}

.risk-sheet__bands span[data-level='medium'] {
  background: #fff4d6;
  color: #9a6b00;
}

.risk-sheet__bands span[data-level='high'] {
  background: #ffe4ea;
  color: #d6324f;
}

.risk-sheet__foot {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  padding: 8px 20px 20px;
}
</style>
