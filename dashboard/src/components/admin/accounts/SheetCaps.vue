<template>
  <section class="sheet-caps">
    <header class="sheet-caps__head">
      <div>
        <h3>Caps</h3>
        <p v-if="fulfilment.total">{{ fulfilment.done }} of {{ fulfilment.total }} recent caps were filled. Real CR is visible to admins only.</p>
        <p v-else>Daily volumes the affiliate promised and what they delivered.</p>
      </div>
      <UiButton v-if="pending.length" variant="outline" icon="mdi-arrow-right" to="/approvals?tab=caps">Approvals</UiButton>
    </header>

    <div v-if="pending.length" class="sheet-caps__pending">
      <h4>Waiting for approval</h4>
      <ul>
        <li v-for="cap in pending" :key="cap.id">
          <span class="sheet-caps__what">
            <strong><CountryPick :code="cap.country" label="name" :size="15" /><span>· {{ cap.vertical }} · {{ cap.model }}</span></strong>
            <small>{{ cap.capPerDay }} leads a day at {{ dollars(cap.priceCents / 100) }} · asked {{ stamp(cap.requestedAt) }} · declared CR {{ percent(cap.declaredCr) }}</small>
          </span>
          <RiskPill :risk="riskOf(demo.world, account, cap)" />
        </li>
      </ul>
    </div>

    <ul v-if="done.length" class="sheet-caps__list">
      <li v-for="cap in done" :key="cap.id">
        <span class="sheet-caps__what">
          <strong><CountryPick :code="cap.country" label="name" :size="15" /><span>· {{ cap.vertical }}</span></strong>
          <small>{{ cap.day === null ? '' : dayDate(cap.day) }}</small>
        </span>
        <span class="sheet-caps__fill">
          <span class="sheet-caps__bar"><i :style="{ width: `${Math.min(100, fillOf(cap) * 100)}%` }" :data-ok="fillOf(cap) >= 0.9" /></span>
          <small>{{ cap.delivered ?? 0 }} of {{ cap.capPerDay }} · <b :data-ok="fillOf(cap) >= 0.9">{{ Math.round(fillOf(cap) * 100) }}%</b></small>
        </span>
        <span class="sheet-caps__cr">
          <small>Declared {{ percent(cap.declaredCr) }}</small>
          <small v-if="cap.realCr !== null" :data-low="cap.declaredCr - cap.realCr > 0.02">Real {{ percent(cap.realCr) }}</small>
          <small v-else>Real CR: too early</small>
        </span>
      </li>
    </ul>
    <UiEmpty v-else-if="!pending.length" icon="mdi-speedometer" title="No caps yet" text="Approved caps and how they were filled appear here." compact plain />
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { capFulfilment, riskOf, type DemoAccount, type DemoCap } from '@/adminDemo'
import { dayDate } from '@/components/admin/accounts/accountFacts'
import RiskPill from '@/components/admin/accounts/RiskPill.vue'
import CountryPick from '@/components/CountryPick.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { stamp } from '@/dates'
import { dollars } from '@/money'
import { useAdminDemoStore } from '@/stores/adminDemo'

const props = defineProps<{
  account: DemoAccount
}>()

const demo = useAdminDemoStore()

const fulfilment = computed(() => capFulfilment(props.account))
const pending = computed(() => props.account.caps.filter((cap) => cap.status === 'pending'))
const done = computed(() => props.account.caps
  .filter((cap) => cap.status === 'approved' && cap.delivered !== null && cap.day !== null)
  .sort((left, right) => (right.day ?? 0) - (left.day ?? 0))
  .slice(0, 8))

function fillOf(cap: DemoCap): number {
  return cap.capPerDay > 0 ? (cap.delivered ?? 0) / cap.capPerDay : 0
}

function percent(value: number): string {
  return `${(value * 100).toFixed(1)}%`
}
</script>

<style scoped>
.sheet-caps {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 14px 16px;
}

.sheet-caps__head {
  align-items: flex-start;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  justify-content: space-between;
}

.sheet-caps__head h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.sheet-caps__head p {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 2px 0 0;
}

.sheet-caps__pending {
  background: var(--yellow-soft);
  border-radius: 12px;
  padding: 10px 12px;
}

.sheet-caps__pending h4 {
  color: var(--yellow-strong);
  font-size: 12.5px;
  font-weight: 700;
  margin: 0 0 6px;
}

.sheet-caps ul {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 0;
  padding: 0;
}

.sheet-caps li {
  align-items: center;
  display: flex;
  gap: 12px;
  justify-content: space-between;
  padding: 6px 0;
}

.sheet-caps__list li {
  border-top: 1px solid var(--lm-lavender);
  display: grid;
  gap: 4px 14px;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr) minmax(0, 0.8fr);
  padding: 9px 0;
}

.sheet-caps__what {
  display: flex;
  flex-direction: column;
  gap: 1px;
  min-width: 0;
}

.sheet-caps__what strong {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-size: 13.5px;
  gap: 0 6px;
}

.sheet-caps small {
  color: var(--lm-muted);
  font-size: 12px;
}

.sheet-caps__fill,
.sheet-caps__cr {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.sheet-caps__cr {
  gap: 1px;
}

.sheet-caps__bar {
  background: var(--lm-lavender);
  border-radius: 999px;
  display: block;
  height: 6px;
  overflow: hidden;
}

.sheet-caps__bar i {
  background: #e0607e;
  border-radius: 999px;
  display: block;
  height: 100%;
}

.sheet-caps__bar i[data-ok='true'] {
  background: var(--success-strong);
}

.sheet-caps__fill b {
  color: #b82732;
  font-variant-numeric: tabular-nums;
}

.sheet-caps__fill b[data-ok='true'] {
  color: var(--success-strong);
}

.sheet-caps__cr small[data-low='true'] {
  color: #b82732;
  font-weight: 600;
}

@container (max-width: 560px) {
  .sheet-caps__list li {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  }

  .sheet-caps__what {
    grid-column: 1 / -1;
  }
}
</style>
