import type { RouteLocationRaw } from 'vue-router'
import {
  DAY,
  HOUR,
  ROLE_PLURAL,
  ROLE_TITLE,
  daysOf,
  lastLeadAt,
  pendingApprovals,
  riskOf,
  runwayDays,
  stageHint,
  totalsOf,
  type AccountRole,
  type DeskAccount,
  type DeskWorld,
  type StageHint,
} from '@/desk'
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
  to?: RouteLocationRaw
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

interface Scope {
  world: DeskWorld
  now: number
  manager: string | null
  accounts: DeskAccount[]
  claimed: Set<string>
}

const SHOWN = 3
const RANK: Record<Severity, number> = { danger: 0, warning: 1, info: 2 }
const INVITE_AGE = 2 * DAY
const LEAVING_WITHIN = 6 * HOUR
const BROUGHT_WINDOW = 30 * DAY

function entryOf(account: DeskAccount, detail: string): AttentionEntry {
  return { key: account.id, accountId: account.id, role: account.role, country: null, label: account.name, detail }
}

function typeOf(role: AccountRole): 'partner' | 'affiliate' {
  return role === 'partner' ? 'partner' : 'affiliate'
}

function companiesTo(scope: Scope, role: AccountRole, filter: string): RouteLocationRaw {
  const query: Record<string, string> = { type: typeOf(role), filter }
  if (scope.manager) query.manager = scope.manager
  return { path: '/companies', query }
}

function pipelineTo(scope: Scope, role: AccountRole, stuck = false): RouteLocationRaw {
  const query: Record<string, string> = { type: typeOf(role) }
  if (stuck) query.stuck = '1'
  if (scope.manager) query.manager = scope.manager
  return { path: '/pipeline', query }
}

function stageTitle(world: DeskWorld, role: AccountRole, id: string): string {
  return world.pipelines[role].find((stage) => stage.id === id)?.title ?? id
}

function sinceOf(account: DeskAccount): number {
  return account.stageSince || account.createdAt
}

function readyHints(scope: Scope): Map<string, StageHint> {
  const hints = new Map<string, StageHint>()
  for (const account of scope.accounts) {
    const hint = stageHint(scope.world, account)
    if (hint) hints.set(account.id, hint)
  }
  return hints
}

function failingOf(scope: Scope): DeskAccount[] {
  return scope.accounts.filter((account) => account.role === 'partner' && account.crm?.state === 'failing')
}

function lowOf(scope: Scope): { account: DeskAccount, days: number }[] {
  return scope.accounts
    .filter((account) => account.role === 'partner' && account.status === 'active')
    .map((account) => ({ account, days: runwayDays(scope.world, account) }))
    .filter((row): row is { account: DeskAccount, days: number } => row.days !== null && row.days < 1)
    .sort((left, right) => left.days - right.days)
}

function balanceText(account: DeskAccount, days: number): string {
  return days <= 0 ? 'balance is empty' : `${wholeDollars(account.balanceCents / 100)} left · ≈ ${spanOf(days * DAY)}`
}

function crmText(scope: Scope, account: DeskAccount): { text: string, failed: number } {
  const recent = scope.world.deliveries.filter((delivery) => delivery.partnerId === account.id && delivery.at > scope.now - DAY)
  const failed = recent.filter((delivery) => delivery.status === 'failed').length
  const text = recent.length ? `${Math.round((failed / recent.length) * 100)}% of ${plural(recent.length, 'push', 'pushes')} failed` : 'no pushes in 24 h'
  return { text, failed }
}

function failingAndEmpty(scope: Scope): AttentionItem | null {
  const failing = new Set(failingOf(scope).map((account) => account.id))
  const both = lowOf(scope).filter((row) => failing.has(row.account.id))
  if (both.length === 0) return null
  let lost = 0
  const entries = both.map(({ account, days }) => {
    const crm = crmText(scope, account)
    lost += crm.failed
    return entryOf(account, `CRM failing (${crm.text}) · ${balanceText(account, days)}`)
  })
  for (const { account } of both) scope.claimed.add(account.id)
  return {
    key: 'crm-money',
    severity: 'danger',
    icon: 'mdi-alert-octagon-outline',
    title: `${plural(both.length, 'partner has', 'partners have')} a failing CRM and almost no money`,
    entries: entries.slice(0, SHOWN),
    more: entries.length - SHOWN,
    note: `${plural(lost, 'lead', 'leads')} not delivered in the last 24 h, and their orders stall when the balance runs out.`,
    action: { label: 'Open failed deliveries', to: { path: '/deliveries', query: both.length === 1 ? { status: 'failed', partner: both[0].account.id } : { status: 'failed' } } },
  }
}

