<template>
  <div class="money-hero-wrap">
    <section class="money-hero">
      <svg class="money-hero__wave" viewBox="0 0 400 160" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 150C120 160 170 40 400 10L400 160L0 160Z" fill="#6847e8" fill-opacity=".18" />
        <path d="M10 140C140 150 200 60 400 40" fill="none" stroke="#8f74ff" stroke-opacity=".35" />
      </svg>
      <div class="money-hero__main">
        <div class="money-hero__label"><v-icon icon="mdi-safe-square-outline" size="16" />Partner balances</div>
        <div class="money-hero__amount">{{ whole }}<small>.{{ cents }}</small></div>
        <div class="money-hero__runway" :class="{ 'money-hero__runway--low': low }">
          <v-icon :icon="low ? 'mdi-alert-outline' : 'mdi-timer-sand'" size="14" />
          {{ runway }}
        </div>
      </div>
      <div class="money-hero__stats">
        <RouterLink v-for="stat in stats" :key="stat.label" class="money-hero__stat" :to="stat.to">
          <span>{{ stat.label }}</span>
          <strong>{{ stat.value }}</strong>
          <em :title="stat.note">{{ stat.note }}</em>
        </RouterLink>
      </div>
      <div class="money-hero__actions">
        <UiButton variant="ghost" class="money-hero__primary" icon="mdi-scale-balance" to="/balances">Balances</UiButton>
        <UiButton variant="ghost" class="money-hero__secondary" icon="mdi-swap-vertical" to="/ledger">Transactions</UiButton>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, type RouteLocationRaw } from 'vue-router'
import UiButton from '@/components/ui/UiButton.vue'
import type { FundsRequest } from '@/funds'
import { dollars, wholeDollars } from '@/money'
import { count, plural, type MoneyPosition } from '@/components/admin/dashboard/marketMetrics'

const props = defineProps<{
  position: MoneyPosition
  feeTodayCents: number
  spendTodayCents: number
  requests: FundsRequest[]
  requestsLoading: boolean
}>()

const amount = computed(() => dollars(props.position.partnerBalanceCents / 100))
const whole = computed(() => amount.value.split('.')[0])
const cents = computed(() => amount.value.split('.')[1] ?? '00')
const days = computed(() => (props.position.dailySpendCents > 0 ? props.position.partnerBalanceCents / props.position.dailySpendCents : null))
const low = computed(() => days.value !== null && days.value < 2)

const runway = computed(() => {
  if (days.value === null) return 'No partner spend in the last 7 days'
  return `Covers ≈ ${days.value.toFixed(1)} days at ${wholeDollars(props.position.dailySpendCents / 100)}/day`
})

const stats = computed((): { label: string, value: string, note: string, to: RouteLocationRaw }[] => {
  const deposits = props.requests.filter((request) => request.kind === 'deposit')
  const withdrawals = props.requests.filter((request) => request.kind === 'withdrawal')
  const waiting = props.requests.reduce((sum, request) => sum + request.amountCents, 0)
  const requestNote = props.requests.length
    ? [deposits.length ? plural(deposits.length, 'top-up', 'top-ups') : '', withdrawals.length ? plural(withdrawals.length, 'withdrawal', 'withdrawals') : ''].filter(Boolean).join(', ')
    : 'Nothing to review'
  return [
    {
      label: 'Owed to affiliates',
      value: dollars(props.position.buyerBalanceCents / 100),
      note: props.position.heldCents ? `${wholeDollars(props.position.heldCents / 100)} held for payouts` : 'Nothing held for payouts',
      to: '/buyers',
    },
    {
      label: 'Platform fee today',
      value: dollars(props.feeTodayCents / 100),
      note: `on ${wholeDollars(props.spendTodayCents / 100)} spend`,
      to: { path: '/ledger', query: { type: 'charge' } },
    },
    {
      label: 'Requests waiting',
      value: props.requestsLoading ? '…' : props.requests.length ? `${count(props.requests.length)} · ${wholeDollars(waiting / 100)}` : '0',
      note: props.requestsLoading ? 'Loading' : requestNote,
      to: '/balances',
    },
  ]
})
</script>

<style scoped>
.money-hero-wrap {
  container-type: inline-size;
  min-width: 0;
}

.money-hero {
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

.money-hero > :not(.money-hero__wave) {
  position: relative;
}

.money-hero__wave {
  height: 100%;
  opacity: 0.55;
  pointer-events: none;
  position: absolute;
  right: 0;
  top: 0;
  width: 55%;
}

.money-hero__label {
  align-items: center;
  color: #bfc5e5;
  display: flex;
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
}

.money-hero__amount {
  font-size: 34px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  letter-spacing: -1px;
  margin-top: 6px;
  white-space: nowrap;
}

.money-hero__amount small {
  color: #cfd2f5;
  font-size: 20px;
  font-weight: 600;
}

.money-hero__runway {
  align-items: center;
  background: rgb(255 255 255 / 10%);
  border-radius: 999px;
  color: #dfe2ff;
  display: inline-flex;
  font-size: 12px;
  gap: 6px;
  line-height: 1.35;
  margin-top: 8px;
  padding: 4px 10px;
}

.money-hero__runway--low {
  background: #ffb4c433;
  color: #ffd6df;
}

.money-hero__stats {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.money-hero__stat {
  background: rgb(255 255 255 / 6%);
  border: 1px solid rgb(255 255 255 / 10%);
  border-radius: 12px;
  color: inherit;
  min-width: 0;
  padding: 12px 14px;
  text-decoration: none;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.money-hero__stat:hover,
.money-hero__stat:focus-visible {
  background: rgb(255 255 255 / 11%);
  border-color: rgb(255 255 255 / 22%);
  outline: none;
}

.money-hero__stat span {
  color: #bfc5e5;
  display: block;
  font-size: 12px;
  font-weight: 600;
}

.money-hero__stat strong {
  display: block;
  font-size: 18px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  margin-top: 4px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.money-hero__stat em {
  color: #a9afd6;
  display: block;
  font-size: 12px;
  font-style: normal;
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.money-hero__actions {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.money-hero__actions :deep(.money-hero__primary) {
  background: #fff !important;
  color: #3412b9 !important;
}

.money-hero__actions :deep(.money-hero__primary:hover) {
  background: #f3f0ff !important;
}

.money-hero__actions :deep(.money-hero__secondary) {
  background: rgb(255 255 255 / 10%) !important;
  border: 1px solid rgb(255 255 255 / 20%) !important;
  color: #fff !important;
}

@container (max-width: 1080px) {
  .money-hero {
    grid-template-columns: minmax(0, 1fr) auto;
  }

  .money-hero__stats {
    grid-column: 1 / -1;
    grid-row: 2;
  }

  .money-hero__actions {
    flex-direction: row;
  }
}

@container (max-width: 640px) {
  .money-hero {
    gap: 18px;
    grid-template-columns: minmax(0, 1fr);
    padding: 18px;
  }

  .money-hero__stats {
    grid-row: auto;
    grid-template-columns: minmax(0, 1fr);
  }

  .money-hero__actions :deep(.v-btn) {
    flex: 1;
  }
}
</style>
