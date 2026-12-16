<template>
  <v-menu v-model="open" :close-on-content-click="false" location="bottom end" offset="8">
    <template #activator="{ props: menuProps }">
      <button v-bind="menuProps" type="button" class="lm-bell" :aria-label="unread ? `Notifications, ${unread} new` : 'Notifications'" title="Notifications">
        <v-icon icon="mdi-bell-outline" size="20" />
        <span v-if="unread" class="lm-bell__badge">{{ unread > 9 ? '9+' : unread }}</span>
      </button>
    </template>
    <div class="lm-bell__panel" role="dialog" aria-label="Notifications">
      <header class="lm-bell__head">
        <strong>Notifications</strong>
        <button v-if="unread" type="button" class="lm-bell__read" @click="markAll">Mark all read</button>
      </header>
      <UiEmpty v-if="items.length === 0" icon="mdi-bell-check-outline" title="You are all caught up" text="Top-ups, payouts, decisions and budget alerts show up here." compact plain />
      <ul v-else class="lm-bell__list">
        <li v-for="item in items" :key="item.id">
          <button type="button" class="lm-bell__item" :class="{ 'lm-bell__item--new': isNew(item) }" @click="openItem(item)">
            <span class="lm-bell__icon" :data-tone="item.tone"><v-icon :icon="item.icon" size="17" /></span>
            <span class="lm-bell__text">
              <strong>{{ item.title }}</strong>
              <span>{{ item.text }}</span>
              <span class="lm-bell__meta">
                <small v-if="item.at">{{ stamp(item.at) }}</small>
                <em>{{ item.action }} →</em>
              </span>
            </span>
          </button>
        </li>
      </ul>
      <footer class="lm-bell__foot">
        <button v-if="showBalance" type="button" @click="go(BALANCE_PATH)">All requests on Balance</button>
      </footer>
    </div>
  </v-menu>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { stamp } from '@/dates'
import { BALANCE_PATH, money } from '@/funds'
import { wholeDollars } from '@/money'
import { reservedOf } from '@/orderBook'
import { useFundsStore } from '@/stores/funds'
import { useMarketStore } from '@/stores/market'
import { useNoticeStore, type ServerNotice } from '@/stores/notices'
import { useSessionStore } from '@/stores/session'
import { useTeamStore } from '@/stores/team'
import { TEAM_PATH } from '@/team'

interface Notice {
  id: string
  server?: boolean
  read?: boolean
  icon: string
  tone: 'success' | 'danger' | 'warning' | 'info'
  title: string
  text: string
  at: number
  to: RouteLocationRaw
  action: string
}

const RECENT = 14 * 24 * 3_600_000

const router = useRouter()
const session = useSessionStore()
const funds = useFundsStore()
const market = useMarketStore()
const team = useTeamStore()
const notices = useNoticeStore()

const open = ref(false)
const showBalance = computed(() => session.can('wallet.view') && session.payload?.user?.role !== 'admin')
const seen = ref(new Set<string>(readSeen()))

const storageKey = computed(() => `rider:bell-seen:${session.payload?.user?.email ?? ''}`)

const KIND_LOOK: Record<string, { icon: string, tone: Notice['tone'] }> = {
  deposit_credited: { icon: 'mdi-check-circle-outline', tone: 'success' },
  withdrawal_paid: { icon: 'mdi-check-circle-outline', tone: 'success' },
  funds_rejected: { icon: 'mdi-close-circle-outline', tone: 'danger' },
  balance_adjusted: { icon: 'mdi-scale-balance', tone: 'info' },
  order_stopped: { icon: 'mdi-pause-circle-outline', tone: 'warning' },
  cap_approved: { icon: 'mdi-check-circle-outline', tone: 'success' },
  cap_rejected: { icon: 'mdi-close-circle-outline', tone: 'danger' },
  wallet_decided: { icon: 'mdi-wallet-outline', tone: 'info' },
  delivery_failed: { icon: 'mdi-alert-outline', tone: 'danger' },
  account_status: { icon: 'mdi-account-alert-outline', tone: 'warning' },
  top_up_requested: { icon: 'mdi-wallet-plus-outline', tone: 'warning' },
  two_factor_reset: { icon: 'mdi-shield-key-outline', tone: 'warning' },
  api_key_issued: { icon: 'mdi-key-outline', tone: 'warning' },
}

function fromServer(notice: ServerNotice): Notice {
  const look = KIND_LOOK[notice.kind] ?? { icon: 'mdi-bell-outline', tone: 'info' as const }
  return {
    id: `server-${notice.id}`,
    server: true,
    read: notice.readAt !== null,
    icon: look.icon,
    tone: look.tone,
    title: notice.title,
    text: notice.body,
    at: notice.at,
    to: notice.path || '/',
    action: 'Open',
  }
}

