import { verticals } from '@/marketOptions'
import { startOfDay } from '@/purchases'

export type AccountRole = 'partner' | 'buyer'
export type AccountStatus = 'active' | 'paused' | 'blocked' | 'invited'
export type CrmState = 'connected' | 'failing' | 'paused' | 'none'
export type MemberRole = 'Owner' | 'Team lead' | 'Editor' | 'Viewer' | 'Finance'
export type Model = 'CPL' | 'CPA'
export type DeliveryStatus = 'delivered' | 'duplicate' | 'failed' | 'retrying'
export type LedgerType = 'charge' | 'buyer_credit' | 'deposit' | 'withdrawal' | 'withdrawal_return' | 'adjustment'
export type ActivityCategory = 'money' | 'accounts' | 'marketplace' | 'settings' | 'security' | 'integrations'
export type ActorKind = 'admin' | 'partner' | 'buyer' | 'system'

export interface DeskMember {
  id: string
  email: string
  role: MemberRole
  team: string
  lastSeenAt: number | null
  twoFactor: boolean
}

export interface DeskCrm {
  adapter: string
  endpoint: string
  state: CrmState
  lastError: string | null
  checkedAt: number
}

export interface DeskApi {
  keyCreatedAt: number
  lastLeadAt: number | null
}

export interface DeskAccount {
  id: string
  role: AccountRole
  name: string
  email: string
  status: AccountStatus
  createdAt: number
  balanceCents: number
  heldCents: number
  markupPercent: number | null
  discountPercent?: number | null
  countries: string[]
  verticals: string[]
  members: DeskMember[]
  notes: string
  crm: DeskCrm | null
  api: DeskApi | null
  trafficSources: string[]
  stage: string
  stageSince: number
  manager: string
  invitedBy: string
  telegram: string
  ips: string[]
  wallets: DeskWallet[]
  agreements: DeskNote[]
  caps: DeskCap[]
  stageHistory: DeskStageMove[]
}

export interface DeskStageMove {
  stage: string
  at: number
  by: string
  note: string
}

export interface DeskCheck {
  key: string
  note: string
  by: string
  at: number
}

export interface DeskWallet {
  id: string
  address: string
  network: 'USDT TRC20' | 'USDT ERC20' | 'Bank wire'
  direction: 'in' | 'out'
  state: 'verified' | 'pending' | 'rejected'
  addedAt: number
  verifiedBy: string | null
  decidedAt: number | null
  note: string
  suspicious: boolean
}

export interface DeskNote {
  id: string
  at: number
  by: string
  text: string
}

export interface DeskCap {
  id: string
  accountId: string
  vertical: string
  country: string
  model: Model
  capPerDay: number
  priceCents: number
  presetCr: number
  declaredCr: number
  realCr: number | null
  requestedAt: number
  day: number | null
  delivered: number | null
  status: 'pending' | 'approved' | 'rejected'
  decidedBy: string | null
  decidedAt: number | null
  decisionNote: string
  undoable: boolean
}

export interface DeskProspect {
  id: string
  role: AccountRole
  name: string
  contact: string
  telegram: string
  stage: string
  stageSince: number
  manager: string
  note: string
}

export interface DeskStage {
  id: string
  title: string
  hint: string
  stallDays: number
}

export interface DeskManager {
  id: string
  email: string
  name: string
  roles: ManagerRole[]
  status: 'active' | 'invited'
  headId: string | null
  online: boolean
}

export type TaskKind = 'crm_failing' | 'low_balance' | 'funds_request' | 'cap_request' | 'wallet_request' | 'overlap' | 'silent' | 'stuck_stage' | 'failed_messages'
export type TaskStatus = 'new' | 'taken' | 'done'

export interface DeskTask {
  id: string
  kind: TaskKind
  role: ManagerRole
  status: TaskStatus
  severity: 'danger' | 'warning'
  title: string
  detail: string
  path: string
  accountId: string | null
  accountLabel: string
  mine: boolean
  assignee: string
  createdAt: number
  assignedAt: number
  takenAt: number | null
  doneAt: number | null
  doneBy: string | null
  note: string
}

