import type { RouteLocationRaw } from 'vue-router'
import { DAY, HOUR, SHELF_HORIZON_MINUTES, lastLeadAt, runwayDays, type AccountRole, type DemoAccount, type DemoWorld } from '@/adminDemo'
import type { FundsRequest } from '@/funds'
import { dollars, wholeDollars } from '@/money'
import { count, plural, spanOf } from '@/components/admin/dashboard/marketMetrics'

export type Severity = 'danger' | 'warning' | 'info'

export interface AttentionEntry {
  key: string
  accountId: string | null
  role: AccountRole | null
  country: string | null
  label: string
  detail: string
}

export interface AttentionItem {
  key: string
  severity: Severity
  icon: string
  title: string
  entries: AttentionEntry[]
  more: number
  note: string
  action: { label: string, to: RouteLocationRaw }
}

const SHOWN = 3
const RANK: Record<Severity, number> = { danger: 0, warning: 1, info: 2 }
const INVITE_AGE = 2 * DAY
const LEAVING_WITHIN = 6 * HOUR

function entryOf(account: DemoAccount, detail: string): AttentionEntry {
  return { key: account.id, accountId: account.id, role: account.role, country: null, label: account.name, detail }
}

function failingCrms(world: DemoWorld, now: number): AttentionItem | null {
  const failing = world.accounts.filter((account) => account.role === 'partner' && account.crm?.state === 'failing')
  if (failing.length === 0) return null
  let lost = 0
  const entries = failing.map((account) => {
    const recent = world.deliveries.filter((delivery) => delivery.partnerId === account.id && delivery.at > now - DAY)
    const failed = recent.filter((delivery) => delivery.status === 'failed').length
    lost += failed
    const detail = recent.length ? `${Math.round((failed / recent.length) * 100)}% of ${plural(recent.length, 'push', 'pushes')} failed` : 'no pushes in 24 h'
    return entryOf(account, detail)
  })
  const single = failing.length === 1 ? failing[0] : null
  const error = single?.crm?.lastError
  return {
    key: 'crm',
    severity: 'danger',
    icon: 'mdi-lan-disconnect',
    title: `${plural(failing.length, 'partner CRM', 'partner CRMs')} failing`,
    entries: entries.slice(0, SHOWN),
    more: entries.length - SHOWN,
    note: error
      ? `Last error: ${error}`
      : `${plural(lost, 'lead', 'leads')} not delivered in the last 24 h`,
    action: {
      label: 'Open failed deliveries',
      to: { path: '/deliveries', query: single ? { status: 'failed', partner: single.id } : { status: 'failed' } },
    },
  }
}

function lowBalances(world: DemoWorld): AttentionItem | null {
  const low = world.accounts
    .filter((account) => account.role === 'partner' && account.status === 'active')
    .map((account) => ({ account, days: runwayDays(world, account) }))
    .filter((row): row is { account: DemoAccount, days: number } => row.days !== null && row.days < 1)
    .sort((left, right) => left.days - right.days)
  if (low.length === 0) return null
  return {
    key: 'runway',
    severity: 'danger',
    icon: 'mdi-wallet-outline',
    title: `${plural(low.length, 'partner', 'partners')} about to run out of money`,
    entries: low.slice(0, SHOWN).map(({ account, days }) => entryOf(
      account,
      days <= 0 ? 'balance is empty' : `${wholeDollars(account.balanceCents / 100)} left · ≈ ${spanOf(days * DAY)}`,
    )),
    more: low.length - SHOWN,
    note: 'Under a day of buying left at their usual pace. Their leads stop when the balance runs out.',
    action: { label: 'Open partners', to: { path: '/partners', query: { filter: 'low-balance' } } },
  }
}

function moneyRequests(requests: FundsRequest[], now: number): AttentionItem | null {
  if (requests.length === 0) return null
  const sorted = [...requests].sort((left, right) => Date.parse(left.createdAt) - Date.parse(right.createdAt))
  const oldest = Math.max(0, now - Date.parse(sorted[0].createdAt))
  const parts = (['deposit', 'withdrawal'] as const)
    .map((kind) => {
      const list = requests.filter((request) => request.kind === kind)
      if (list.length === 0) return ''
      const sum = list.reduce((total, request) => total + request.amountCents, 0)
      return `${plural(list.length, kind === 'deposit' ? 'top-up' : 'withdrawal', kind === 'deposit' ? 'top-ups' : 'withdrawals')} for ${dollars(sum / 100)}`
    })
    .filter(Boolean)
  return {
    key: 'requests',
    severity: oldest > DAY ? 'danger' : 'warning',
    icon: 'mdi-cash-clock',
    title: `${plural(requests.length, 'money request', 'money requests')} waiting`,
    entries: sorted.slice(0, SHOWN).map((request) => ({
      key: request.id,
      accountId: null,
      role: request.account?.role === 'partner' || request.account?.role === 'buyer' ? request.account.role : null,
      country: null,
      label: request.account?.email ?? request.requestedBy,
      detail: `${dollars(request.amountCents / 100)} ${request.kind === 'deposit' ? 'top-up' : 'withdrawal'}`,
    })),
    more: requests.length - SHOWN,
    note: `${parts.join(' and ')} · the oldest waits ${spanOf(oldest)}`,
    action: { label: 'Review requests', to: '/balances' },
  }
}

