<template>
  <section class="wallet-hero">
    <svg class="wallet-hero__wave" viewBox="0 0 400 160" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 150C120 160 170 40 400 10L400 160L0 160Z" fill="#6847e8" fill-opacity=".18" />
      <path d="M10 140C140 150 200 60 400 40" fill="none" stroke="#8f74ff" stroke-opacity=".35" />
    </svg>
    <div>
      <div class="wallet-hero__label"><v-icon icon="mdi-wallet-outline" size="16" />Wallet balance</div>
      <div class="wallet-hero__amount">{{ whole }}<small>.{{ cents }}</small></div>
      <div v-if="loading" class="wallet-hero__runway wallet-hero__runway--wait">{{ buyer ? 'Counting your earnings…' : 'Counting your spend…' }}</div>
      <div v-else class="wallet-hero__runway" :class="{ 'wallet-hero__runway--low': low }">
        <v-icon :icon="low ? 'mdi-alert-outline' : buyer ? 'mdi-trending-up' : 'mdi-timer-sand'" size="14" />
        {{ runway }}
      </div>
      <div v-if="pending" class="wallet-hero__pending">
        <v-icon icon="mdi-clock-outline" size="14" />
        {{ pending }}
      </div>
    </div>
    <div class="wallet-hero__stats">
      <div v-for="stat in stats" :key="stat.label" class="wallet-hero__stat">
        <span>{{ stat.label }}</span>
        <template v-if="loading">
          <i class="wallet-hero__shimmer" />
          <i class="wallet-hero__shimmer wallet-hero__shimmer--short" />
        </template>
        <template v-else>
          <strong>{{ stat.value }}</strong>
          <em>{{ stat.note }}</em>
        </template>
      </div>
    </div>
    <div v-if="session.can('wallet.manage')" class="wallet-hero__actions">
      <UiButton v-if="!buyer" variant="ghost" class="wallet-hero__add" icon="mdi-plus" @click="router.push(fundsRoute('deposit'))">
        Add funds
      </UiButton>
      <UiButton variant="ghost" :class="buyer ? 'wallet-hero__add' : 'wallet-hero__withdraw'" :icon="buyer ? 'mdi-arrow-top-right' : undefined" @click="router.push(fundsRoute('withdraw'))">
        Withdraw
      </UiButton>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import UiButton from '@/components/ui/UiButton.vue'
import { dateTime, fundsRoute } from '@/funds'
import { dollars, wholeDollars } from '@/money'
import { leadsLeft, openOrdersOf, reservedOf } from '@/orderBook'
import { between, DAY, momentOf, startOfDay, totalsOf, type Purchase } from '@/purchases'
import type { OrderRow } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { useFundsStore } from '@/stores/funds'
import { useWalletStore } from '@/stores/wallet'

const props = withDefaults(defineProps<{
  now: number
  purchases?: Purchase[]
  orders?: OrderRow[]
  waitingCents?: number
  waitingCount?: number
  loading?: boolean
  buyer?: boolean
}>(), {
  purchases: () => [],
  orders: () => [],
  waitingCents: 0,
  waitingCount: 0,
  loading: false,
  buyer: false,
})

const router = useRouter()
const session = useSessionStore()
const wallet = useWalletStore()
const funds = useFundsStore()

const balance = computed(() => (session.payload?.user?.balanceCents ?? 0) / 100)
const whole = computed(() => dollars(balance.value).split('.')[0])
const cents = computed(() => dollars(balance.value).split('.')[1] ?? '00')

const pendingRequests = computed(() => (funds.overview?.requests ?? []).filter((request) => request.status === 'pending' && request.kind === (props.buyer ? 'withdrawal' : 'deposit')))
const pending = computed(() => {
  if (!pendingRequests.value.length) return ''
  const total = pendingRequests.value.reduce((sum, request) => sum + request.amountCents, 0) / 100
  return props.buyer ? `${dollars(total)} withdrawal held for the payout` : `${dollars(total)} top-up in review`
})