export interface DeskOverlapLink {
  kind: DeskOverlap['kind']
  value: string
  firstId: string
  secondId: string
}

export type ManagerRole = 'accounts' | 'money' | 'fraud' | 'presets'

export interface DeskOverlap {
  kind: 'wallet' | 'telegram' | 'ip' | 'domain'
  value: string
  otherId: string
}

export interface DeskRiskFactor {
  label: string
  detail: string
  points: number
}

export interface DeskRisk {
  score: number
  level: 'low' | 'medium' | 'high'
  factors: DeskRiskFactor[]
}

export interface DeskDay {
  accountId: string
  day: number
  leads: number
  sold: number
  cpl: number
  cpa: number
  approved: number
  rejected: number
  waiting: number
  moneyCents: number
  feeCents: number
}

export interface DeskHttp {
  method: string
  url: string
  headers: Record<string, string>
  body: string
}

export interface DeskHttpResponse {
  status: number
  body: string
}

export interface DeskAttempt {
  at: number
  status: number
  durationMs: number
  error: string | null
}

export interface DeskDelivery {
  id: string
  at: number
  leadId: string
  partnerId: string
  buyerId: string
  country: string
  vertical: string
  model: Model
  adapter: string
  status: DeliveryStatus
  durationMs: number
  attempts: DeskAttempt[]
  request: DeskHttp
  response: DeskHttpResponse
  error: string | null
  crmLeadId: string | null
}

export interface DeskLedgerEntry {
  id: string
  at: number
  accountId: string
  type: LedgerType
  amountCents: number
  balanceAfterCents: number
  feeCents: number
  catalogCents?: number
  discountCents?: number
  leads: number
  reference: string
  note: string
  by: string
  walletId?: string | null
}

export interface DeskStockLot {
  id: string
  vertical: string
  country: string
  model: Model
  buyerId: string
  addedAt: number[]
  count: number
  /** Leads of the lot that leave stock within the leaving window. */
  leaving: number
  basePriceCents: number
  priceCents: number
  onSale: boolean
  soldFromStock: number
}

export interface DeskShelfZone {
  id: 'live' | 'fresh' | 'good' | 'expired'
  title: string
  fromMinutes: number
  toMinutes: number | null
  discountPercent: number
  onShelf: boolean
}

export const SHELF_ZONES: DeskShelfZone[] = [
  { id: 'live', title: 'Live', fromMinutes: 0, toMinutes: 30, discountPercent: 0, onShelf: false },
  { id: 'fresh', title: 'Fresh', fromMinutes: 30, toMinutes: 120, discountPercent: 10, onShelf: true },
  { id: 'good', title: 'Aged', fromMinutes: 120, toMinutes: 360, discountPercent: 30, onShelf: true },
  { id: 'expired', title: 'Expired', fromMinutes: 360, toMinutes: null, discountPercent: 70, onShelf: true },
]

export interface DeskChange {
  field: string
  from: string
  to: string
}

export interface DeskTarget {
  kind: 'account' | 'order' | 'lead' | 'preset' | 'request' | 'delivery' | 'setting' | 'stock'
  id: string
  label: string
  path: string
}

export interface DeskActivity {
  id: string
  at: number
  actor: string
  actorKind: ActorKind
  asAccount: string | null
  category: ActivityCategory
  text: string
  target: DeskTarget | null
  changes: DeskChange[]
  ip: string | null
}

export interface DeskFailedMessage {
  id: string
  worker: string
  title: string
  leadUuid: string | null
  error: string
  attempts: number
  at: number
}

export interface DeskWorld {
  now: number
  horizonMinutes: number
  accounts: DeskAccount[]
  days: DeskDay[]
  deliveries: DeskDelivery[]
  ledger: DeskLedgerEntry[]
  stock: DeskStockLot[]
  activity: DeskActivity[]
  prospects: DeskProspect[]
  pipelines: Record<AccountRole, DeskStage[]>
  managers: DeskManager[]
  overlaps: DeskOverlapLink[]
  checks: DeskCheck[]
  tasks: DeskTask[]
  failed: DeskFailedMessage[]
}

