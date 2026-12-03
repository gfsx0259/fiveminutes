<template>
  <div class="wallet-activity">
    <template v-if="loading">
      <div v-for="index in 5" :key="index" class="wallet-activity__row">
        <UiSkeleton width="34px" height="34px" radius="10px" />
        <div class="wallet-activity__text"><UiSkeleton width="70%" /><UiSkeleton width="40%" height="11px" class="mt-2" /></div>
        <UiSkeleton width="64px" />
      </div>
    </template>
    <UiEmpty
      v-else-if="entries.length === 0"
      icon="mdi-wallet-outline"
      title="No wallet activity yet"
      text="Top-ups and lead charges show up here."
      compact
      plain
    />
    <template v-for="(entry, index) in loading ? [] : entries" :key="entry.key">
    <p v-if="index === 0 || entries[index - 1]?.day !== entry.day" class="wallet-activity__day">{{ entry.day }}</p>
    <div class="wallet-activity__row">
      <span class="wallet-activity__icon" :data-flow="entry.incoming ? 'in' : 'out'">
        <v-icon :icon="entry.icon" size="17" />
      </span>
      <div class="wallet-activity__text">
        <div class="wallet-activity__title">{{ entry.title }}</div>
        <div class="wallet-activity__meta">{{ entry.meta }}</div>
      </div>
      <span class="wallet-activity__amount" :class="{ 'wallet-activity__amount--in': entry.incoming }">
        {{ entry.incoming ? '+' : '−' }}{{ dollars(entry.amount) }}
      </span>
    </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSkeleton from '@/components/ui/UiSkeleton.vue'
import { dayTitle } from '@/dates'
import { dollars } from '@/money'
import { HOUR, timeOf, type Purchase } from '@/purchases'
import type { CabinetLead } from '@/stores/leads'
import type { WalletTransaction } from '@/stores/wallet'
import { entryTypeOf, entryTypeView, type EntryType } from '@/walletEntries'

const props = withDefaults(defineProps<{
  transactions: WalletTransaction[]
  purchases?: Purchase[]
  leads?: CabinetLead[]
  now: number
  loading?: boolean
}>(), {
  purchases: () => [],
  leads: () => [],
  loading: false,
})

interface Entry {
  key: string
  day: string
  at: number
  incoming: boolean
  amount: number
  icon: string
  title: string
  meta: string
}

const countries = computed(() => new Map([
  ...props.purchases.map((purchase) => [purchase.lead.uuid, purchase.lead.country] as const),
  ...props.leads.map((lead) => [lead.uuid, lead.country] as const),
]))

const entries = computed(() => {
  const hours = new Map<string, { hour: number, type: EntryType, list: WalletTransaction[] }>()
  const rows: Entry[] = []
  for (const transaction of props.transactions) {
    const at = Date.parse(transaction.createdAt)
    const type = entryTypeView(entryTypeOf(transaction))
    if (type.value === 'charge' || type.value === 'payout') {
      const hour = Math.floor(at / HOUR) * HOUR
      const key = `${type.value}-${hour}`
      const group = hours.get(key) ?? { hour, type: type.value, list: [] }
      group.list.push(transaction)
      hours.set(key, group)
      continue
    }
    rows.push({
      key: transaction.id,
      day: dayTitle(at, props.now),
      at,
      incoming: type.incoming,
      amount: transaction.amountCents / 100,
      icon: type.icon,
      title: type.label,
      meta: timeOf(at),
    })
  }
  for (const [key, { hour, type, list }] of hours) {
    const view = entryTypeView(type)
    const geos = [...new Set(list.map((transaction) => countries.value.get(transaction.leadUuid ?? '') ?? '').filter(Boolean))]
    rows.push({
      key,
      day: dayTitle(hour, props.now),
      at: hour + HOUR - 1,
      incoming: view.incoming,
      amount: list.reduce((sum, transaction) => sum + transaction.amountCents / 100, 0),
      icon: view.icon,
      title: `${view.plural} · ${timeOf(hour)}–${timeOf(hour + HOUR)}`,
      meta: [`${list.length} ${list.length === 1 ? 'lead' : 'leads'}`, geos.slice(0, 3).join(', ') + (geos.length > 3 ? ` +${geos.length - 3}` : '')]
        .filter(Boolean)
        .join(' · '),
    })
  }
  return rows.sort((left, right) => right.at - left.at).slice(0, 5)
})
</script>

<style scoped>
.wallet-activity {
  display: flex;
  flex-direction: column;
}

.wallet-activity__row {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: grid;
  gap: 10px;
  grid-template-columns: 32px minmax(0, 1fr) auto;
  padding: 10px 2px;
}

.wallet-activity__row:last-child {
  border-bottom: 0;
}

.wallet-activity__icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 10px;
  color: var(--lm-primary-deep);
  display: flex;
  height: 32px;
  justify-content: center;
  width: 32px;
}

.wallet-activity__icon[data-flow='in'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.wallet-activity__text {
  min-width: 0;
}

.wallet-activity__title {
  font-size: 13px;
  font-weight: 600;
}

.wallet-activity__meta {
  color: var(--lm-muted);
  font-size: 12px;
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.wallet-activity__amount {
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.wallet-activity__amount--in {
  color: var(--success-strong);
}

.wallet-activity__day {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  margin: 10px 0 2px;
  text-transform: uppercase;
}

.wallet-activity__day:first-child {
  margin-top: 0;
}

.wallet-activity__empty {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 8px 2px;
}
</style>