function silentBuyers(world: DemoWorld, now: number): AttentionItem | null {
  const silent = world.accounts
    .filter((account) => account.role === 'buyer' && account.status === 'active')
    .map((account) => ({ account, last: lastLeadAt(world, account) }))
    .filter((row): row is { account: DemoAccount, last: number } => row.last !== null && now - row.last > DAY)
    .sort((left, right) => left.last - right.last)
  if (silent.length === 0) return null
  const usual = (account: DemoAccount): number => {
    const rows = world.days.filter((row) => row.accountId === account.id && row.leads > 0 && row.day > now - 14 * DAY)
    return rows.length ? rows.reduce((sum, row) => sum + row.leads, 0) / rows.length : 0
  }
  return {
    key: 'silent',
    severity: 'warning',
    icon: 'mdi-access-point-network-off',
    title: `${plural(silent.length, 'buyer', 'buyers')} silent for over 24 h`,
    entries: silent.slice(0, SHOWN).map(({ account, last }) => {
      const daily = usual(account)
      return entryOf(account, `no leads for ${spanOf(now - last)}${daily ? ` · usually ≈ ${count(daily)} a day` : ''}`)
    }),
    more: silent.length - SHOWN,
    note: 'Active affiliates that stopped sending leads. Check their API key or ask about the traffic.',
    action: { label: 'Open affiliates', to: { path: '/buyers', query: { filter: 'silent' } } },
  }
}

function expiringStock(world: DemoWorld, now: number): AttentionItem | null {
  const edge = now - (SHELF_HORIZON_MINUTES * 60_000 - LEAVING_WITHIN)
  const lots = world.stock
    .map((lot) => ({ lot, old: lot.addedAt.filter((at) => at < edge).length }))
    .filter((row) => row.old > 0)
    .sort((left, right) => right.old - left.old)
  if (lots.length === 0) return null
  const total = lots.reduce((sum, row) => sum + row.old, 0)
  const horizon = Math.round(SHELF_HORIZON_MINUTES / 60)
  return {
    key: 'stock',
    severity: 'info',
    icon: 'mdi-timer-sand-complete',
    title: `${plural(total, 'stock lead leaves', 'stock leads leave')} within ${spanOf(LEAVING_WITHIN)}`,
    entries: lots.slice(0, SHOWN).map(({ lot, old }) => ({
      key: lot.id,
      accountId: null,
      role: null,
      country: lot.country,
      label: `${lot.vertical} ${lot.model}`,
      detail: plural(old, 'lead', 'leads'),
    })),
    more: lots.length - SHOWN,
    note: `Unsold leads leave the stock at ${horizon} h. These are older than ${horizon - Math.round(LEAVING_WITHIN / HOUR)} h and already sell at the deepest discount.`,
    action: { label: 'Open stock', to: { path: '/warehouse', query: { age: 'expiring' } } },
  }
}

function staleInvitations(world: DemoWorld, now: number, role: AccountRole): AttentionItem | null {
  const stale = world.accounts
    .filter((account) => account.role === role && account.status === 'invited' && now - account.createdAt > INVITE_AGE)
    .sort((left, right) => left.createdAt - right.createdAt)
  if (stale.length === 0) return null
  return {
    key: `invited-${role}`,
    severity: 'info',
    icon: 'mdi-email-alert-outline',
    title: `${plural(stale.length, `${role} invitation`, `${role} invitations`)} not accepted`,
    entries: stale.slice(0, SHOWN).map((account) => entryOf(account, `sent ${spanOf(now - account.createdAt)} ago`)),
    more: stale.length - SHOWN,
    note: 'Waiting for more than 2 days. Send the invitation again or check the email address.',
    action: { label: role === 'partner' ? 'Open partners' : 'Open affiliates', to: { path: role === 'partner' ? '/partners' : '/buyers', query: { filter: 'invited' } } },
  }
}

export function attentionOf(world: DemoWorld, requests: FundsRequest[], now: number): AttentionItem[] {
  return [
    failingCrms(world, now),
    lowBalances(world),
    moneyRequests(requests, now),
    silentBuyers(world, now),
    expiringStock(world, now),
    staleInvitations(world, now, 'partner'),
    staleInvitations(world, now, 'buyer'),
  ]
    .filter((item): item is AttentionItem => item !== null)
    .sort((left, right) => RANK[left.severity] - RANK[right.severity])
}