export interface DeskTotals {
  leads: number
  sold: number
  cpl: number
  cpa: number
  approved: number
  rejected: number
  waiting: number
  moneyCents: number
  feeCents: number
}

export const DAY = 86_400_000
export const HOUR = 3_600_000
export const SHELF_HORIZON_MINUTES = 2880
export const DEFAULT_MARKUP = 10
export const VERTICALS = verticals.map((item) => item.title)

const DESK_PAGES = new Set(['/dashboard', '/companies', '/pipeline', '/approvals', '/wallets', '/managers', '/tasks', '/warehouse', '/deliveries', '/ledger', '/activity'])

export function isDeskPage(path: string): boolean {
  return DESK_PAGES.has(path)
}

export const ROLE_TITLE: Record<AccountRole, string> = { partner: 'Partner', buyer: 'Affiliate' }
export const ROLE_PLURAL: Record<AccountRole, string> = { partner: 'Partners', buyer: 'Affiliates' }

export const DEFAULT_PIPELINES: Record<AccountRole, DeskStage[]> = {
  partner: [
    { id: 'kyc', title: 'KYC', hint: 'Talk to the company, check who they are', stallDays: 5 },
    { id: 'invited', title: 'Invited', hint: 'Owner account created, waiting for sign-in', stallDays: 3 },
    { id: 'integration', title: 'CRM connected', hint: 'Connection to their CRM is set up and tested', stallDays: 5 },
    { id: 'first_order', title: 'First order', hint: 'Topped up and opened the first order', stallDays: 7 },
    { id: 'active', title: 'Buying', hint: 'Buys leads regularly', stallDays: 0 },
    { id: 'stalled', title: 'Stopped buying', hint: 'No purchases or no money: bring them back', stallDays: 3 },
  ],
  buyer: [
    { id: 'kyc', title: 'KYC', hint: 'Talk to the affiliate, check who they are', stallDays: 5 },
    { id: 'invited', title: 'Invited', hint: 'Owner account created, waiting for sign-in', stallDays: 3 },
    { id: 'api', title: 'API connected', hint: 'Has the key and sent test leads', stallDays: 5 },
    { id: 'first_traffic', title: 'First traffic', hint: 'First cap approved, real leads coming', stallDays: 7 },
    { id: 'active', title: 'Sending traffic', hint: 'Sends leads every day', stallDays: 0 },
    { id: 'stalled', title: 'Stopped sending', hint: 'No leads for a day or more: find out why', stallDays: 2 },
  ],
}

export function accountExtras(): Pick<DeskAccount, 'stage' | 'stageSince' | 'manager' | 'invitedBy' | 'telegram' | 'ips' | 'wallets' | 'agreements' | 'caps' | 'stageHistory'> {
  return { stage: 'active', stageSince: 0, manager: '', invitedBy: '', telegram: '', ips: [], wallets: [], agreements: [], caps: [], stageHistory: [] }
}

export function overlapsOf(world: DeskWorld, account: Pick<DeskAccount, 'id'>): DeskOverlap[] {
  return world.overlaps
    .filter((link) => link.firstId === account.id || link.secondId === account.id)
    .map((link) => ({ kind: link.kind, value: link.value, otherId: link.firstId === account.id ? link.secondId : link.firstId }))
    .filter((overlap) => world.accounts.some((other) => other.id === overlap.otherId))
}

export function checkKey(first: string, second: string): string {
  return [first, second].sort().join(':')
}

export interface OverlapPair {
  key: string
  accountId: string
  otherId: string
  overlaps: DeskOverlap[]
  blocked: boolean
  check: DeskCheck | null
}