function failingCrms(scope: Scope): AttentionItem | null {
  const failing = failingOf(scope).filter((account) => !scope.claimed.has(account.id))
  if (failing.length === 0) return null
  let lost = 0
  const entries = failing.map((account) => {
    const crm = crmText(scope, account)
    lost += crm.failed
    return entryOf(account, crm.text)
  })
  for (const account of failing) scope.claimed.add(account.id)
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

function lowBalances(scope: Scope): AttentionItem | null {
  const low = lowOf(scope).filter((row) => !scope.claimed.has(row.account.id))
  if (low.length === 0) return null
  for (const { account } of low) scope.claimed.add(account.id)
  return {
    key: 'runway',
    severity: 'danger',
    icon: 'mdi-wallet-outline',
    title: `${plural(low.length, 'partner', 'partners')} about to run out of money`,
    entries: low.slice(0, SHOWN).map(({ account, days }) => entryOf(account, balanceText(account, days))),
    more: low.length - SHOWN,
    note: 'Under a day of buying left at their usual pace. Their leads stop when the balance runs out.',
    action: { label: 'Open partners', to: companiesTo(scope, 'partner', 'low-balance') },
  }
}

function failedMessages(world: DeskWorld): AttentionItem | null {
  if (world.failed.length === 0) return null
  return {
    key: 'failed',
    severity: 'danger',
    icon: 'mdi-alert-decagram-outline',
    title: `${plural(world.failed.length, 'message', 'messages')} set aside by the system`,
    entries: world.failed.slice(0, SHOWN).map((message) => ({ key: message.id, accountId: null, role: null, country: null, label: message.title, detail: message.error, to: { path: '/balances', query: { view: 'failed' } } })),
    more: world.failed.length - SHOWN,
    note: 'A charge, a payout or a delivery failed three times. Find the reason and send them again.',
    action: { label: 'Open the list', to: { path: '/balances', query: { view: 'failed' } } },
  }
}

function moneyRequests(world: DeskWorld, requests: FundsRequest[], now: number): AttentionItem | null {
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
    entries: sorted.slice(0, SHOWN).map((request) => {
      const company = world.accounts.find((account) => account.email === request.account?.email)
      return {
        key: request.id,
        accountId: company?.id ?? null,
        role: request.account?.role === 'partner' || request.account?.role === 'buyer' ? request.account.role : null,
        country: null,
        label: company?.name ?? request.account?.email ?? request.requestedBy,
        detail: `${dollars(request.amountCents / 100)} ${request.kind === 'deposit' ? 'top-up' : 'withdrawal'}`,
      }
    }),
    more: requests.length - SHOWN,
    note: `${parts.join(' and ')} · the oldest waits ${spanOf(oldest)}`,
    action: { label: 'Review requests', to: '/balances' },
  }
}

function capRequests(scope: Scope): AttentionItem | null {
  const ids = new Set(scope.accounts.map((account) => account.id))
  const rows = pendingApprovals(scope.world).caps
    .filter((cap) => ids.has(cap.accountId))
    .map((cap) => {
      const account = scope.accounts.find((item) => item.id === cap.accountId)
      return account ? { cap, account, risk: riskOf(scope.world, account, cap) } : null
    })
    .filter((row): row is NonNullable<typeof row> => row !== null)
    .sort((left, right) => right.risk.score - left.risk.score)
  if (rows.length === 0) return null
  const high = rows.filter((row) => row.risk.level === 'high').length
  const oldest = Math.max(0, scope.now - Math.min(...rows.map((row) => row.cap.requestedAt)))
  return {
    key: 'caps',
    severity: oldest > DAY ? 'danger' : 'warning',
    icon: 'mdi-speedometer',
    title: `${plural(rows.length, 'cap request', 'cap requests')} waiting`,
    entries: rows.slice(0, SHOWN).map(({ cap, account, risk }) => ({
      ...entryOf(account, `${count(cap.capPerDay)}/day ${cap.country} ${cap.vertical} · risk ${risk.score}%`),
      key: cap.id,
    })),
    more: rows.length - SHOWN,
    note: `${high ? `${high} high risk` : 'None high risk'} · the oldest waits ${spanOf(oldest)}. Risk is a hint, you decide.`,
    action: { label: 'Review cap requests', to: { path: '/approvals', query: { tab: 'caps' } } },
  }
}

