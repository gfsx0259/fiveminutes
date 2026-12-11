<template>
  <template v-if="partner">
    <section v-if="account.crm" class="sheet-int__card">
      <header class="sheet-int__title">
        <CrmLogo :slug="slugOf(account.crm.adapter)" :size="40" />
        <div>
          <h3>{{ account.crm.adapter }}</h3>
          <p>Checked {{ since(account.crm.checkedAt, now) }}</p>
        </div>
        <StatusChip :status="account.crm.state" :tone="CRM_VIEW[account.crm.state].tone" :label="CRM_VIEW[account.crm.state].label" />
      </header>
      <dl class="sheet-int__facts">
        <div>
          <dt>Endpoint</dt>
          <dd><CopyableText :text="account.crm.endpoint" truncate max-width="100%" toast-label="Endpoint" /></dd>
        </div>
        <div v-if="account.crm.lastError">
          <dt>Last error</dt>
          <dd class="sheet-int__error">{{ account.crm.lastError }}</dd>
        </div>
      </dl>
      <div class="sheet-int__buttons">
        <UiButton v-if="account.crm.state === 'paused'" icon="mdi-play" @click="emit('action', 'resume-crm')">Resume deliveries</UiButton>
        <UiButton v-else variant="outline" icon="mdi-pause" @click="emit('action', 'pause-crm')">Pause deliveries</UiButton>
        <UiButton v-if="row.notDelivered > 0" variant="outline" icon="mdi-send-outline" @click="emit('action', 'resend-failed')">Resend {{ count(row.notDelivered) }} not delivered</UiButton>
      </div>
    </section>
    <UiEmpty
      v-else
      icon="mdi-lan-disconnect"
      title="No CRM connected"
      :text="account.status === 'invited' ? 'The partner connects a CRM after accepting the invitation. Until then leads stay in their lead list.' : 'Leads stay in the partner’s lead list. The partner connects a CRM in their cabinet.'"
      compact
    />

    <section v-if="account.crm" class="sheet-int__card">
      <header class="sheet-int__head">
        <div>
          <h3>Deliveries in 24 h</h3>
          <p>Every lead sent to the CRM, with retries</p>
        </div>
        <UiButton variant="ghost" icon="mdi-arrow-right" :to="`/deliveries?partner=${account.id}`">All deliveries</UiButton>
      </header>
      <div class="sheet-int__stats">
        <RouterLink v-for="stat in stats" :key="stat.label" :to="stat.to" class="sheet-int__stat" :data-tone="stat.tone">
          <span>{{ stat.label }}</span>
          <strong>{{ count(stat.value) }}</strong>
        </RouterLink>
      </div>
      <ul v-if="latest.length" class="sheet-int__list">
        <li v-for="delivery in latest" :key="delivery.id">
          <StatusChip :status="delivery.status" :tone="DELIVERY_TONE[delivery.status]" :label="DELIVERY_LABEL[delivery.status]" />
          <span class="sheet-int__what">
            <strong><CountryFlag :code="delivery.country" :size="14" />{{ delivery.country }} · {{ delivery.vertical }} · {{ delivery.model }}</strong>
            <small>{{ delivery.error ?? `CRM lead ${delivery.crmLeadId ?? '—'}` }}</small>
          </span>
          <span class="sheet-int__when">
            <span>{{ ago(delivery.at, now) }}</span>
            <small>HTTP {{ delivery.response.status }} · {{ seconds(delivery.durationMs) }}</small>
          </span>
        </li>
      </ul>
      <p v-else class="sheet-int__none">No leads were sent in the last 24 hours.</p>
    </section>
  </template>

  <template v-else>
    <section class="sheet-int__card">
      <header class="sheet-int__title">
        <span class="sheet-int__key"><v-icon icon="mdi-key-variant" size="20" /></span>
        <div>
          <h3>API key</h3>
          <p>{{ account.api ? `Issued ${dayDate(account.api.keyCreatedAt)} · ${since(account.api.keyCreatedAt, now)}` : 'Not issued' }}</p>
        </div>
        <StatusChip v-if="account.status === 'active'" status="active" tone="success" label="Accepting leads" />
        <StatusChip v-else-if="account.status === 'invited'" status="invited" tone="lavender" label="Waiting for the owner" />
        <StatusChip v-else status="stopped" tone="error" label="Leads rejected" />
      </header>
      <dl class="sheet-int__facts">
        <div>
          <dt>Last lead</dt>
          <dd :class="{ 'sheet-int__error': silent }">{{ row.lastLeadAt === null ? 'Never' : `${stamp(row.lastLeadAt)} · ${since(row.lastLeadAt, now)}` }}</dd>
        </div>
        <div>
          <dt>Leads today</dt>
          <dd>{{ count(today.leads) }} sent · {{ count(today.sold) }} sold</dd>
        </div>
        <div>
          <dt>Traffic sources</dt>
          <dd>{{ account.trafficSources.join(', ') || '—' }}</dd>
        </div>
        <div>
          <dt>Countries</dt>
          <dd>{{ account.countries.join(', ') || '—' }}</dd>
        </div>
      </dl>
      <div v-if="account.api && account.status !== 'invited'" class="sheet-int__buttons">
        <UiButton variant="outline" icon="mdi-key-change" class="sheet-int__danger" @click="emit('action', 'rotate-key')">Issue new key</UiButton>
        <span class="sheet-int__hint">The old key stops working at once. Use it when the key leaked or the affiliate asks for it.</span>
      </div>
    </section>
  </template>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { daysOf, totalsOf, DAY, type DeliveryStatus, type DemoAccount } from '@/adminDemo'
