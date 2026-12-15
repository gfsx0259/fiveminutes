<template>
  <div class="ledger-figures" :class="{ 'ledger-figures--compact': compact }">
    <div class="ledger-figures__grid">
      <StatCard
        v-for="card in cards"
        :key="card.value"
        :icon="card.icon"
        :label="card.label"
        :hint="card.hint"
        :value="card.amount"
        :note="card.note"
        :tone="card.tone"
        :quiet="card.quiet"
        :dense="compact"
        :pressed="active === card.value"
        @click="emit('pick', active === card.value ? '' : card.value)"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { AccountRole } from '@/desk'
import StatCard from '@/components/ui/StatCard.vue'
import { countText, type LedgerFilterType, type LedgerTotals } from '@/components/admin/ledger/ledgerModel'
import { dollars, wholeDollars } from '@/money'

interface Card {
  value: LedgerFilterType
  icon: string
  label: string
  hint: string
  amount: string
  note: string
  tone: 'primary' | 'success' | 'danger' | 'warning' | 'info'
  quiet: boolean
}

const props = defineProps<{
  totals: LedgerTotals
  active: LedgerFilterType | ''
  scope: AccountRole | ''
  compact: boolean
}>()

const emit = defineEmits<{
  pick: [type: LedgerFilterType | '']
}>()

function money(cents: number): string {
  return props.compact ? wholeDollars(cents / 100) : dollars(cents / 100)
}

function signed(cents: number): string {
  return `${cents > 0 ? '+' : cents < 0 ? '−' : ''}${money(Math.abs(cents))}`
}

const cards = computed((): Card[] => {
  const totals = props.totals
  const margin = totals.feeBaseCents ? `${((totals.feeCents / totals.feeBaseCents) * 100).toFixed(1)}%` : '0%'
  const buyerScope = props.scope === 'buyer'
  const partnerScope = props.scope === 'partner'
  const withdrawalNote = [
    totals.withdrawal.count ? countText(totals.withdrawal.count, 'paid out', 'paid out') : 'None in this period',
    totals.withdrawal_return.count ? countText(totals.withdrawal_return.count, 'returned', 'returned') : '',
  ].filter(Boolean).join(' · ')
  const adjustmentNote = totals.adjustment.count
    ? [totals.adjustment.added ? `${totals.adjustment.added} added` : '', totals.adjustment.subtracted ? `${totals.adjustment.subtracted} subtracted` : ''].filter(Boolean).join(' · ')
    : 'None in this period'
  return [
    {
      value: 'fee',
      icon: 'mdi-percent-outline',
      label: 'Platform fee',
      hint: buyerScope
        ? 'What the organization kept from the value of these affiliates’ leads before paying them'
        : partnerScope
          ? 'The fee on the leads these partners bought. A CPA lead brings it once it is approved'
          : 'What the organization earned on delivered CPL and approved CPA leads',
      amount: money(totals.feeCents),
      note: partnerScope ? `${margin} of partner charges` : `${margin} of the paid leads’ price`,
      tone: 'success',
      quiet: totals.feeCents === 0,
    },
    {
      value: 'charge',
      icon: 'mdi-cart-arrow-down',
      label: 'Partner charges',
      hint: 'CPL leads on delivery, CPA leads when sold. A partner discount, if any, comes off the catalog price first',
      amount: money(totals.charge.cents),
      note: totals.charge.count ? `${countText(totals.charge.leads, 'lead', 'leads')} · ${countText(totals.charge.accounts, 'partner', 'partners')}` : 'None in this period',
      tone: 'primary',
      quiet: totals.charge.count === 0,
    },
    {
      value: 'buyer_credit',
      icon: 'mdi-cash-plus',
      label: 'Paid to affiliates',
      hint: 'Affiliates get what the partner paid, minus the platform fee, for delivered CPL and approved CPA leads',
      amount: money(totals.buyer_credit.cents),
      note: totals.buyer_credit.count ? `${countText(totals.buyer_credit.leads, 'lead', 'leads')} · ${countText(totals.buyer_credit.accounts, 'affiliate', 'affiliates')}` : 'None in this period',
      tone: 'info',
      quiet: totals.buyer_credit.count === 0,
    },
    {
      value: 'deposit',
      icon: 'mdi-arrow-bottom-left',
      label: 'Top-ups',
      hint: 'Money credited to balances after a top-up request was checked',
      amount: money(totals.deposit.cents),
      note: totals.deposit.count ? `${countText(totals.deposit.count, 'top-up', 'top-ups')} · ${countText(totals.deposit.accounts, 'account', 'accounts')}` : 'None in this period',
      tone: 'success',
      quiet: totals.deposit.count === 0,
    },
    {
      value: 'withdrawal',
      icon: 'mdi-arrow-top-right',
      label: 'Withdrawals',
      hint: 'Money paid out of balances. A rejected or cancelled withdrawal comes back as a separate entry.',
      amount: money(totals.withdrawal.cents - totals.withdrawal_return.cents),
      note: withdrawalNote,
      tone: 'danger',
      quiet: totals.withdrawal.count === 0,
    },
    {
      value: 'adjustment',
      icon: 'mdi-plus-minus-variant',
      label: 'Adjustments',
      hint: 'Balances changed by hand by admins, net. Each one has a reason and is in Activity.',
      amount: totals.adjustment.count ? signed(totals.adjustment.cents) : money(0),
      note: adjustmentNote,
      tone: 'warning',
      quiet: totals.adjustment.count === 0,
    },
  ]
})
</script>

<style scoped>
.ledger-figures {
  container-type: inline-size;
  min-width: 0;
}

.ledger-figures__grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.ledger-figures--compact .ledger-figures__grid {
  gap: 10px;
}

@container (min-width: 1480px) {
  .ledger-figures__grid {
    grid-template-columns: repeat(6, minmax(0, 1fr));
  }
}

@container (max-width: 760px) {
  .ledger-figures__grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@container (max-width: 300px) {
  .ledger-figures__grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