function withdrawalOn(requests: FundsRequest[], account: DeskAccount, address: string): FundsRequest | null {
  const emails = [account.email, ...account.members.map((member) => member.email)]
  return requests.find((request) => request.kind === 'withdrawal'
    && ((request.destination ?? '').includes(address) || (request.account ? emails.includes(request.account.email) : false))) ?? null
}

function walletRequests(scope: Scope, requests: FundsRequest[]): AttentionItem | null {
  const ids = new Set(scope.accounts.map((account) => account.id))
  const rows = pendingApprovals(scope.world).wallets
    .filter((row) => ids.has(row.account.id))
    .map((row) => ({ ...row, withdrawal: withdrawalOn(requests, row.account, row.wallet.address) }))
    .sort((left, right) => Number(right.withdrawal !== null) - Number(left.withdrawal !== null) || left.wallet.addedAt - right.wallet.addedAt)
  if (rows.length === 0) return null
  const held = rows.filter((row) => row.withdrawal !== null)
  return {
    key: 'wallets',
    severity: held.length ? 'danger' : 'warning',
    icon: 'mdi-wallet-plus-outline',
    title: `${plural(rows.length, 'new payout wallet', 'new payout wallets')} waiting for approval`,
    entries: rows.slice(0, SHOWN).map(({ account, wallet, withdrawal }) => ({
      ...entryOf(account, `${wallet.network} · added ${spanOf(scope.now - wallet.addedAt)} ago${withdrawal ? ` · ${dollars(withdrawal.amountCents / 100)} withdrawal waits on it` : ''}`),
      key: wallet.id,
      to: { path: '/approvals', query: { tab: 'wallets' } },
    })),
    more: rows.length - SHOWN,
    note: held.length
      ? `${plural(held.length, 'withdrawal is', 'withdrawals are')} held until the wallet is approved.`
      : 'Payouts go only to approved wallets. Once approved, withdrawals to it need no further review.',
    action: { label: 'Review wallets', to: { path: '/approvals', query: { tab: 'wallets' } } },
  }
}

const OVERLAP_NAME = { wallet: 'a wallet', telegram: 'Telegram', ip: 'an IP', domain: 'an email domain' } as const

function overlapChecks(scope: Scope): AttentionItem | null {
  const ids = new Set(scope.accounts.map((account) => account.id))
  const pairs = pendingApprovals(scope.world).checks.filter((pair) => ids.has(pair.accountId) || ids.has(pair.otherId))
  if (pairs.length === 0) return null
  const entries = pairs.map((pair) => {
    const account = scope.world.accounts.find((item) => item.id === pair.accountId)
    const other = scope.world.accounts.find((item) => item.id === pair.otherId)
    const kinds = [...new Set(pair.overlaps.map((overlap) => overlap.kind))]
    const otherName = `${other?.status === 'blocked' ? 'blocked ' : ''}${other?.name ?? 'another account'}`
    const detail = kinds.length === 1 && kinds[0] === 'wallet'
      ? `uses the wallet of ${otherName}`
      : `shares ${kinds.map((kind) => OVERLAP_NAME[kind]).join(' and ')} with ${otherName}`
    return account ? { ...entryOf(account, detail), key: pair.key } : null
  }).filter((entry): entry is AttentionEntry => entry !== null)
  const blocked = pairs.filter((pair) => pair.blocked).length
  return {
    key: 'checks',
    severity: blocked ? 'danger' : 'warning',
    icon: 'mdi-link-variant-plus',
    title: `${plural(pairs.length, 'overlap', 'overlaps')} between companies not checked`,
    entries: entries.slice(0, SHOWN),
    more: entries.length - SHOWN,
    note: blocked
      ? `${plural(blocked, 'involves', 'involve')} a blocked company. Overlaps are a signal, not a verdict: look and mark them checked.`
      : 'Shared wallets, IPs or contacts are a signal, not a verdict: look and mark them checked.',
    action: { label: 'Review overlaps', to: { path: '/approvals', query: { tab: 'checks' } } },
  }
}