const computedAlerts = computed((): Notice[] => {
  const list: Notice[] = []
  const now = Date.now()
  for (const request of funds.overview?.requests ?? []) {
    if (notices.items.some((notice) => notice.path.includes(request.id))) continue
    const deposit = request.kind === 'deposit'
    const amount = money(request.settledCents ?? request.amountCents)
    if (request.status === 'pending') {
      list.push({
        id: `funds-${request.id}-pending`,
        icon: 'mdi-timer-sand',
        tone: 'info',
        title: deposit ? `Top-up of ${amount} is in review` : `Withdrawal of ${amount} is held`,
        text: deposit ? 'We credit it as soon as the payment arrives.' : 'A manager checks it and sends the money.',
        at: Date.parse(request.createdAt),
        to: { path: BALANCE_PATH, query: { request: request.id } },
        action: 'Open request',
      })
      continue
    }
    const at = Date.parse(request.resolvedAt ?? request.createdAt)
    if (request.status === 'cancelled' || now - at > RECENT) continue
    const done = request.status === 'completed'
    list.push({
      id: `funds-${request.id}-${request.status}`,
      icon: done ? 'mdi-check-circle-outline' : 'mdi-close-circle-outline',
      tone: done ? 'success' : 'danger',
      title: deposit ? `Top-up of ${amount} ${done ? 'credited' : 'rejected'}` : `Withdrawal of ${amount} ${done ? 'paid' : 'rejected'}`,
      text: done ? (deposit ? 'The money is on your balance.' : request.payoutReference ? `Payout reference ${request.payoutReference}` : 'The money is on its way.') : (request.note || (deposit ? 'Check the payment details and send it again.' : 'The held money is back on your balance.')),
      at,
      to: { path: BALANCE_PATH, query: { request: request.id } },
      action: done ? 'Open request' : deposit ? 'Fix and send again' : 'Open request',
    })
  }
  if (session.payload?.user?.role === 'partner' && market.orders.length) {
    const balance = (session.payload?.user?.balanceCents ?? 0) / 100
    const reserved = reservedOf(market.orders)
    if (reserved > balance) {
      list.push({
        id: `reserve-${new Date(now).toDateString()}`,
        icon: 'mdi-wallet-outline',
        tone: 'warning',
        title: 'Open orders need more than your balance',
        text: `${wholeDollars(reserved)} reserved, ${wholeDollars(balance)} on the balance. Add funds so orders keep receiving leads.`,
        at: 0,
        to: { path: BALANCE_PATH, query: { action: 'deposit' } },
        action: 'Add funds',
      })
    }
  }
  for (const unit of team.roster?.teams ?? []) {
    const used = unit.budget?.usedPercent ?? 0
    if (unit.budget?.budgetCents === null || unit.budget?.budgetCents === undefined || used < 80) continue
    list.push({
      id: `budget-${unit.id}-${used >= 100 ? 'over' : 'high'}`,
      icon: 'mdi-cash-lock',
      tone: used >= 100 ? 'danger' : 'warning',
      title: used >= 100 ? `${unit.name} has used its whole budget` : `${unit.name} has used ${used}% of its budget`,
      text: used >= 100 ? 'The team cannot open new orders until the budget grows.' : 'New orders must fit what is left of the budget.',
      at: 0,
      to: TEAM_PATH,
      action: 'Open Team',
    })
  }
  const rank = { danger: 0, warning: 1, info: 2, success: 3 }
  return list.sort((left, right) => rank[left.tone] - rank[right.tone] || (right.at || Number.MAX_SAFE_INTEGER) - (left.at || Number.MAX_SAFE_INTEGER))
})

const items = computed((): Notice[] => {
  const server = notices.items.map(fromServer)
  const alerts = computedAlerts.value
  const urgent = alerts.filter((item) => item.tone === 'danger' || item.tone === 'warning')
  const rest = alerts.filter((item) => item.tone !== 'danger' && item.tone !== 'warning')
  return [...urgent, ...[...server, ...rest].sort((left, right) => (right.at || Number.MAX_SAFE_INTEGER) - (left.at || Number.MAX_SAFE_INTEGER))].slice(0, 30)
})

const unread = computed(() => notices.unread + computedAlerts.value.filter((item) => !seen.value.has(item.id)).length)

function isNew(item: Notice): boolean {
  return item.server ? item.read === false : !seen.value.has(item.id)
}