function creditsSince(from: number): { amount: number, count: number } {
  const list = wallet.transactions.filter((transaction) => transaction.kind === 'buyer_lead_credit'
    && transaction.direction === 'credit'
    && Date.parse(transaction.createdAt) >= from)
  return { amount: list.reduce((sum, transaction) => sum + transaction.amountCents / 100, 0), count: list.length }
}

const dailySpend = computed(() => {
  const today = startOfDay(props.now)
  return totalsOf(between(props.purchases, today - 6 * DAY, props.now + 1)).spent / 7
})

const days = computed(() => (dailySpend.value > 0 ? balance.value / dailySpend.value : Infinity))
const low = computed(() => !props.buyer && days.value < 2)
const runway = computed(() => {
  if (props.buyer) {
    const week = creditsSince(startOfDay(props.now) - 6 * DAY)
    return week.count ? `${dollars(week.amount)} paid to you in the last 7 days` : 'No payouts in the last 7 days'
  }
  return Number.isFinite(days.value)
    ? `Enough for ≈ ${days.value.toFixed(1)} days at your average spend of the last 7 days (${wholeDollars(dailySpend.value)}/day)`
    : 'No spend in the last 7 days'
})

const lastDeposit = computed(() => wallet.transactions.find((transaction) => ['deposit', 'adjustment'].includes(transaction.kind) && transaction.direction === 'credit'))
const lastPayout = computed(() => (funds.overview?.requests ?? [])
  .filter((request) => request.kind === 'withdrawal' && request.status === 'completed')
  .sort((left, right) => Date.parse(right.resolvedAt ?? right.createdAt) - Date.parse(left.resolvedAt ?? left.createdAt))[0] ?? null)

const stats = computed(() => {
  if (props.buyer) {
    const today = creditsSince(startOfDay(props.now))
    return [
      { label: 'Paid today', value: dollars(today.amount), note: `${today.count} ${today.count === 1 ? 'lead' : 'leads'} since 00:00` },
      { label: 'Waiting for partners', value: dollars(props.waitingCents / 100), note: `${props.waitingCount.toLocaleString('en-US')} CPA ${props.waitingCount === 1 ? 'lead' : 'leads'} to decide` },
      {
        label: 'Last payout',
        value: lastPayout.value ? dollars((lastPayout.value.settledCents ?? lastPayout.value.amountCents) / 100) : '—',
        note: lastPayout.value ? dateTime(lastPayout.value.resolvedAt ?? lastPayout.value.createdAt) : 'No payouts yet',
      },
    ]
  }
  const today = startOfDay(props.now)
  const charges = wallet.transactions.filter((transaction) => transaction.kind === 'partner_lead_charge'
    && transaction.direction === 'debit'
    && Date.parse(transaction.createdAt) >= today)
  const charged = charges.reduce((sum, transaction) => sum + transaction.amountCents / 100, 0)
  const open = openOrdersOf(props.orders)
  const left = open.reduce((sum, order) => sum + leadsLeft(order), 0).toLocaleString('en-US')
  return [
    { label: 'Charged today', value: dollars(charged), note: `${charges.length} ${charges.length === 1 ? 'lead' : 'leads'} since 00:00` },
    { label: 'Open orders need', value: dollars(reservedOf(props.orders)), note: `${open.length} open ${open.length === 1 ? 'order' : 'orders'}, ${left} leads left` },
    {
      label: 'Last top-up',
      value: lastDeposit.value ? dollars(lastDeposit.value.amountCents / 100) : '—',
      note: lastDeposit.value ? momentOf(Date.parse(lastDeposit.value.createdAt), props.now) : 'No top-ups yet',
    },
  ]
})
</script>