function stoppedCompanies(scope: Scope, role: AccountRole, hints: Map<string, StageHint>): AttentionItem | null {
  const rows = scope.accounts
    .filter((account) => account.role === role && account.status !== 'blocked' && !scope.claimed.has(account.id)
      && (account.stage === 'stalled' || hints.get(account.id)?.stage === 'stalled'))
    .map((account) => {
      const totals = totalsOf(daysOf(scope.world, scope.now - BROUGHT_WINDOW, scope.now + 1, account.id))
      return { account, brought: role === 'partner' ? totals.moneyCents : totals.sold, last: lastLeadAt(scope.world, account) }
    })
    .sort((left, right) => right.brought - left.brought)
  if (rows.length === 0) return null
  for (const { account } of rows) scope.claimed.add(account.id)
  const partner = role === 'partner'
  const total = rows.reduce((sum, row) => sum + row.brought, 0)
  const bring = (value: number): string => (partner ? `${wholeDollars(value / 100)} spent in 30 d` : `${plural(value, 'lead', 'leads')} sold in 30 d`)
  return {
    key: `stopped-${role}`,
    severity: 'warning',
    icon: 'mdi-account-clock-outline',
    title: `${plural(rows.length, partner ? 'partner' : 'affiliate', partner ? 'partners' : 'affiliates')} stopped ${partner ? 'buying' : 'sending'}`,
    entries: rows.slice(0, SHOWN).map(({ account, brought, last }) => entryOf(
      account,
      `${last ? `${partner ? 'last purchase' : 'last lead'} ${spanOf(scope.now - last)} ago · ` : ''}${bring(brought)}`,
    )),
    more: rows.length - SHOWN,
    note: `Together they used to bring ${partner ? wholeDollars(total / 100) : plural(total, 'sold lead', 'sold leads')} in 30 days. Call them and find out why.`,
    action: { label: 'Win them back', to: pipelineTo(scope, role) },
  }
}

function stuckCompanies(scope: Scope, role: AccountRole, hints: Map<string, StageHint>): AttentionItem | null {
  const stages = scope.world.pipelines[role]
  const rows: { entry: AttentionEntry, over: number }[] = []
  const check = (stageId: string, since: number, build: (days: number, title: string, limit: number) => AttentionEntry): void => {
    const stage = stages.find((item) => item.id === stageId)
    if (!stage || stage.stallDays <= 0 || stage.id === 'stalled') return
    const days = Math.floor((scope.now - since) / DAY)
    if (days > stage.stallDays) rows.push({ entry: build(days, stage.title, stage.stallDays), over: days - stage.stallDays })
  }
  for (const account of scope.accounts) {
    if (account.role !== role || account.status === 'blocked' || hints.get(account.id)?.stage === 'active') continue
    check(account.stage, sinceOf(account), (days, title, limit) => entryOf(account, `${days} d in ${title} (limit ${limit} d)`))
  }
  for (const prospect of scope.world.prospects) {
    if (prospect.role !== role || (scope.manager && prospect.manager !== scope.manager)) continue
    check(prospect.stage, prospect.stageSince, (days, title, limit) => ({
      key: prospect.id,
      accountId: null,
      role,
      country: null,
      label: prospect.name,
      detail: `${days} d in ${title} (limit ${limit} d)`,
      to: pipelineTo(scope, role, true),
    }))
  }
  if (rows.length === 0) return null
  rows.sort((left, right) => right.over - left.over)
  return {
    key: `stuck-${role}`,
    severity: 'warning',
    icon: 'mdi-timer-sand',
    title: `${plural(rows.length, 'company', 'companies')} stuck in the ${ROLE_TITLE[role].toLowerCase()} pipeline`,
    entries: rows.slice(0, SHOWN).map((row) => row.entry),
    more: rows.length - SHOWN,
    note: 'They stayed in one stage longer than its limit. Nudge them or move the card on.',
    action: { label: 'Open stuck cards', to: pipelineTo(scope, role, true) },
  }
}

function readyCompanies(scope: Scope, role: AccountRole, hints: Map<string, StageHint>): AttentionItem | null {
  const rows = scope.accounts
    .filter((account) => account.role === role && hints.get(account.id)?.stage === 'active')
    .map((account) => ({ account, hint: hints.get(account.id) as StageHint }))
  if (rows.length === 0) return null
  return {
    key: `ready-${role}`,
    severity: 'info',
    icon: 'mdi-arrow-right-bold-circle-outline',
    title: `${plural(rows.length, 'company is', 'companies are')} ready to move on`,
    entries: rows.slice(0, SHOWN).map(({ account, hint }) => entryOf(account, `${hint.reason} · move to ${stageTitle(scope.world, role, hint.stage)}`)),
    more: rows.length - SHOWN,
    note: `${ROLE_PLURAL[role]} whose activity says they are further along than their card. Move them in the pipeline.`,
    action: { label: 'Open pipeline', to: pipelineTo(scope, role) },
  }
}