import { ago, count, CRM_VIEW, dayDate, since, type AccountAction, type AccountRow } from '@/components/admin/accounts/accountFacts'
import { useNow } from '@/components/admin/accounts/useNow'
import CopyableText from '@/components/CopyableText.vue'
import CountryFlag from '@/components/CountryFlag.vue'
import CrmLogo from '@/components/integration/CrmLogo.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { stamp } from '@/dates'
import { startOfDay } from '@/purchases'
import { useAdminDemoStore } from '@/stores/adminDemo'

const DELIVERY_TONE: Record<DeliveryStatus, string> = { delivered: 'success', duplicate: 'default', failed: 'error', retrying: 'warning' }
const DELIVERY_LABEL: Record<DeliveryStatus, string> = { delivered: 'Delivered', duplicate: 'Duplicate', failed: 'Failed', retrying: 'Retrying' }

const props = defineProps<{
  account: DemoAccount
  row: AccountRow
}>()

const emit = defineEmits<{
  action: [action: AccountAction]
}>()

const demo = useAdminDemoStore()
const now = useNow()

const partner = computed(() => props.account.role === 'partner')
const silent = computed(() => props.row.problems.some((problem) => problem.key === 'silent'))

const recent = computed(() => demo.world.deliveries
  .filter((delivery) => delivery.partnerId === props.account.id && delivery.at > now.value - DAY)
  .sort((left, right) => right.at - left.at))

const latest = computed(() => recent.value.slice(0, 6))

const stats = computed(() => {
  const base = `/deliveries?partner=${props.account.id}`
  const of = (status: DeliveryStatus) => recent.value.filter((delivery) => delivery.status === status).length
  return [
    { label: 'Delivered', value: of('delivered'), tone: 'success', to: base },
    { label: 'Failed', value: of('failed'), tone: of('failed') ? 'danger' : '', to: `/deliveries?status=failed&partner=${props.account.id}` },
    { label: 'Retrying', value: of('retrying'), tone: of('retrying') ? 'warning' : '', to: base },
    { label: 'Duplicates', value: of('duplicate'), tone: '', to: base },
  ]
})

const today = computed(() => totalsOf(daysOf(demo.world, startOfDay(now.value), now.value + 1, props.account.id)))

function slugOf(adapter: string): string {
  return adapter.toLowerCase().replace(/\s+/g, '-')
}