function readSeen(): string[] {
  try {
    const saved = JSON.parse(localStorage.getItem(`rider:bell-seen:${useSessionStore().payload?.user?.email ?? ''}`) ?? '[]') as unknown
    return Array.isArray(saved) ? saved.map(String) : []
  } catch {
    return []
  }
}

function markAll(): void {
  seen.value = new Set([...seen.value, ...computedAlerts.value.map((item) => item.id)])
  try {
    localStorage.setItem(storageKey.value, JSON.stringify([...seen.value].slice(-300)))
  } catch {
    return
  }
  void notices.markRead()
}

function go(to: RouteLocationRaw): void {
  open.value = false
  void router.push(to)
}

function openItem(item: Notice): void {
  if (item.server) {
    void notices.markRead([item.id.replace('server-', '')])
  } else {
    seen.value = new Set([...seen.value, item.id])
  }
  go(item.to)
}

const POLL = 60_000
let timer: ReturnType<typeof setInterval> | undefined

function refresh(): void {
  void notices.load()
}

onMounted(() => {
  if (!funds.overview && !funds.loading && session.can('wallet.view')) void funds.load()
  refresh()
  timer = setInterval(refresh, POLL)
  window.addEventListener('focus', refresh)
})

onBeforeUnmount(() => {
  clearInterval(timer)
  window.removeEventListener('focus', refresh)
})
</script>

<style scoped>
.lm-bell {
  align-items: center;
  background: transparent;
  border: 0;
  border-radius: 11px;
  color: #303861;
  cursor: pointer;
  display: inline-flex;
  height: 40px;
  justify-content: center;
  position: relative;
  width: 40px;
}

.lm-bell:hover {
  color: var(--lm-primary);
}

.lm-bell:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 1px;
}

.lm-bell__badge {
  align-items: center;
  background: #e0436a;
  border: 2px solid #fff;
  border-radius: 999px;
  color: #fff;
  display: inline-flex;
  font-size: 10px;
  font-weight: 700;
  height: 19px;
  justify-content: center;
  min-width: 19px;
  padding: 0 4px;
  position: absolute;
  right: 0;
  top: 0;
}

.lm-bell__panel {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: 0 14px 34px #2720642b, var(--lm-shadow);
  max-height: min(560px, 80vh);
  max-width: calc(100vw - 24px);
  overflow-y: auto;
  width: 380px;
}

.lm-bell__head {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  justify-content: space-between;
  padding: 14px 16px 10px;
}

.lm-bell__head strong {
  font-size: 15px;
}

.lm-bell__read {
  background: none;
  border: 0;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 12.5px;
  font-weight: 600;
}

.lm-bell__foot {
  border-top: 1px solid var(--lm-lavender);
  padding: 8px;
}

.lm-bell__foot button {
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  padding: 8px;
  width: 100%;
}

.lm-bell__foot button:hover {
  background: #f6f4ff;
}

.lm-bell__list {
  list-style: none;
  margin: 0;
  padding: 6px;
}

.lm-bell__item {
  align-items: flex-start;
  background: none;
  border: 0;
  border-radius: 10px;
  color: inherit;
  cursor: pointer;
  display: flex;
  font: inherit;
  gap: 12px;
  padding: 10px;
  text-align: left;
  width: 100%;
}

.lm-bell__item:hover {
  background: #f6f4ff;
}

.lm-bell__item--new {
  background: #faf9ff;
}

.lm-bell__item--new .lm-bell__text strong::after {
  background: var(--lm-primary);
  border-radius: 50%;
  content: '';
  display: inline-block;
  height: 7px;
  margin-left: 6px;
  vertical-align: middle;
  width: 7px;
}

.lm-bell__icon {
  align-items: center;
  background: #e8efff;
  border-radius: 10px;
  color: #345caa;
  display: inline-flex;
  flex: 0 0 34px;
  height: 34px;
  justify-content: center;
}

.lm-bell__icon[data-tone='success'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.lm-bell__icon[data-tone='danger'] {
  background: #ffe7eb;
  color: #c42f50;
}

.lm-bell__icon[data-tone='warning'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.lm-bell__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.lm-bell__text strong {
  font-size: 13.5px;
}

.lm-bell__text span {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.4;
}

.lm-bell__meta {
  align-items: center;
  display: flex;
  gap: 10px;
  justify-content: space-between;
  margin-top: 2px;
}

.lm-bell__text small {
  color: #8f8db8;
  font-size: 11.5px;
}

.lm-bell__meta em {
  color: var(--lm-primary-deep);
  font-size: 12px;
  font-style: normal;
  font-weight: 700;
  margin-left: auto;
}
</style>