<style scoped>
.wallet-hero {
  align-items: center;
  background:
    radial-gradient(ellipse at 92% 140%, #6847e8d0, transparent 55%),
    radial-gradient(ellipse at 35% -60%, #4b30c466, transparent 60%),
    linear-gradient(120deg, #191e3a, #221d4f);
  border-radius: var(--lm-radius);
  box-shadow: 0 10px 30px #1a154a29;
  color: #fff;
  display: grid;
  gap: 24px;
  grid-template-columns: minmax(230px, 1fr) minmax(0, 2fr) auto;
  overflow: hidden;
  padding: 20px 24px;
  position: relative;
}

.wallet-hero > :not(.wallet-hero__wave) {
  position: relative;
}

.wallet-hero__wave {
  height: 100%;
  opacity: 0.55;
  pointer-events: none;
  position: absolute;
  right: 0;
  top: 0;
  width: 55%;
}

.wallet-hero__label {
  align-items: center;
  color: #bfc5e5;
  display: flex;
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
}

.wallet-hero__amount {
  font-size: 34px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  letter-spacing: -1px;
  margin-top: 6px;
}

.wallet-hero__amount small {
  color: #cfd2f5;
  font-size: 20px;
  font-weight: 600;
}

.wallet-hero__runway {
  align-items: center;
  background: rgb(255 255 255 / 10%);
  border-radius: 999px;
  color: #dfe2ff;
  display: inline-flex;
  font-size: 12px;
  gap: 6px;
  margin-top: 8px;
  padding: 4px 10px;
}

.wallet-hero__runway--low {
  background: #ffb4c433;
  color: #ffd6df;
}

.wallet-hero__stats {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.wallet-hero__stat {
  background: rgb(255 255 255 / 6%);
  border: 1px solid rgb(255 255 255 / 10%);
  border-radius: 12px;
  min-width: 0;
  padding: 12px 14px;
}

.wallet-hero__shimmer {
  animation: wallet-hero-shine 1.4s ease-in-out infinite;
  background: linear-gradient(90deg, rgb(255 255 255 / 8%), rgb(255 255 255 / 18%), rgb(255 255 255 / 8%));
  background-size: 200% 100%;
  border-radius: 6px;
  display: block;
  height: 20px;
  margin-top: 8px;
  width: 70%;
}

.wallet-hero__shimmer--short {
  height: 11px;
  width: 50%;
}

.wallet-hero__pending {
  align-items: center;
  background: rgb(255 214 130 / 18%);
  border: 1px solid rgb(255 214 130 / 35%);
  border-radius: 999px;
  color: #ffe3a6;
  display: inline-flex;
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
  margin-top: 10px;
  padding: 4px 10px;
}

.wallet-hero__runway--wait {
  opacity: 0.7;
}

@keyframes wallet-hero-shine {
  from {
    background-position: 100% 0;
  }

  to {
    background-position: -100% 0;
  }
}

.wallet-hero__stat span {
  color: #bfc5e5;
  display: block;
  font-size: 12px;
  font-weight: 600;
}

.wallet-hero__stat strong {
  display: block;
  font-size: 18px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  margin-top: 4px;
}

.wallet-hero__stat em {
  color: #a9afd6;
  display: block;
  font-size: 12px;
  font-style: normal;
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.wallet-hero__actions {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.wallet-hero__actions :deep(.wallet-hero__add) {
  background: #fff !important;
  color: #3412b9 !important;
}

.wallet-hero__actions :deep(.wallet-hero__add:hover) {
  background: #f3f0ff !important;
}

.wallet-hero__actions :deep(.wallet-hero__withdraw) {
  background: rgb(255 255 255 / 10%) !important;
  border: 1px solid rgb(255 255 255 / 20%) !important;
  color: #fff !important;
}

@media (max-width: 1280px) {
  .wallet-hero {
    grid-template-columns: minmax(0, 1fr) auto;
  }

  .wallet-hero__stats {
    grid-column: 1 / -1;
    grid-row: 2;
  }

  .wallet-hero__actions {
    flex-direction: row;
  }
}

@media (max-width: 767px) {
  .wallet-hero {
    grid-template-columns: minmax(0, 1fr);
    padding: 18px;
  }

  .wallet-hero__stats {
    grid-row: auto;
    grid-template-columns: minmax(0, 1fr);
  }

  .wallet-hero__actions :deep(.v-btn) {
    flex: 1;
  }
}
</style>