function seconds(ms: number): string {
  return ms >= 1000 ? `${(ms / 1000).toFixed(1)} s` : `${ms} ms`
}
</script>

<style scoped>
.sheet-int__card {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 16px;
}

.sheet-int__title {
  align-items: center;
  display: flex;
  gap: 12px;
}

.sheet-int__title > div {
  flex: 1;
  min-width: 0;
}

.sheet-int__title h3,
.sheet-int__head h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.sheet-int__title p,
.sheet-int__head p {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 2px 0 0;
}

.sheet-int__key {
  align-items: center;
  background: var(--success-soft);
  border-radius: 10px;
  color: var(--success-strong);
  display: inline-flex;
  flex: 0 0 40px;
  height: 40px;
  justify-content: center;
}

.sheet-int__head {
  --lm-control-height: 32px;
  align-items: flex-start;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  justify-content: space-between;
}

.sheet-int__facts {
  background: #f8f7ff;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
  padding: 14px 16px;
}

.sheet-int__facts > div {
  display: grid;
  gap: 12px;
  grid-template-columns: 130px minmax(0, 1fr);
}

.sheet-int__facts dt {
  color: var(--lm-muted);
  font-size: 13px;
}

.sheet-int__facts dd {
  font-size: 13px;
  font-weight: 600;
  margin: 0;
  min-width: 0;
  overflow-wrap: anywhere;
}

.sheet-int__error {
  color: #b82732;
}

.sheet-int__buttons {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
}

.sheet-int__hint {
  color: var(--lm-muted);
  flex: 1 1 220px;
  font-size: 12.5px;
  line-height: 1.4;
}

.sheet-int__danger {
  border-color: #e7a3b2 !important;
  color: #b82732 !important;
}

.sheet-int__stats {
  display: grid;
  gap: 8px;
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.sheet-int__stat {
  background: #f8f7ff;
  border: 1px solid transparent;
  border-radius: 12px;
  color: inherit;
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 10px 12px;
  text-decoration: none;
}

.sheet-int__stat:hover {
  border-color: var(--lm-border);
}

.sheet-int__stat span {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
}

.sheet-int__stat strong {
  font-size: 19px;
  font-variant-numeric: tabular-nums;
}

.sheet-int__stat[data-tone='success'] strong {
  color: var(--success-strong);
}

.sheet-int__stat[data-tone='danger'] {
  background: #fff5f7;
}

.sheet-int__stat[data-tone='danger'] strong {
  color: #b82732;
}

.sheet-int__stat[data-tone='warning'] strong {
  color: var(--yellow-strong);
}

.sheet-int__list {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 0;
  padding: 0;
}

.sheet-int__list li {
  align-items: center;
  border-top: 1px solid var(--lm-lavender);
  display: grid;
  gap: 12px;
  grid-template-columns: 92px minmax(0, 1fr) auto;
  padding: 9px 0;
}

.sheet-int__list li > :first-child {
  justify-self: start;
}

.sheet-int__what,
.sheet-int__when {
  display: flex;
  flex-direction: column;
  gap: 1px;
  line-height: 1.3;
  min-width: 0;
}

.sheet-int__what strong {
  align-items: center;
  display: flex;
  font-size: 13px;
  font-weight: 600;
  gap: 6px;
  white-space: nowrap;
}

.sheet-int__what small,
.sheet-int__when small {
  color: var(--lm-muted);
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sheet-int__when {
  align-items: flex-end;
  font-size: 12.5px;
  white-space: nowrap;
}

.sheet-int__none {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

@container (max-width: 520px) {
  .sheet-int__stats {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .sheet-int__facts > div {
    gap: 2px;
    grid-template-columns: minmax(0, 1fr);
  }

  .sheet-int__list li {
    grid-template-columns: minmax(0, 1fr) auto;
  }

  .sheet-int__list li > :first-child {
    grid-column: 1 / -1;
    justify-self: start;
  }
}
</style>