export function overlapPairs(world: DeskWorld): OverlapPair[] {
  const pairs = new Map<string, OverlapPair>()
  for (const account of world.accounts) {
    for (const overlap of overlapsOf(world, account)) {
      const key = checkKey(account.id, overlap.otherId)
      const known = pairs.get(key)
      if (known) {
        if (!known.overlaps.some((item) => item.kind === overlap.kind && item.value === overlap.value)) known.overlaps.push(overlap)
        continue
      }
      const other = world.accounts.find((item) => item.id === overlap.otherId)
      const newer = other && other.createdAt > account.createdAt ? other : account
      const older = newer === account ? other : account
      pairs.set(key, {
        key,
        accountId: newer.id,
        otherId: older?.id ?? overlap.otherId,
        overlaps: [overlap],
        blocked: account.status === 'blocked' || other?.status === 'blocked',
        check: world.checks.find((item) => item.key === key) ?? null,
      })
    }
  }
  return [...pairs.values()].sort((left, right) => Number(right.blocked) - Number(left.blocked) || right.overlaps.length - left.overlaps.length)
}

export interface PendingApprovals {
  caps: DeskCap[]
  wallets: { account: DeskAccount, wallet: DeskWallet }[]
  checks: OverlapPair[]
  total: number
}

export function pendingApprovals(world: DeskWorld): PendingApprovals {
  const caps = world.accounts.flatMap((account) => account.caps.filter((cap) => cap.status === 'pending'))
  const wallets = world.accounts.flatMap((account) => account.wallets.filter((wallet) => wallet.direction === 'out' && wallet.state === 'pending').map((wallet) => ({ account, wallet })))
  const checks = overlapPairs(world).filter((pair) => pair.check === null)
  return { caps, wallets, checks, total: caps.length + wallets.length + checks.length }
}

export interface StageHint {
  stage: string
  reason: string
}

function stageOrder(stages: DeskStage[]): string[] {
  return stages.map((stage) => stage.id).filter((id) => id !== 'stalled')
}

function stageReached(order: string[], passed: string[]): number {
  return Math.max(-1, ...passed.map((id) => order.indexOf(id)))
}

export function stageOpens(stages: DeskStage[], passed: string[], target: string): boolean {
  if (target === 'stalled') return true
  const order = stageOrder(stages)
  const at = order.indexOf(target)
  return at >= 0 && at <= stageReached(order, passed) + 1
}

export function upcomingStage(stages: DeskStage[], passed: string[]): DeskStage | null {
  const order = stageOrder(stages)
  const id = order[stageReached(order, passed) + 1]
  return stages.find((stage) => stage.id === id) ?? null
}

export function passedStages(account: Pick<DeskAccount, 'stage' | 'stageHistory'>): string[] {
  return [account.stage, ...account.stageHistory.map((move) => move.stage)]
}

export function stageHint(world: DeskWorld, account: DeskAccount): StageHint | null {
  if (account.status !== 'active') return null
  const passed = passedStages(account)
  const stages = world.pipelines[account.role]
  const onward = stageOpens(stages, passed, 'active') ? 'active' : upcomingStage(stages, passed)?.id ?? 'active'
  const today = startOfDay(world.now)
  const week = daysOf(world, today - 6 * DAY, world.now + 1, account.id)
  const busy = week.filter((day) => day.sold > 0 || day.leads > 0).length
  const recent = account.role === 'buyer'
    ? account.api?.lastLeadAt !== null && account.api?.lastLeadAt !== undefined && world.now - account.api.lastLeadAt < DAY
    : week.some((day) => day.day >= today - DAY && day.sold > 0)
  const verb = account.role === 'partner' ? 'Bought' : 'Sent'
  if (['invited', 'integration', 'api', 'first_order', 'first_traffic', 'kyc'].includes(account.stage) && busy >= 5) return { stage: onward, reason: `${verb} leads on ${busy} of the last 7 days` }
  if (account.stage === 'stalled' && recent) return { stage: onward, reason: `${verb} leads again` }
  if (account.stage === 'active' && !recent && busy > 0) return { stage: 'stalled', reason: `No ${account.role === 'partner' ? 'purchases' : 'leads'} for over a day` }
  return null
}