function silentBuyers(scope: Scope): AttentionItem | null {
  const { world, now } = scope
  const silent = scope.accounts
    .filter((account) => account.role === 'buyer' && account.status === 'active' && !scope.claimed.has(account.id))
    .map((account) => ({ account, last: lastLeadAt(world, account) }))
    .filter((row): row is { account: DeskAccount, last: number } => row.last !== null && now - row.last > DAY)
    .sort((left, right) => left.last - right.last)
  if (silent.length === 0) return null
  const usual = (account: DeskAccount): number => {
    const rows = world.days.filter((row) => row.accountId === account.id && row.leads > 0 && row.day > now - 14 * DAY)
    return rows.length ? rows.reduce((sum, row) => sum + row.leads, 0) / rows.length : 0
  }
  return {
    key: 'silent',
    severity: 'warning',
    icon: 'mdi-access-point-network-off',
    title: `${plural(silent.length, 'affiliate', 'affiliates')} silent for over 24 h`,
    entries: silent.slice(0, SHOWN).map(({ account, last }) => {
      const daily = usual(account)
      return entryOf(account, `no leads for ${spanOf(now - last)}${daily ? ` · usually ≈ ${count(daily)} a day` : ''}`)
    }),
    more: silent.length - SHOWN,
    note: 'Active affiliates that stopped sending leads. Check their API key or ask about the traffic.',
    action: { label: 'Open affiliates', to: companiesTo(scope, 'buyer', 'silent') },
  }
}

function expiringStock(world: DeskWorld, now: number): AttentionItem | null {
  const edge = now - (world.horizonMinutes * 60_000 - LEAVING_WITHIN)
  const lots = world.stock
    .map((lot) => ({ lot, old: lot.addedAt.filter((at) => at < edge).length }))
    .filter((row) => row.old > 0)
    .sort((left, right) => right.old - left.old)
  if (lots.length === 0) return null
  const total = lots.reduce((sum, row) => sum + row.old, 0)
  const horizon = Math.round(world.horizonMinutes / 60)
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

function staleInvitations(scope: Scope, role: AccountRole): AttentionItem | null {
  const stale = scope.accounts
    .filter((account) => account.role === role && account.status === 'invited' && scope.now - account.createdAt > INVITE_AGE)
    .sort((left, right) => left.createdAt - right.createdAt)
  if (stale.length === 0) return null
  return {
    key: `invited-${role}`,
    severity: 'info',
    icon: 'mdi-email-alert-outline',
    title: `${plural(stale.length, `${ROLE_TITLE[role].toLowerCase()} invitation`, `${ROLE_TITLE[role].toLowerCase()} invitations`)} not accepted`,
    entries: stale.slice(0, SHOWN).map((account) => entryOf(account, `sent ${spanOf(scope.now - account.createdAt)} ago`)),
    more: stale.length - SHOWN,
    note: 'Waiting for more than 2 days. Send the invitation again or check the email address.',
    action: { label: role === 'partner' ? 'Open partners' : 'Open affiliates', to: companiesTo(scope, role, 'invited') },
  }
}

export function attentionOf(world: DeskWorld, requests: FundsRequest[], now: number, manager: string | null = null): AttentionItem[] {
  const scope: Scope = {
    world,
    now,
    manager,
    accounts: manager ? world.accounts.filter((account) => account.manager === manager) : world.accounts,
    claimed: new Set(),
  }
  const hints = readyHints(scope)
  return [
    manager ? null : failedMessages(world),
    failingAndEmpty(scope),
    failingCrms(scope),
    lowBalances(scope),
    overlapChecks(scope),
    manager ? null : moneyRequests(world, requests, now),
    walletRequests(scope, requests),
    capRequests(scope),
    stoppedCompanies(scope, 'partner', hints),
    stoppedCompanies(scope, 'buyer', hints),
    silentBuyers(scope),
    stuckCompanies(scope, 'partner', hints),
    stuckCompanies(scope, 'buyer', hints),
    manager ? null : expiringStock(world, now),
    readyCompanies(scope, 'partner', hints),
    readyCompanies(scope, 'buyer', hints),
    staleInvitations(scope, 'partner'),
    staleInvitations(scope, 'buyer'),
  ]
    .filter((item): item is AttentionItem => item !== null)
    .sort((left, right) => RANK[left.severity] - RANK[right.severity])
}
