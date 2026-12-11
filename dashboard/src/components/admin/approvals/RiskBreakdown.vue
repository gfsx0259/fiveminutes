<template>
  <v-dialog :model-value="request !== null" max-width="560" scrollable @update:model-value="!$event && emit('close')">
    <v-card v-if="request" class="risk-sheet" rounded="xl">
      <header class="risk-sheet__head">
        <RiskGauge :score="request.risk.score" :level="request.risk.level" />
        <div class="risk-sheet__title">
          <span>{{ request.account.name }} · {{ request.cap.country }} {{ request.cap.vertical }} {{ request.cap.model }}, {{ request.cap.capPerDay }} a day</span>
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
        <p class="risk-sheet__same">
          The same factors are on the company card.
          <template v-if="companyScore !== request.risk.score">The company on its own scores {{ companyScore }}%: this request adds {{ request.risk.score - companyScore > 0 ? '+' : '−' }}{{ Math.abs(request.risk.score - companyScore) }} for its size and conversion.</template>
        </p>
      </div>

      <footer class="risk-sheet__foot">
        <UiButton variant="outline" icon="mdi-open-in-new" :to="`/companies?account=${request.account.id}`" @click="emit('close')">Open company card</UiButton>
        <UiButton @click="emit('close')">Close</UiButton>
      </footer>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { riskOf } from '@/adminDemo'
import RiskGauge from '@/components/admin/approvals/RiskGauge.vue'
import { RISK_START, riskLabel, riskRows, type CapRequest } from '@/components/admin/approvals/approvalsModel'
import UiButton from '@/components/ui/UiButton.vue'
import { useAdminDemoStore } from '@/stores/adminDemo'

const props = defineProps<{
  request: CapRequest | null
}>()

const emit = defineEmits<{
  close: []
}>()

const demo = useAdminDemoStore()

const rows = computed(() => (props.request ? riskRows(props.request.risk) : []))
const raising = computed(() => rows.value.filter((row) => row.points > 0))
const lowering = computed(() => rows.value.filter((row) => row.points <= 0))
const companyScore = computed(() => (props.request ? riskOf(demo.world, props.request.account).score : 0))
const sumText = computed(() => {
  const total = rows.value.reduce((sum, row) => sum + row.points, RISK_START)
  const parts = [String(RISK_START), ...rows.value.map((row) => `${row.points < 0 ? '−' : '+'} ${Math.abs(row.points)}`)]
  const clipped = total < 0 ? ' (never below 0)' : total > 100 ? ' (never above 100)' : ''
  return `${parts.join(' ')}${clipped} =`
})
</script>

<style scoped>
.risk-sheet {
  padding: 22px 22px 18px !important;
}

.risk-sheet__head {
  align-items: center;
  display: flex;
  gap: 16px;
}

.risk-sheet__title {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.risk-sheet__title span,
.risk-sheet__title small {
  color: var(--lm-muted);
  font-size: 12.5px;
}

.risk-sheet__title strong {
  font-size: 20px;
}

.risk-sheet__close {
  align-items: center;
  align-self: flex-start;
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  flex: none;
  height: 36px;
  justify-content: center;
  width: 36px;
}

.risk-sheet__close:hover {
  background: var(--lm-lavender);
}

.risk-sheet__body {
  display: flex;
  flex-direction: column;
  gap: 14px;
  margin-top: 16px;
  overflow-y: auto;
}

.risk-sheet__start,
.risk-sheet__sum {
  align-items: baseline;
  color: var(--lm-muted);
  display: flex;
  font-size: 13px;
  gap: 8px;
  justify-content: space-between;
  margin: 0;
}

.risk-sheet__start b,
.risk-sheet__sum b {
  color: var(--lm-foreground);
  font-size: 16px;
  font-variant-numeric: tabular-nums;
}

.risk-sheet__sum {
  border-top: 1px solid var(--lm-lavender);
  padding-top: 12px;
}

.risk-sheet__group h3 {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
  letter-spacing: 0.02em;
  margin: 0 0 6px;
  text-transform: uppercase;
}

.risk-sheet__group ul {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.risk-sheet__group li {
  align-items: flex-start;
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 12px;
  display: flex;
  gap: 12px;
  justify-content: space-between;
  padding: 10px 12px;
}

.risk-sheet__group li div {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.risk-sheet__group strong {
  font-size: 13.5px;
}

.risk-sheet__group small {
  color: var(--lm-muted);
  font-size: 12px;
  line-height: 1.4;
}

.risk-sheet__group li b {
  flex: none;
  font-size: 15px;
  font-variant-numeric: tabular-nums;
}

.risk-sheet__up {
  color: #b3263f;
}

.risk-sheet__down {
  color: var(--success-strong);
}

.risk-sheet__flat {
  color: var(--lm-muted);
}

.risk-sheet__bands {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.risk-sheet__bands span {
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 600;
  padding: 3px 10px;
}

.risk-sheet__bands [data-level='low'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.risk-sheet__bands [data-level='medium'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.risk-sheet__bands [data-level='high'] {
  background: #fde8ed;
  color: #b3263f;
}

.risk-sheet__same {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: 0;
}

.risk-sheet__foot {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: flex-end;
  margin-top: 16px;
}
</style>