export function capFinished(cap: DeskCap): boolean {
  return cap.status === 'approved' && cap.delivered !== null
}

export function capFulfilment(account: DeskAccount): { done: number, total: number } {
  const finished = account.caps.filter(capFinished)
  return { done: finished.filter((cap) => (cap.delivered ?? 0) >= cap.capPerDay * 0.9).length, total: finished.length }
}

export function riskOf(world: DeskWorld, account: DeskAccount, cap?: DeskCap): DeskRisk {
  const factors: DeskRiskFactor[] = []
  const ageDays = Math.floor((world.now - account.createdAt) / DAY)
  if (ageDays < 3) factors.push({ label: 'Brand new account', detail: `Created ${ageDays === 0 ? 'today' : `${ageDays} d ago`}`, points: 30 })
  else if (ageDays < 30) factors.push({ label: 'Young account', detail: `With us for ${ageDays} days`, points: 15 })
  else factors.push({ label: 'Long history', detail: `With us for ${ageDays} days`, points: -10 })
  if (account.status === 'blocked') factors.push({ label: 'Blocked by the team', detail: account.notes || 'The account is closed', points: 60 })
  if (account.role === 'buyer') {
    const fulfilment = capFulfilment(account)
    if (fulfilment.total === 0) factors.push({ label: 'No caps delivered yet', detail: 'Nothing to judge by', points: 15 })
    else {
      const missed = fulfilment.total - fulfilment.done
      const share = missed / fulfilment.total
      factors.push({ label: share > 0.3 ? 'Often misses caps' : 'Delivers caps', detail: `${missed} of ${fulfilment.total} caps were not filled`, points: Math.round(share * 40) - (share < 0.15 ? 10 : 0) })
    }
  } else {
    const topUps = world.ledger.filter((entry) => entry.accountId === account.id && entry.type === 'deposit').length
    factors.push(topUps === 0
      ? { label: 'No top-ups yet', detail: 'We have not seen their money', points: 10 }
      : { label: 'Tops up regularly', detail: `${topUps} top-up${topUps === 1 ? '' : 's'} in 30 days`, points: -10 })
  }
  const crCap = cap ?? account.caps.find((item) => item.realCr !== null)
  if (crCap && crCap.realCr !== null) {
    const gap = crCap.declaredCr - crCap.realCr
    if (gap > 0.02) factors.push({ label: 'Real CR below declared', detail: `Declared ${(crCap.declaredCr * 100).toFixed(1)}%, real ${(crCap.realCr * 100).toFixed(1)}%`, points: Math.min(25, Math.round(gap * 400)) })
  }
  const overlaps = overlapsOf(world, account)
  const blockedTwin = overlaps.find((item) => world.accounts.find((other) => other.id === item.otherId)?.status === 'blocked')
  if (blockedTwin) factors.push({ label: 'Matches a blocked account', detail: `Same ${blockedTwin.kind} as ${world.accounts.find((other) => other.id === blockedTwin.otherId)?.name ?? 'another account'}`, points: 40 })
  else if (overlaps.length) factors.push({ label: 'Shares data with another account', detail: `${overlaps.length} match${overlaps.length === 1 ? '' : 'es'}: ${[...new Set(overlaps.map((item) => item.kind))].join(', ')}`, points: 15 })
  if (account.wallets.some((wallet) => wallet.direction === 'out' && wallet.state === 'pending')) factors.push({ label: 'New payout wallet', detail: 'Not verified yet', points: 10 })
  if (cap && cap.capPerDay >= 150 && ageDays < 30) factors.push({ label: 'Large cap for a young account', detail: `${cap.capPerDay} leads a day`, points: 10 })
  const score = Math.max(0, Math.min(100, factors.reduce((sum, factor) => sum + factor.points, 20)))
  return { score, level: score >= 60 ? 'high' : score >= 35 ? 'medium' : 'low', factors: factors.sort((left, right) => right.points - left.points) }
}

