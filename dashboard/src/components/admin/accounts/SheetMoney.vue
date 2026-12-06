<template>
  <StatGrid :count="3" :min="150">
    <StatCard dense label="Balance" :value="dollars(account.balanceCents / 100)" :note="partner ? 'Not spent on leads yet' : 'Earned and not withdrawn'" main />
    <template v-if="partner">
      <StatCard dense label="Spends a day" hint="Average of the last 7 full days" :value="dollars(row.dailyCents / 100)" note="7-day average" />
      <StatCard
        dense
        label="Lasts"
        :value="row.runway === null ? '—' : runwayText(row.runway, false)"
        :note="runwayNote"
        :tone="runwayTone(row.runway) === 'danger' ? 'danger' : 'primary'"
      />
    </template>
    <template v-else>
      <StatCard dense label="Held for withdrawal" :value="dollars(account.heldCents / 100)" :note="account.heldCents ? 'Waiting in Balances' : 'No withdrawal waiting'" :quiet="account.heldCents === 0" />
      <StatCard dense label="Paid out in 30 days" :value="dollars(paidOutCents / 100)" :note="paidOutNote" :quiet="paidOutCents === 0" />
    </template>
  </StatGrid>

  <section class="sheet-money__card">
    <header class="sheet-money__head">
      <div>
        <h3>Latest transactions</h3>
        <p>The last {{ entries.length || 10 }} movements of this balance</p>
      </div>
      <UiButton variant="ghost" icon="mdi-arrow-right" :to="`/ledger?account=${account.id}`">All transactions</UiButton>
    </header>
    <ul v-if="entries.length" class="sheet-money__list">
      <li v-for="entry in entries" :key="entry.id">
        <span class="sheet-money__icon" :style="{ '--tone': LEDGER_VIEW[entry.type].color }"><v-icon :icon="LEDGER_VIEW[entry.type].icon" size="16" /></span>
        <span class="sheet-money__what">
          <strong>{{ LEDGER_VIEW[entry.type].label }}</strong>
          <small>{{ stamp(entry.at) }} · {{ detailOf(entry) }}</small>
        </span>
        <span class="sheet-money__amount">
          <b :class="{ 'sheet-money__in': entry.amountCents > 0 }">{{ signed(entry.amountCents) }}</b>
          <small>{{ dollars(entry.balanceAfterCents / 100) }}</small>
        </span>
      </li>
    </ul>
    <UiEmpty v-else icon="mdi-swap-vertical" title="No money movements yet" :text="partner ? 'Top-ups and lead charges show up here.' : 'Payouts for leads and withdrawals show up here.'" compact plain />
  </section>

  <div class="sheet-money__foot">
    <UiButton icon="mdi-scale-balance" @click="emit('action', 'adjust')">Adjust balance</UiButton>
    <UiButton v-if="!partner && account.heldCents > 0" variant="outline" icon="mdi-arrow-top-right" to="/balances">Withdrawal in Balances</UiButton>
    <UiButton v-else-if="partner" variant="outline" icon="mdi-tray-arrow-down" to="/balances">Top-ups in Balances</UiButton>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { DAY, type DemoAccount, type DemoLedgerEntry } from '@/adminDemo'
import { LEDGER_VIEW, runwayText, runwayTone, type AccountAction, type AccountRow } from '@/components/admin/accounts/accountFacts'
import { useNow } from '@/components/admin/accounts/useNow'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { stamp } from '@/dates'
import { dollars } from '@/money'
import { useAdminDemoStore } from '@/stores/adminDemo'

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

const own = computed(() => demo.world.ledger.filter((entry) => entry.accountId === props.account.id))
const entries = computed(() => [...own.value].sort((left, right) => right.at - left.at).slice(0, 10))

const withdrawals = computed(() => own.value.filter((entry) => entry.type === 'withdrawal' && entry.at > now.value - 30 * DAY))
const paidOutCents = computed(() => withdrawals.value.reduce((sum, entry) => sum - entry.amountCents, 0))
const paidOutNote = computed(() => {
  const count = withdrawals.value.length
  return count ? `${count} ${count === 1 ? 'withdrawal' : 'withdrawals'}` : 'Nothing withdrawn'
})

const runwayNote = computed(() => {
  const runway = props.row.runway
  if (runway === null) return props.account.status === 'active' ? 'No spend in the last 7 days' : 'Not buying now'
  if (runway <= 0) return 'Orders are stopped'
  if (runway > 14) return 'At the current spend'
  return `Until ${stamp(now.value + runway * DAY)}`
})

function signed(cents: number): string {
  return `${cents > 0 ? '+' : '−'}${dollars(Math.abs(cents) / 100)}`
}

function detailOf(entry: DemoLedgerEntry): string {
  if (entry.type === 'adjustment') {
    return [entry.note, entry.reference === entry.note ? '' : entry.reference, entry.by].filter(Boolean).join(' · ')
  }
  if (entry.type === 'charge' || entry.type === 'buyer_credit') return entry.reference
  return entry.reference || entry.note
}
</script>

<style scoped>
.sheet-money__card {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 14px 16px 6px;
}

.sheet-money__head {
  --lm-control-height: 32px;
  align-items: flex-start;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  justify-content: space-between;
}

.sheet-money__head h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.sheet-money__head p {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 2px 0 0;
}

.sheet-money__list {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 0;
  padding: 0;
}

.sheet-money__list li {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  gap: 12px;
  padding: 10px 0;
}

.sheet-money__list li:last-child {
  border-bottom: 0;
}

.sheet-money__icon {
  align-items: center;
  background: color-mix(in srgb, var(--tone) 13%, #fff);
  border-radius: 9px;
  color: var(--tone);
  display: inline-flex;
  flex: 0 0 30px;
  height: 30px;
  justify-content: center;
}

.sheet-money__what {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 1px;
  line-height: 1.3;
  min-width: 0;
}

.sheet-money__what strong {
  font-size: 13px;
  font-weight: 600;
}

.sheet-money__what small,
.sheet-money__amount small {
  color: var(--lm-muted);
  font-size: 12px;
}

.sheet-money__what small {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sheet-money__amount {
  align-items: flex-end;
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  gap: 1px;
  line-height: 1.3;
}

.sheet-money__amount b {
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.sheet-money__amount small {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.sheet-money__in {
  color: var(--success-strong);
}

.sheet-money__foot {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
</style>