function emptyTotals(): DeskTotals {
  return { leads: 0, sold: 0, cpl: 0, cpa: 0, approved: 0, rejected: 0, waiting: 0, moneyCents: 0, feeCents: 0 }
}

export function totalsOf(days: DeskDay[]): DeskTotals {
  const sum = emptyTotals()
  for (const day of days) {
    sum.leads += day.leads
    sum.sold += day.sold
    sum.cpl += day.cpl
    sum.cpa += day.cpa
    sum.approved += day.approved
    sum.rejected += day.rejected
    sum.waiting += day.waiting
    sum.moneyCents += day.moneyCents
    sum.feeCents += day.feeCents
  }
  return sum
}

export function daysOf(world: DeskWorld, from: number, to: number, accountIds?: Set<string> | string): DeskDay[] {
  const only = typeof accountIds === 'string' ? new Set([accountIds]) : accountIds
  return world.days.filter((day) => day.day >= startOfDay(from) && day.day < to && (!only || only.has(day.accountId)))
}

export function roleDays(world: DeskWorld, role: AccountRole, from: number, to: number): DeskDay[] {
  const ids = new Set(world.accounts.filter((account) => account.role === role).map((account) => account.id))
  return daysOf(world, from, to, ids)
}

function averageDaily(days: DeskDay[], accountId: string, now: number): number {
  const from = startOfDay(now - 7 * DAY)
  const recent = days.filter((day) => day.accountId === accountId && day.day >= from && day.day < startOfDay(now))
  if (recent.length === 0) return 0
  return Math.round(recent.reduce((sum, day) => sum + day.moneyCents, 0) / 7)
}

export function dailySpendCents(world: DeskWorld, accountId: string): number {
  return averageDaily(world.days, accountId, world.now)
}

export function runwayDays(world: DeskWorld, account: DeskAccount): number | null {
  if (account.role !== 'partner') return null
  const daily = dailySpendCents(world, account.id)
  if (daily === 0) return null
  return account.balanceCents / daily
}

export function lastLeadAt(world: DeskWorld, account: DeskAccount): number | null {
  if (account.role === 'buyer') return account.api?.lastLeadAt ?? null
  const pushed = world.deliveries.reduce((max, delivery) => (delivery.partnerId === account.id ? Math.max(max, delivery.at) : max), 0)
  const bought = world.days.reduce((max, day) => (day.accountId === account.id && day.sold > 0 ? Math.max(max, day.day) : max), 0)
  if (pushed >= bought) return pushed || null
  return Math.min(world.now, bought + DAY - HOUR)
}

export function decisionRate(totals: DeskTotals): number | null {
  const decided = totals.approved + totals.rejected
  return decided ? totals.approved / decided : null
}

export function accountPath(account: Pick<DeskAccount, 'id' | 'role'>): string {
  return `/companies?account=${account.id}`
}

export function stockAgeDays(at: number, now: number): number {
  return (now - at) / DAY
}

export function shelfZoneOf(ageMinutes: number, zones: DeskShelfZone[] = SHELF_ZONES): DeskShelfZone {
  return zones.find((zone) => ageMinutes >= zone.fromMinutes && (zone.toMinutes === null || ageMinutes < zone.toMinutes)) ?? zones[zones.length - 1]
}

export function emptyWorld(now: number): DeskWorld {
  return {
    now,
    horizonMinutes: SHELF_HORIZON_MINUTES,
    accounts: [],
    days: [],
    deliveries: [],
    ledger: [],
    stock: [],
    activity: [],
    prospects: [],
    pipelines: {
      partner: DEFAULT_PIPELINES.partner.map((stage) => ({ ...stage })),
      buyer: DEFAULT_PIPELINES.buyer.map((stage) => ({ ...stage })),
    },
    managers: [],
    overlaps: [],
    checks: [],
    tasks: [],
    failed: [],
  }
}
