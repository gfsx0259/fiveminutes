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

export interface DemoMember {
  id: string
  email: string
  role: MemberRole
  team: string
  lastSeenAt: number | null
  twoFactor: boolean
}

export interface DemoCrm {
  adapter: string
  endpoint: string
  state: CrmState
  lastError: string | null
  checkedAt: number
}

export interface DemoApi {
  keyCreatedAt: number
  lastLeadAt: number | null
}

export interface DemoAccount {
  id: string
  role: AccountRole
  name: string
  email: string
  status: AccountStatus
  createdAt: number
  balanceCents: number
  heldCents: number
  markupPercent: number | null
  countries: string[]
  verticals: string[]
  members: DemoMember[]
  notes: string
  crm: DemoCrm | null
  api: DemoApi | null
  trafficSources: string[]
  stage: string
  stageSince: number
  manager: string
  invitedBy: string
  telegram: string
  ips: string[]
  wallets: DemoWallet[]
  agreements: DemoNote[]
  caps: DemoCap[]
  stageHistory: DemoStageMove[]
}

export interface DemoStageMove {
  stage: string
  at: number
  by: string
  note: string
}

export interface DemoCheck {
  key: string
  note: string
  by: string
  at: number
}

export interface DemoWallet {
  id: string
  address: string
  network: 'USDT TRC20' | 'USDT ERC20' | 'BTC'
  direction: 'in' | 'out'
  state: 'verified' | 'pending' | 'rejected'
  addedAt: number
  verifiedBy: string | null
}

export interface DemoNote {
  id: string
  at: number
  by: string
  text: string
}

export interface DemoCap {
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
  decisionNote: string
}

export interface DemoProspect {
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

export interface DemoStage {
  id: string
  title: string
  hint: string
  stallDays: number
}

export interface DemoManager {
  email: string
  name: string
  roles: ManagerRole[]
}

export type ManagerRole = 'accounts' | 'money' | 'fraud' | 'presets'

export interface DemoOverlap {
  kind: 'wallet' | 'telegram' | 'ip' | 'domain'
  value: string
  otherId: string
}

export interface DemoRiskFactor {
  label: string
  detail: string
  points: number
}

export interface DemoRisk {
  score: number
  level: 'low' | 'medium' | 'high'
  factors: DemoRiskFactor[]
}

export interface DemoDay {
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

export interface DemoHttp {
  method: string
  url: string
  headers: Record<string, string>
  body: string
}

export interface DemoHttpResponse {
  status: number
  body: string
}

export interface DemoAttempt {
  at: number
  status: number
  durationMs: number
  error: string | null
}

export interface DemoDelivery {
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
  attempts: DemoAttempt[]
  request: DemoHttp
  response: DemoHttpResponse
  error: string | null
  crmLeadId: string | null
}

export interface DemoLedgerEntry {
  id: string
  at: number
  accountId: string
  type: LedgerType
  amountCents: number
  balanceAfterCents: number
  feeCents: number
  leads: number
  reference: string
  note: string
  by: string
  walletId?: string | null
}

export interface DemoStockLot {
  id: string
  vertical: string
  country: string
  model: Model
  buyerId: string
  addedAt: number[]
  basePriceCents: number
  priceCents: number
  onSale: boolean
  soldFromStock: number
}

export interface DemoShelfZone {
  id: 'live' | 'fresh' | 'good' | 'expired'
  title: string
  fromMinutes: number
  toMinutes: number | null
  discountPercent: number
  onShelf: boolean
}

export const SHELF_ZONES: DemoShelfZone[] = [
  { id: 'live', title: 'Live', fromMinutes: 0, toMinutes: 30, discountPercent: 0, onShelf: false },
  { id: 'fresh', title: 'Fresh', fromMinutes: 30, toMinutes: 120, discountPercent: 10, onShelf: true },
  { id: 'good', title: 'Aged', fromMinutes: 120, toMinutes: 360, discountPercent: 30, onShelf: true },
  { id: 'expired', title: 'Expired', fromMinutes: 360, toMinutes: null, discountPercent: 70, onShelf: true },
]

export interface DemoChange {
  field: string
  from: string
  to: string
}

export interface DemoTarget {
  kind: 'account' | 'order' | 'lead' | 'preset' | 'request' | 'delivery' | 'setting' | 'stock'
  id: string
  label: string
  path: string
}

export interface DemoActivity {
  id: string
  at: number
  actor: string
  actorKind: ActorKind
  asAccount: string | null
  category: ActivityCategory
  text: string
  target: DemoTarget | null
  changes: DemoChange[]
  ip: string | null
}

export interface DemoWorld {
  now: number
  ownDomain: string
  accounts: DemoAccount[]
  days: DemoDay[]
  deliveries: DemoDelivery[]
  ledger: DemoLedgerEntry[]
  stock: DemoStockLot[]
  activity: DemoActivity[]
  prospects: DemoProspect[]
  pipelines: Record<AccountRole, DemoStage[]>
  managers: DemoManager[]
  checks: DemoCheck[]
}

export interface DemoTotals {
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
export const VERTICALS = ['Crypto', 'Forex', 'Investments']

const ADMIN = 'admin@marshall.io'

export const ROLE_TITLE: Record<AccountRole, string> = { partner: 'Partner', buyer: 'Affiliate' }
export const ROLE_PLURAL: Record<AccountRole, string> = { partner: 'Partners', buyer: 'Affiliates' }

export const MANAGERS: DemoManager[] = [
  { email: ADMIN, name: 'Admin', roles: ['accounts', 'money', 'fraud', 'presets'] },
  { email: 'alex.m@marshall.io', name: 'Alex Morozov', roles: ['accounts', 'presets'] },
  { email: 'kate.s@marshall.io', name: 'Kate Sokolova', roles: ['accounts'] },
  { email: 'den.f@marshall.io', name: 'Denis Fedorov', roles: ['money'] },
  { email: 'olga.r@marshall.io', name: 'Olga Romanova', roles: ['fraud', 'money'] },
]

export const DEFAULT_PIPELINES: Record<AccountRole, DemoStage[]> = {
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

export function accountExtras(): Pick<DemoAccount, 'stage' | 'stageSince' | 'manager' | 'invitedBy' | 'telegram' | 'ips' | 'wallets' | 'agreements' | 'caps' | 'stageHistory'> {
  return { stage: 'active', stageSince: 0, manager: '', invitedBy: ADMIN, telegram: '', ips: [], wallets: [], agreements: [], caps: [], stageHistory: [] }
}

export function overlapsOf(world: DemoWorld, account: DemoAccount): DemoOverlap[] {
  const found: DemoOverlap[] = []
  const domain = account.email.split('@')[1] ?? ''
  for (const other of world.accounts) {
    if (other.id === account.id) continue
    for (const wallet of account.wallets) {
      if (other.wallets.some((item) => item.address === wallet.address)) found.push({ kind: 'wallet', value: wallet.address, otherId: other.id })
    }
    if (account.telegram && other.telegram === account.telegram) found.push({ kind: 'telegram', value: account.telegram, otherId: other.id })
    for (const ip of account.ips) {
      if (other.ips.includes(ip)) found.push({ kind: 'ip', value: ip, otherId: other.id })
    }
    if (domain && domain !== world.ownDomain && other.email.split('@')[1] === domain) found.push({ kind: 'domain', value: domain, otherId: other.id })
  }
  return found
}

export function checkKey(first: string, second: string): string {
  return [first, second].sort().join(':')
}

export interface OverlapPair {
  key: string
  accountId: string
  otherId: string
  overlaps: DemoOverlap[]
  blocked: boolean
  check: DemoCheck | null
}

export function overlapPairs(world: DemoWorld): OverlapPair[] {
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
  caps: DemoCap[]
  wallets: { account: DemoAccount, wallet: DemoWallet }[]
  checks: OverlapPair[]
  total: number
}

export function pendingApprovals(world: DemoWorld): PendingApprovals {
  const caps = world.accounts.flatMap((account) => account.caps.filter((cap) => cap.status === 'pending'))
  const wallets = world.accounts.flatMap((account) => account.wallets.filter((wallet) => wallet.direction === 'out' && wallet.state === 'pending').map((wallet) => ({ account, wallet })))
  const checks = overlapPairs(world).filter((pair) => pair.check === null)
  return { caps, wallets, checks, total: caps.length + wallets.length + checks.length }
}

export interface StageHint {
  stage: string
  reason: string
}

export function stageHint(world: DemoWorld, account: DemoAccount): StageHint | null {
  if (account.status !== 'active') return null
  const today = startOfDay(world.now)
  const week = daysOf(world, today - 6 * DAY, world.now + 1, account.id)
  const busy = week.filter((day) => day.sold > 0 || day.leads > 0).length
  const recent = account.role === 'buyer'
    ? account.api?.lastLeadAt !== null && account.api?.lastLeadAt !== undefined && world.now - account.api.lastLeadAt < DAY
    : week.some((day) => day.day >= today - DAY && day.sold > 0)
  const verb = account.role === 'partner' ? 'Bought' : 'Sent'
  if (['invited', 'integration', 'api', 'first_order', 'first_traffic', 'kyc'].includes(account.stage) && busy >= 5) return { stage: 'active', reason: `${verb} leads on ${busy} of the last 7 days` }
  if (account.stage === 'stalled' && recent) return { stage: 'active', reason: `${verb} leads again` }
  if (account.stage === 'active' && !recent && busy > 0) return { stage: 'stalled', reason: `No ${account.role === 'partner' ? 'purchases' : 'leads'} for over a day` }
  return null
}

export function capFulfilment(account: DemoAccount): { done: number, total: number } {
  const finished = account.caps.filter((cap) => cap.status === 'approved' && cap.delivered !== null && cap.day !== null)
  return { done: finished.filter((cap) => (cap.delivered ?? 0) >= cap.capPerDay * 0.9).length, total: finished.length }
}

export function riskOf(world: DemoWorld, account: DemoAccount, cap?: DemoCap): DemoRisk {
  const factors: DemoRiskFactor[] = []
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

const PARTNERS = [
  { name: 'Northwind Capital', domain: 'northwind.example', base: 140, price: 5200, cpa: 0.35, apr: 0.32, countries: ['DE', 'AT', 'CH'], adapter: 'Trackbox' },
  { name: 'Bluepeak Markets', domain: 'bluepeak.example', base: 95, price: 4600, cpa: 0.5, apr: 0.28, countries: ['IT', 'ES'], adapter: 'Leverate' },
  { name: 'Aurora Trade', domain: 'auroratrade.example', base: 70, price: 6100, cpa: 0.2, apr: 0.35, countries: ['GB', 'IE'], adapter: 'Trackbox' },
  { name: 'Helix Invest', domain: 'helix.example', base: 60, price: 3900, cpa: 0.6, apr: 0.22, countries: ['FR', 'BE'], adapter: 'Panda CRM' },
  { name: 'Cobalt FX', domain: 'cobaltfx.example', base: 85, price: 4400, cpa: 0.4, apr: 0.25, countries: ['PL', 'NL'], adapter: 'Custom HTTP' },
  { name: 'Meridian Brokers', domain: 'meridian.example', base: 45, price: 7300, cpa: 0.15, apr: 0.4, countries: ['AU', 'NZ'], adapter: 'Leverate' },
  { name: 'Silverline Group', domain: 'silverline.example', base: 38, price: 5800, cpa: 0.3, apr: 0.3, countries: ['CA'], adapter: 'Panda CRM' },
  { name: 'Orbit Finance', domain: 'orbitfin.example', base: 55, price: 4100, cpa: 0.45, apr: 0.27, countries: ['SE', 'NO', 'DK'], adapter: 'Trackbox' },
  { name: 'Atlas Desk', domain: 'atlasdesk.example', base: 30, price: 3600, cpa: 0.25, apr: 0.3, countries: ['PT', 'ES'], adapter: 'Custom HTTP' },
  { name: 'Quantum Reach', domain: 'quantumreach.example', base: 0, price: 5000, cpa: 0.3, apr: 0.3, countries: ['DE'], adapter: 'Trackbox' },
]

const BUYERS = [
  { name: 'Pixel Harbor Media', domain: 'pixelharbor.example', weight: 5, unsold: 0.22, sources: ['Facebook', 'Google'] },
  { name: 'Redwood Traffic', domain: 'redwood.example', weight: 4, unsold: 0.35, sources: ['Native', 'Push'] },
  { name: 'Lumen Ads', domain: 'lumenads.example', weight: 3, unsold: 0.18, sources: ['Google', 'SEO'] },
  { name: 'Nova Leads', domain: 'novaleads.example', weight: 3, unsold: 0.45, sources: ['Facebook', 'TikTok'] },
  { name: 'Crescent Media', domain: 'crescent.example', weight: 2, unsold: 0.3, sources: ['Native'] },
  { name: 'Falcon Performance', domain: 'falconperf.example', weight: 2, unsold: 0.25, sources: ['Google', 'Bing'] },
  { name: 'Bright Funnel', domain: 'brightfunnel.example', weight: 1.5, unsold: 0.5, sources: ['Push', 'Pop'] },
  { name: 'Echo Digital', domain: 'echodigital.example', weight: 1, unsold: 0.3, sources: ['TikTok'] },
  { name: 'Summit Clicks', domain: 'summitclicks.example', weight: 0, unsold: 0.3, sources: ['SEO'] },
]

const PEOPLE = ['anna', 'mark', 'lena', 'tom', 'irene', 'paul', 'sofia', 'dan', 'eva', 'leo', 'mila', 'nick']
const TEAMS = ['Account', 'Crypto', 'Crypto EU', 'Forex', 'Media buying', 'Finance']

function rng(seed: number): () => number {
  let state = seed >>> 0
  return () => {
    state = (state + 0x6d2b79f5) >>> 0
    let t = state
    t = Math.imul(t ^ (t >>> 15), t | 1)
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61)
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296
  }
}

function uuid(random: () => number): string {
  const hex = Array.from({ length: 32 }, () => Math.floor(random() * 16).toString(16)).join('')
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-4${hex.slice(13, 16)}-a${hex.slice(17, 20)}-${hex.slice(20, 32)}`
}

function pick<T>(random: () => number, list: T[]): T {
  return list[Math.floor(random() * list.length)]
}

function between(random: () => number, low: number, high: number): number {
  return low + random() * (high - low)
}

function hash(random: () => number): string {
  return `0x${Array.from({ length: 40 }, () => Math.floor(random() * 16).toString(16)).join('')}`
}

function members(random: () => number, domain: string, invited: boolean, now: number): DemoMember[] {
  const owner: DemoMember = {
    id: uuid(random),
    email: `owner@${domain}`,
    role: 'Owner',
    team: 'Account',
    lastSeenAt: invited ? null : now - Math.floor(between(random, 0.2, 30) * HOUR),
    twoFactor: random() > 0.3,
  }
  if (invited) return [owner]
  const count = 1 + Math.floor(random() * 4)
  const roles: MemberRole[] = ['Team lead', 'Editor', 'Viewer', 'Finance']
  const list = [owner]
  for (let index = 0; index < count; index += 1) {
    list.push({
      id: uuid(random),
      email: `${pick(random, PEOPLE)}.${index + 1}@${domain}`,
      role: pick(random, roles),
      team: pick(random, TEAMS.slice(1)),
      lastSeenAt: random() > 0.15 ? now - Math.floor(between(random, 0.5, 240) * HOUR) : null,
      twoFactor: random() > 0.45,
    })
  }
  return list
}

function seasonal(day: number, random: () => number): number {
  const weekday = new Date(day).getDay()
  const weekend = weekday === 0 || weekday === 6 ? 0.72 : 1
  return weekend * between(random, 0.82, 1.18)
}

function emptyTotals(): DemoTotals {
  return { leads: 0, sold: 0, cpl: 0, cpa: 0, approved: 0, rejected: 0, waiting: 0, moneyCents: 0, feeCents: 0 }
}

export function totalsOf(days: DemoDay[]): DemoTotals {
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

export function daysOf(world: DemoWorld, from: number, to: number, accountIds?: Set<string> | string): DemoDay[] {
  const only = typeof accountIds === 'string' ? new Set([accountIds]) : accountIds
  return world.days.filter((day) => day.day >= startOfDay(from) && day.day < to && (!only || only.has(day.accountId)))
}

export function roleDays(world: DemoWorld, role: AccountRole, from: number, to: number): DemoDay[] {
  const ids = new Set(world.accounts.filter((account) => account.role === role).map((account) => account.id))
  return daysOf(world, from, to, ids)
}

function averageDaily(days: DemoDay[], accountId: string, now: number): number {
  const from = startOfDay(now - 7 * DAY)
  const recent = days.filter((day) => day.accountId === accountId && day.day >= from && day.day < startOfDay(now))
  if (recent.length === 0) return 0
  return Math.round(recent.reduce((sum, day) => sum + day.moneyCents, 0) / 7)
}

export function dailySpendCents(world: DemoWorld, accountId: string): number {
  return averageDaily(world.days, accountId, world.now)
}

export function runwayDays(world: DemoWorld, account: DemoAccount): number | null {
  if (account.role !== 'partner') return null
  const daily = dailySpendCents(world, account.id)
  if (daily === 0) return null
  return account.balanceCents / daily
}

export function lastLeadAt(world: DemoWorld, account: DemoAccount): number | null {
  if (account.role === 'buyer') return account.api?.lastLeadAt ?? null
  const latest = world.deliveries.filter((delivery) => delivery.partnerId === account.id).reduce((max, delivery) => Math.max(max, delivery.at), 0)
  return latest || null
}

export function decisionRate(totals: DemoTotals): number | null {
  const decided = totals.approved + totals.rejected
  return decided ? totals.approved / decided : null
}

export function accountPath(account: Pick<DemoAccount, 'id' | 'role'>): string {
  return `/companies?account=${account.id}`
}

export function stockAgeDays(at: number, now: number): number {
  return (now - at) / DAY
}

export function shelfZoneOf(ageMinutes: number, zones: DemoShelfZone[] = SHELF_ZONES): DemoShelfZone {
  return zones.find((zone) => ageMinutes >= zone.fromMinutes && (zone.toMinutes === null || ageMinutes < zone.toMinutes)) ?? zones[zones.length - 1]
}

export function createWorld(now: number): DemoWorld {
  const random = rng(20261206)
  const today = startOfDay(now)
  const accounts: DemoAccount[] = []

  PARTNERS.forEach((spec, index) => {
    const invited = spec.base === 0
    const status: AccountStatus = invited ? 'invited' : index === 8 ? 'paused' : 'active'
    const crmState: CrmState = invited ? 'none' : spec.name === 'Cobalt FX' ? 'failing' : 'connected'
    accounts.push({
      ...accountExtras(),
      id: uuid(random),
      role: 'partner',
      name: spec.name,
      email: `owner@${spec.domain}`,
      status,
      createdAt: today - Math.floor(between(random, invited ? 1 : 20, invited ? 3 : 160)) * DAY,
      balanceCents: 0,
      heldCents: 0,
      markupPercent: spec.name === 'Northwind Capital' ? 8 : spec.name === 'Meridian Brokers' ? 12 : null,
      countries: spec.countries,
      verticals: index % 3 === 0 ? ['Crypto', 'Forex'] : [pick(random, VERTICALS)],
      members: members(random, spec.domain, invited, now),
      notes: spec.name === 'Orbit Finance' ? 'Pays on Mondays. Ask before pausing orders.' : '',
      crm: invited ? null : {
        adapter: spec.adapter,
        endpoint: `https://crm.${spec.domain}/api/leads`,
        state: crmState,
        lastError: crmState === 'failing' ? 'HTTP 502 Bad Gateway from crm.cobaltfx.example' : null,
        checkedAt: now - Math.floor(between(random, 2, 50)) * 60_000,
      },
      api: null,
      trafficSources: [],
    })
  })

  BUYERS.forEach((spec, index) => {
    const invited = spec.weight === 0
    accounts.push({
      ...accountExtras(),
      id: uuid(random),
      role: 'buyer',
      name: spec.name,
      email: `owner@${spec.domain}`,
      status: invited ? 'invited' : index === 6 ? 'paused' : 'active',
      createdAt: today - Math.floor(between(random, invited ? 1 : 25, invited ? 2 : 170)) * DAY,
      balanceCents: 0,
      heldCents: 0,
      markupPercent: null,
      countries: [],
      verticals: [pick(random, VERTICALS)],
      members: members(random, spec.domain, invited, now),
      notes: '',
      crm: null,
      api: { keyCreatedAt: today - Math.floor(between(random, 1, 120)) * DAY, lastLeadAt: null },
      trafficSources: spec.sources,
    })
  })

  const partners = accounts.filter((account) => account.role === 'partner')
  const buyers = accounts.filter((account) => account.role === 'buyer')
  const buyerSpecs = new Map(buyers.map((account, index) => [account.id, BUYERS[index]]))
  const partnerSpecs = new Map(partners.map((account, index) => [account.id, PARTNERS[index]]))
  const silentBuyer = buyers[3]
  const pausedBuyer = buyers[6]
  const pausedPartner = partners[8]

  const supply = new Map<string, string[]>()
  for (const partner of partners.filter((item) => item.status !== 'invited')) {
    const pool = buyers.filter((buyer) => (buyerSpecs.get(buyer.id)?.weight ?? 0) > 0)
    const count = 2 + Math.floor(random() * 3)
    const chosen = [...pool].sort(() => random() - 0.5).slice(0, count)
    supply.set(partner.id, chosen.map((buyer) => buyer.id))
  }
  const active = partners.filter((partner) => partner.status !== 'invited')
  for (const buyer of buyers) {
    if ((buyerSpecs.get(buyer.id)?.weight ?? 0) === 0) continue
    if ([...supply.values()].some((ids) => ids.includes(buyer.id))) continue
    const partner = pick(random, active)
    supply.set(partner.id, [...(supply.get(partner.id) ?? []), buyer.id])
  }
  for (const [partnerId, buyerIds] of supply) {
    const partner = partners.find((item) => item.id === partnerId)
    for (const buyer of buyers.filter((item) => buyerIds.includes(item.id))) {
      for (const country of partner?.countries ?? []) {
        if (!buyer.countries.includes(country)) buyer.countries.push(country)
      }
    }
  }

  const days: DemoDay[] = []
  const buyerDays = new Map<string, DemoDay>()
  const HISTORY = 60

  const buyerDay = (buyerId: string, day: number): DemoDay => {
    const key = `${buyerId}:${day}`
    let row = buyerDays.get(key)
    if (!row) {
      row = { accountId: buyerId, day, leads: 0, sold: 0, cpl: 0, cpa: 0, approved: 0, rejected: 0, waiting: 0, moneyCents: 0, feeCents: 0 }
      buyerDays.set(key, row)
    }
    return row
  }

  for (const partner of partners) {
    const spec = partnerSpecs.get(partner.id)
    if (!spec || spec.base === 0) continue
    const markup = partner.markupPercent ?? DEFAULT_MARKUP
    const sources = supply.get(partner.id) ?? []
    const weights = sources.map((id) => buyerSpecs.get(id)?.weight ?? 1)
    const weightSum = weights.reduce((sum, value) => sum + value, 0) || 1
    const age = Math.floor((today - partner.createdAt) / DAY)
    for (let back = Math.min(HISTORY, age); back >= 0; back -= 1) {
      const day = today - back * DAY
      const partial = back === 0 ? Math.min(1, (now - today) / DAY + 0.05) : 1
      const paused = partner.id === pausedPartner.id && back < 4
      const growth = 0.75 + 0.25 * (1 - back / HISTORY)
      const bought = paused ? 0 : Math.round(spec.base * growth * seasonal(day, random) * partial)
      const cpa = Math.round(bought * spec.cpa)
      const cpl = bought - cpa
      const settled = Math.min(1, back / 5)
      const approved = Math.round(cpa * settled * spec.apr)
      const rejectedCpa = Math.round(cpa * settled * (1 - spec.apr))
      const rejectedCpl = Math.round(cpl * between(random, 0.02, 0.07))
      const waiting = cpa - approved - rejectedCpa
      const priceCents = Math.round(spec.price * between(random, 0.94, 1.06))
      const moneyCents = bought * priceCents
      const feeCents = Math.round((moneyCents * markup) / 100)
      days.push({ accountId: partner.id, day, leads: bought, sold: bought, cpl, cpa, approved, rejected: rejectedCpa + rejectedCpl, waiting, moneyCents, feeCents })

      sources.forEach((buyerId, index) => {
        const share = weights[index] / weightSum
        const row = buyerDay(buyerId, day)
        const soldShare = bought * share
        const cplShare = cpl * share
        const approvedShare = approved * share
        row.sold += soldShare
        row.cpl += cplShare
        row.cpa += cpa * share
        row.approved += approvedShare
        row.rejected += (rejectedCpa + rejectedCpl) * share
        row.waiting += waiting * share
        row.moneyCents += Math.max(0, (cplShare - rejectedCpl * share) + approvedShare) * priceCents * (1 - markup / 100)
        row.feeCents += feeCents * share
      })
    }
  }

  for (const row of buyerDays.values()) {
    const spec = buyerSpecs.get(row.accountId)
    const silent = row.accountId === silentBuyer.id && row.day > today - 2 * DAY
    const paused = row.accountId === pausedBuyer.id && row.day > today - 3 * DAY
    if (silent || paused) continue
    const sold = Math.round(row.sold)
    const unsold = Math.round(sold * (spec?.unsold ?? 0.3) * between(random, 0.8, 1.2))
    days.push({
      accountId: row.accountId,
      day: row.day,
      leads: sold + unsold,
      sold,
      cpl: Math.round(row.cpl),
      cpa: Math.round(row.cpa),
      approved: Math.round(row.approved),
      rejected: Math.round(row.rejected),
      waiting: Math.round(row.waiting),
      moneyCents: Math.round(row.moneyCents),
      feeCents: Math.round(row.feeCents),
    })
  }
  days.sort((left, right) => left.day - right.day)

  for (const buyer of buyers) {
    if (!buyer.api) continue
    const own = days.filter((day) => day.accountId === buyer.id && day.leads > 0)
    const last = own.at(-1)
    if (!last) continue
    const lastDayEnd = last.day === today ? now : last.day + DAY - 1
    buyer.api.lastLeadAt = lastDayEnd - Math.floor(between(random, 3, 90)) * 60_000
  }

  const ledger: DemoLedgerEntry[] = []
  const stamps = (day: number, count: number): number[] => {
    const until = day === today ? now - 60_000 : day + DAY
    const start = day + Math.min(7 * HOUR, (until - day) / 3)
    return Array.from({ length: count }, () => Math.floor(between(random, start, Math.max(start + 1, until)))).sort((a, b) => a - b)
  }
  for (const day of days) {
    if (day.day < today - 30 * DAY || day.moneyCents === 0) continue
    const account = accounts.find((item) => item.id === day.accountId)
    if (!account) continue
    const batches = Math.max(1, Math.min(4, Math.round(day.sold / 25)))
    const times = stamps(day.day, batches)
    let leadsLeft = account.role === 'partner' ? day.sold : day.cpl + day.approved
    let moneyLeft = day.moneyCents
    let feeLeft = day.feeCents
    times.forEach((at, index) => {
      const last = index === times.length - 1
      const leads = last ? leadsLeft : Math.round(leadsLeft / (times.length - index))
      const money = last ? moneyLeft : Math.round(moneyLeft / (times.length - index))
      const fee = last ? feeLeft : Math.round(feeLeft / (times.length - index))
      leadsLeft -= leads
      moneyLeft -= money
      feeLeft -= fee
      ledger.push({
        id: uuid(random),
        at,
        accountId: account.id,
        type: account.role === 'partner' ? 'charge' : 'buyer_credit',
        amountCents: account.role === 'partner' ? -money : money,
        balanceAfterCents: 0,
        feeCents: fee,
        leads,
        reference: account.role === 'partner' ? `${leads} leads delivered` : `${leads} leads paid`,
        note: '',
        by: 'System',
      })
    })
  }

  const adjusted = partners[1]
  ledger.push({ id: uuid(random), at: now - 9 * DAY - 3 * HOUR, accountId: adjusted.id, type: 'adjustment', amountCents: 25000, balanceAfterCents: 0, feeCents: 0, leads: 0, reference: 'Refund for 5 duplicate leads', note: 'Leads LD-4F1A2 … LD-9C0B7 were duplicates', by: ADMIN })
  ledger.sort((left, right) => left.at - right.at)

  const draining = new Set([partners[7].id, partners[4].id])
  const settled: DemoLedgerEntry[] = []
  for (const account of accounts) {
    const own = ledger.filter((entry) => entry.accountId === account.id)
    const daily = averageDaily(days, account.id, now) || 1
    let balance = account.role === 'partner' ? Math.round((daily * between(random, 2, 4)) / 10000) * 10000 : 0
    let payoutAfter = 0
    let lastAt = (own[0]?.at ?? now) - DAY
    for (const entry of own) {
      if (account.role === 'partner' && entry.amountCents < 0 && balance + entry.amountCents < daily) {
        const drain = draining.has(account.id) && entry.at > now - 2.5 * DAY
        if (!drain || balance + entry.amountCents < 0) {
          const amount = drain
            ? Math.ceil((-entry.amountCents - balance + daily * (account.id === partners[7].id ? 0.3 : 1.5)) / 10000) * 10000
            : Math.round((daily * between(random, 4, 8)) / 10000) * 10000
          const at = Math.max(entry.at - Math.floor(between(random, 1, 6) * HOUR), lastAt + 60_000)
          balance += amount
          settled.push({ id: uuid(random), at, accountId: account.id, type: 'deposit', amountCents: amount, balanceAfterCents: balance, feeCents: 0, leads: 0, reference: `USDT TRC20 ${hash(random).slice(0, 14)}…`, note: 'Top-up credited', by: ADMIN })
        }
      }
      balance += entry.amountCents
      entry.balanceAfterCents = balance
      settled.push(entry)
      lastAt = entry.at
      if (account.role === 'buyer' && entry.at > payoutAfter && balance > daily * between(random, 5, 9) && entry.at < now - DAY) {
        const amount = Math.round((balance * between(random, 0.7, 0.9)) / 10000) * 10000
        const at = entry.at + Math.floor(between(random, 2, 20) * HOUR)
        balance -= amount
        settled.push({ id: uuid(random), at, accountId: account.id, type: 'withdrawal', amountCents: -amount, balanceAfterCents: balance, feeCents: 0, leads: 0, reference: `USDT ERC20 ${hash(random).slice(0, 14)}…`, note: 'Withdrawal paid', by: ADMIN })
        payoutAfter = at + DAY
        lastAt = at
      }
    }
    account.balanceCents = balance
  }
  ledger.length = 0
  ledger.push(...settled)
  for (const account of partners.filter((item) => draining.has(item.id))) {
    const own = ledger.filter((entry) => entry.accountId === account.id).sort((left, right) => left.at - right.at)
    const daily = averageDaily(days, account.id, now) || 1
    const lastDeposit = [...own].reverse().find((entry) => entry.type === 'deposit')
    if (!lastDeposit) continue
    const after = own.filter((entry) => entry.at >= lastDeposit.at)
    const lowest = Math.min(...after.map((entry) => entry.balanceAfterCents))
    const wanted = daily * (account.id === partners[7].id ? 0.3 : 1.5)
    const final = own.at(-1)?.balanceAfterCents ?? 0
    const shift = Math.floor(Math.min(final - wanted, lowest - 500, lastDeposit.amountCents - 10000) / 100) * 100
    if (shift > 0) lastDeposit.amountCents -= shift
  }
  for (const account of accounts) {
    let balance = 0
    const own = ledger.filter((entry) => entry.accountId === account.id).sort((left, right) => left.at - right.at)
    const first = own[0]
    if (first) balance = first.balanceAfterCents - first.amountCents
    for (const entry of own) {
      balance += entry.amountCents
      entry.balanceAfterCents = balance
    }
    account.balanceCents = balance
  }
  buyers[0].heldCents = 450000

  const deliveries: DemoDelivery[] = []
  const failingPartner = partners.find((partner) => partner.crm?.state === 'failing')
  for (const partner of partners) {
    if (!partner.crm) continue
    const sources = supply.get(partner.id) ?? []
    const spec = partnerSpecs.get(partner.id)
    const recent = days.filter((day) => day.accountId === partner.id && day.day >= startOfDay(now - 3 * DAY))
    for (const day of recent) {
      const sample = Math.max(1, Math.round(day.sold / 6))
      for (const at of stamps(day.day, sample)) {
        const failingNow = partner.id === failingPartner?.id && at > now - 20 * HOUR
        const roll = random()
        const status: DeliveryStatus = failingNow
          ? (roll < 0.55 ? 'failed' : roll < 0.62 ? 'retrying' : 'delivered')
          : (roll < 0.9 ? 'delivered' : roll < 0.95 ? 'duplicate' : roll < 0.985 ? 'failed' : 'retrying')
        const country = pick(random, partner.countries)
        const model: Model = random() < (spec?.cpa ?? 0.3) ? 'CPA' : 'CPL'
        const httpStatus = status === 'delivered' ? 200 : status === 'duplicate' ? 409 : failingNow ? 502 : pick(random, [500, 503, 504, 422])
        const durationMs = Math.round(status === 'failed' && httpStatus === 504 ? 30000 : between(random, 180, failingNow ? 4200 : 1400))
        const error = status === 'delivered' ? null
          : status === 'duplicate' ? 'Lead already exists in the partner CRM'
            : httpStatus === 502 ? 'Bad Gateway: CRM did not answer'
              : httpStatus === 504 ? 'Timeout after 30 s'
                : httpStatus === 422 ? 'CRM rejected the phone number format'
                  : 'Internal Server Error in the partner CRM'
        const attemptsCount = status === 'delivered' ? (random() < 0.06 ? 2 : 1) : status === 'retrying' ? 2 : status === 'failed' ? 3 : 1
        const attempts: DemoAttempt[] = Array.from({ length: attemptsCount }, (_, index) => {
          const lastAttempt = index === attemptsCount - 1
          return {
            at: Math.min(now, at + index * 5 * 60_000),
            status: lastAttempt ? httpStatus : 502,
            durationMs: lastAttempt ? durationMs : Math.round(between(random, 800, 3000)),
            error: lastAttempt ? error : 'Bad Gateway: CRM did not answer',
          }
        })
        const leadId = uuid(random)
        const first = pick(random, ['Lukas', 'Giulia', 'Marta', 'Jonas', 'Chloé', 'Liam', 'Sofia', 'Noah', 'Emma', 'Oskar'])
        const last = pick(random, ['Weber', 'Rossi', 'García', 'Novak', 'Martin', 'Smith', 'Jansen', 'Berg', 'Silva', 'Keller'])
        const body = JSON.stringify({
          first_name: first,
          last_name: last,
          email: `${first.toLowerCase()}.${last.toLowerCase()}@mail.example`,
          phone: '+•• ••• ••• ••42',
          country,
          funnel: partner.verticals[0]?.toLowerCase() ?? 'crypto',
          sub_id: leadId.slice(0, 8),
        }, null, 2)
        deliveries.push({
          id: uuid(random),
          at,
          leadId,
          partnerId: partner.id,
          buyerId: pick(random, sources.length ? sources : buyers.map((buyer) => buyer.id)),
          country,
          vertical: partner.verticals[0] ?? 'Crypto',
          model,
          adapter: partner.crm.adapter,
          status,
          durationMs,
          attempts,
          request: {
            method: 'POST',
            url: partner.crm.endpoint,
            headers: { 'Content-Type': 'application/json', Authorization: 'Bearer ••••••••' },
            body,
          },
          response: {
            status: httpStatus,
            body: status === 'delivered'
              ? JSON.stringify({ success: true, lead_id: String(100000 + Math.floor(random() * 899999)) }, null, 2)
              : status === 'duplicate'
                ? JSON.stringify({ success: false, error: 'duplicate', message: 'Email already registered' }, null, 2)
                : httpStatus === 422
                  ? JSON.stringify({ success: false, errors: { phone: ['Invalid format'] } }, null, 2)
                  : '<html><body><h1>502 Bad Gateway</h1></body></html>',
          },
          error,
          crmLeadId: status === 'delivered' ? String(100000 + Math.floor(random() * 899999)) : null,
        })
      }
    }
  }
  deliveries.sort((left, right) => right.at - left.at)

  const stock: DemoStockLot[] = []
  for (const buyer of buyers) {
    if (buyer.status === 'invited') continue
    for (const country of buyer.countries.slice(0, 3)) {
      const vertical = buyer.verticals[0] ?? 'Crypto'
      for (const model of ['CPL', 'CPA'] as Model[]) {
        if (random() < 0.35) continue
        const count = Math.floor(between(random, 4, model === 'CPL' ? 140 : 60))
        const addedAt = Array.from({ length: count }, () => now - 10 * 60_000 - Math.floor(Math.pow(random(), 1.3) * (SHELF_HORIZON_MINUTES - 20) * 60_000)).sort((a, b) => b - a)
        const basePriceCents = Math.round(between(random, 3200, 7200) / 100) * 100
        stock.push({
          id: uuid(random),
          vertical,
          country,
          model,
          buyerId: buyer.id,
          addedAt,
          basePriceCents,
          priceCents: Math.round((basePriceCents * between(random, 0.5, 0.75)) / 100) * 100,
          onSale: random() > 0.1,
          soldFromStock: Math.floor(between(random, 0, count * 0.6)),
        })
      }
    }
  }

  const activity: DemoActivity[] = []
  const ip = (): string => `${Math.floor(between(random, 31, 212))}.${Math.floor(random() * 255)}.${Math.floor(random() * 255)}.${Math.floor(random() * 255)}`
  const accountTarget = (account: DemoAccount): DemoTarget => ({ kind: 'account', id: account.id, label: account.name, path: accountPath(account) })
  const push = (entry: Omit<DemoActivity, 'id'>): void => {
    activity.push({ id: uuid(random), ...entry })
  }
  for (const entry of ledger) {
    if (entry.type !== 'deposit' && entry.type !== 'withdrawal' && entry.type !== 'adjustment') continue
    const account = accounts.find((item) => item.id === entry.accountId)
    if (!account) continue
    const amount = (Math.abs(entry.amountCents) / 100).toLocaleString('en-US', { style: 'currency', currency: 'USD' })
    const text = entry.type === 'deposit'
      ? `Credited a ${amount} top-up`
      : entry.type === 'withdrawal'
        ? `Marked a ${amount} withdrawal as paid`
        : `Adjusted the balance by +${amount}: ${entry.reference}`
    push({ at: entry.at + 60_000, actor: ADMIN, actorKind: 'admin', asAccount: null, category: 'money', text, target: accountTarget(account), changes: [], ip: '185.22.14.7' })
  }
  push({ at: now - 12 * DAY, actor: ADMIN, actorKind: 'admin', asAccount: null, category: 'settings', text: 'Changed the platform fee', target: { kind: 'setting', id: 'markup', label: 'Platform fee', path: '/settings' }, changes: [{ field: 'Platform fee', from: '12%', to: '10%' }], ip: '185.22.14.7' })
  push({ at: now - 6 * DAY - 4 * HOUR, actor: ADMIN, actorKind: 'admin', asAccount: null, category: 'settings', text: 'Changed the stock zones', target: { kind: 'setting', id: 'shelf', label: 'Stock zones', path: '/settings' }, changes: [{ field: 'Aged discount', from: '25%', to: '30%' }, { field: 'Expired from', from: '8 h', to: '6 h' }], ip: '185.22.14.7' })
  push({ at: now - 3 * DAY - 2 * HOUR, actor: ADMIN, actorKind: 'admin', asAccount: null, category: 'accounts', text: 'Set a custom platform fee', target: accountTarget(partners[0]), changes: [{ field: 'Platform fee', from: 'Default (10%)', to: '8%' }], ip: '185.22.14.7' })
  push({ at: now - 4 * DAY, actor: ADMIN, actorKind: 'admin', asAccount: null, category: 'accounts', text: 'Paused buying for the account', target: accountTarget(pausedPartner), changes: [{ field: 'Status', from: 'Active', to: 'Paused' }], ip: '185.22.14.7' })
  push({ at: now - 3 * DAY + 2 * HOUR, actor: ADMIN, actorKind: 'admin', asAccount: null, category: 'accounts', text: 'Paused lead intake for the account', target: accountTarget(pausedBuyer), changes: [{ field: 'Status', from: 'Active', to: 'Paused' }], ip: '185.22.14.7' })
  for (const account of accounts.filter((item) => item.status === 'invited')) {
    push({ at: account.createdAt + 2 * HOUR, actor: ADMIN, actorKind: 'admin', asAccount: null, category: 'accounts', text: `Invited ${account.email} as a ${account.role}`, target: accountTarget(account), changes: [], ip: '185.22.14.7' })
  }
  for (let index = 0; index < 6; index += 1) {
    const account = pick(random, accounts.filter((item) => item.status === 'active'))
    push({ at: now - Math.floor(between(random, 0.3, 20) * DAY), actor: ADMIN, actorKind: 'admin', asAccount: account.email, category: 'security', text: `Signed in as ${account.email}`, target: accountTarget(account), changes: [], ip: '185.22.14.7' })
  }
  for (const account of accounts.filter((item) => item.status !== 'invited')) {
    const member = account.members[1]
    if (member) {
      push({ at: Math.max(account.createdAt + DAY, now - Math.floor(between(random, 1, 25) * DAY)), actor: account.email, actorKind: account.role, asAccount: null, category: 'accounts', text: `Invited ${member.email} as ${member.role} to ${member.team}`, target: accountTarget(account), changes: [], ip: ip() })
    }
    if (account.role === 'buyer' && random() < 0.4) {
      push({ at: now - Math.floor(between(random, 1, 28) * DAY), actor: account.email, actorKind: 'buyer', asAccount: null, category: 'security', text: 'Issued a new API key', target: accountTarget(account), changes: [], ip: ip() })
    }
    if (account.role === 'partner' && random() < 0.6) {
      push({ at: now - Math.floor(between(random, 0.5, 15) * DAY), actor: account.email, actorKind: 'partner', asAccount: null, category: 'marketplace', text: `Opened a day order for ${pick(random, account.countries)}`, target: accountTarget(account), changes: [], ip: ip() })
    }
  }
  if (failingPartner) {
    push({ at: now - 19 * HOUR, actor: 'System', actorKind: 'system', asAccount: null, category: 'integrations', text: 'CRM connection started failing: HTTP 502 on 5 pushes in a row', target: accountTarget(failingPartner), changes: [], ip: null })
  }
  push({ at: now - 2 * DAY - 5 * HOUR, actor: 'System', actorKind: 'system', asAccount: null, category: 'accounts', text: 'Team budget reached 80%: Crypto EU', target: accountTarget(partners[0]), changes: [], ip: null })
  push({ at: now - 1 * DAY - 8 * HOUR, actor: 'System', actorKind: 'system', asAccount: null, category: 'marketplace', text: `${Math.floor(between(random, 30, 90))} unsold leads left stock after 48 h`, target: { kind: 'stock', id: 'stock', label: 'Stock', path: '/warehouse' }, changes: [], ip: null })
  push({ at: now - 5 * DAY, actor: ADMIN, actorKind: 'admin', asAccount: null, category: 'marketplace', text: 'Created a preset', target: { kind: 'preset', id: 'crypto-de', label: 'Crypto DE CPL', path: '/presets' }, changes: [{ field: 'Base price', from: '—', to: '$48.00' }], ip: '185.22.14.7' })
  push({ at: now - 8 * DAY, actor: ADMIN, actorKind: 'admin', asAccount: null, category: 'integrations', text: 'Updated the Leverate adapter', target: { kind: 'setting', id: 'adapter', label: 'Leverate', path: '/adapters' }, changes: [{ field: 'Deposit check', from: 'every 30 min', to: 'every 10 min' }], ip: '185.22.14.7' })
  activity.sort((left, right) => right.at - left.at)

  const managers = MANAGERS.map((manager) => ({ ...manager, roles: [...manager.roles] }))
  const accountManagers = managers.filter((manager) => manager.roles.includes('accounts'))
  const blocked: DemoAccount = {
    ...accountExtras(),
    id: uuid(random),
    role: 'partner',
    name: 'Vortex Capital',
    email: 'owner@vortexcap.example',
    status: 'blocked',
    createdAt: today - 140 * DAY,
    balanceCents: 0,
    heldCents: 0,
    markupPercent: null,
    countries: ['DE', 'AT'],
    verticals: ['Crypto'],
    members: members(random, 'vortexcap.example', false, now),
    notes: 'Blocked for chargebacks on 3 top-ups. Do not onboard again.',
    crm: null,
    api: null,
    trafficSources: [],
  }
  accounts.push(blocked)
  const wallet = (direction: 'in' | 'out', state: DemoWallet['state'], addedAt: number): DemoWallet => ({
    id: uuid(random),
    address: `${direction === 'in' ? 'T' : '0x'}${hash(random).slice(2, direction === 'in' ? 35 : 42)}`,
    network: direction === 'in' ? 'USDT TRC20' : 'USDT ERC20',
    direction,
    state,
    addedAt,
    verifiedBy: state === 'verified' ? pick(random, managers.filter((manager) => manager.roles.includes('money'))).email : null,
  })
  const geoPresets = (account: DemoAccount): string[] => account.countries.length ? account.countries : ['DE']
  for (const account of accounts) {
    account.manager = pick(random, accountManagers).email
    account.invitedBy = account.manager
    account.telegram = `@${account.name.toLowerCase().replace(/[^a-z]+/g, '_').replace(/^_|_$/g, '')}`
    account.ips = [ip(), ...(random() < 0.4 ? [ip()] : [])]
    if (account.status !== 'invited') {
      account.wallets.push(wallet('in', 'verified', account.createdAt + 2 * DAY))
      if (account.role === 'buyer') account.wallets.push(wallet('out', 'verified', account.createdAt + 6 * DAY))
    }
    account.agreements.push({ id: uuid(random), at: account.createdAt + DAY, by: account.manager, text: account.role === 'partner'
      ? `Works ${geoPresets(account).join(', ')}, ${account.verticals.join(' and ')}. Pays CPL, CPA only after a test week.`
      : `Sends ${account.trafficSources.join(' and ') || 'mixed'} traffic for ${geoPresets(account).join(', ')}. Payouts twice a week.` })
    const stalled = account.role === 'buyer' && account.api?.lastLeadAt !== null && account.api?.lastLeadAt !== undefined && now - account.api.lastLeadAt > DAY
    account.stage = account.status === 'invited' ? 'invited' : account.status === 'paused' || stalled ? 'stalled' : account.status === 'blocked' ? 'stalled' : 'active'
    account.stageSince = account.status === 'invited' ? account.createdAt : stalled ? (account.api?.lastLeadAt ?? now) : now - Math.floor(between(random, 3, 40)) * DAY
    if (account.role === 'buyer' && account.status !== 'invited') {
      const presetCr = between(random, 0.06, 0.14)
      for (let index = 0; index < 10; index += 1) {
        const country = pick(random, geoPresets(account))
        const capPerDay = Math.round(between(random, 20, 120) / 5) * 5
        const missRate = account.id === buyers[3].id ? 0.5 : account.id === buyers[1].id ? 0.3 : 0.1
        const delivered = random() < missRate ? Math.round(capPerDay * between(random, 0.3, 0.8)) : Math.round(capPerDay * between(random, 0.92, 1.05))
        const declaredCr = presetCr + between(random, 0, 0.02)
        account.caps.push({
          id: uuid(random), accountId: account.id, vertical: account.verticals[0] ?? 'Crypto', country, model: random() < 0.6 ? 'CPL' : 'CPA', capPerDay,
          priceCents: Math.round(between(random, 3500, 6500) / 100) * 100, presetCr, declaredCr,
          realCr: Math.max(0.01, declaredCr - (account.id === buyers[1].id ? between(random, 0.03, 0.05) : between(random, -0.01, 0.015))),
          requestedAt: now - (index + 2) * DAY - ((buyers.indexOf(account) * 7 + index * 3) % 11) * HOUR - ((buyers.indexOf(account) * 13 + index * 17) % 60) * 60_000, day: today - (index + 1) * DAY, delivered, status: 'approved', decidedBy: account.manager, decisionNote: '',
        })
      }
    }
  }
  const quantum = accounts.find((account) => account.name === 'Quantum Reach')
  if (quantum) {
    quantum.ips = [blocked.ips[0]]
    quantum.wallets.push({ ...blocked.wallets[0], id: uuid(random), addedAt: now - 20 * HOUR, state: 'pending', verifiedBy: null })
    quantum.stage = 'invited'
    quantum.stageSince = now - 44 * HOUR
  }
  partners[6].stage = 'first_order'
  partners[6].stageSince = now - 5 * DAY
  buyers[4].stage = 'first_traffic'
  buyers[4].stageSince = now - 3 * DAY
  accounts.push({
    ...accountExtras(),
    id: uuid(random),
    role: 'partner',
    name: 'Kestrel Brokers',
    email: 'owner@kestrel.example',
    status: 'active',
    createdAt: now - 4 * DAY,
    balanceCents: 1_500_000,
    heldCents: 0,
    markupPercent: null,
    countries: ['FR'],
    verticals: ['Forex'],
    members: members(random, 'kestrel.example', false, now),
    notes: '',
    crm: { adapter: 'Leverate', endpoint: 'https://crm.kestrel.example/api/leads', state: 'connected', lastError: null, checkedAt: now - 30 * 60_000 },
    api: null,
    trafficSources: [],
    stage: 'integration',
    stageSince: now - 2 * DAY,
    manager: accountManagers[1]?.email ?? ADMIN,
    invitedBy: accountManagers[1]?.email ?? ADMIN,
    telegram: '@kestrel_desk',
    ips: [ip()],
    wallets: [wallet('in', 'verified', now - 3 * DAY)],
    agreements: [{ id: uuid(random), at: now - 4 * DAY, by: accountManagers[1]?.email ?? ADMIN, text: 'Test week on FR Forex, CPL only, up to 40 leads a day.' }],
    caps: [],
  })
  const crescent = buyers[4]
  const echo = buyers[7]
  const shared = echo.wallets.find((item) => item.direction === 'out')
  if (shared) crescent.wallets.push({ ...shared, id: uuid(random), addedAt: now - 6 * HOUR, state: 'pending', verifiedBy: null })
  buyers[0].wallets.push(wallet('out', 'pending', now - 3 * HOUR))
  const pendingFor = (account: DemoAccount, capPerDay: number, extraDays: number): DemoCap => {
    const presetCr = between(random, 0.07, 0.12)
    return {
      id: uuid(random), accountId: account.id, vertical: account.verticals[0] ?? 'Crypto', country: pick(random, geoPresets(account)), model: random() < 0.5 ? 'CPL' : 'CPA', capPerDay,
      priceCents: Math.round(between(random, 3800, 6200) / 100) * 100, presetCr, declaredCr: presetCr + 0.01, realCr: null,
      requestedAt: now - Math.floor(between(random, 0.5, 6 + extraDays)) * HOUR, day: null, delivered: null, status: 'pending', decidedBy: null, decisionNote: '',
    }
  }
  for (const [index, account] of [buyers[0], buyers[1], buyers[3], buyers[4], buyers[7]].entries()) {
    account.caps.unshift(pendingFor(account, [80, 150, 60, 40, 100][index], index))
  }
  const newcomer: DemoAccount = {
    ...accountExtras(),
    id: uuid(random),
    role: 'buyer',
    name: 'Zenith Leads',
    email: 'owner@zenithleads.example',
    status: 'active',
    createdAt: now - 26 * HOUR,
    balanceCents: 0,
    heldCents: 0,
    markupPercent: null,
    countries: ['IT', 'ES'],
    verticals: ['Crypto'],
    members: members(random, 'zenithleads.example', false, now),
    notes: '',
    crm: null,
    api: { keyCreatedAt: now - 20 * HOUR, lastLeadAt: now - 2 * HOUR },
    trafficSources: ['Facebook'],
    stage: 'api',
    stageSince: now - 20 * HOUR,
    manager: accountManagers[0]?.email ?? ADMIN,
    invitedBy: accountManagers[0]?.email ?? ADMIN,
    telegram: '@zenith_leads',
    ips: [ip()],
    wallets: [wallet('out', 'pending', now - 18 * HOUR)],
    agreements: [],
    caps: [],
  }
  newcomer.caps.push(pendingFor(newcomer, 200, 0))
  accounts.push(newcomer)

  const prospects: DemoProspect[] = [
    { id: uuid(random), role: 'partner', name: 'Lighthouse Markets', contact: 'ceo@lighthouse.example', telegram: '@lighthouse_fx', stage: 'kyc', stageSince: now - 1 * DAY, manager: accountManagers[0]?.email ?? ADMIN, note: 'Wants DE and AT crypto, up to 300 leads a day.' },
    { id: uuid(random), role: 'partner', name: 'Granite Trade', contact: 'ops@granite.example', telegram: '@granite_ops', stage: 'kyc', stageSince: now - 7 * DAY, manager: accountManagers[1]?.email ?? ADMIN, note: 'Sent the company documents, waiting for the call.' },
    { id: uuid(random), role: 'buyer', name: 'Flux Media', contact: 'team@fluxmedia.example', telegram: '@flux_media', stage: 'kyc', stageSince: now - 3 * DAY, manager: accountManagers[0]?.email ?? ADMIN, note: 'Facebook traffic for IT and ES.' },
    { id: uuid(random), role: 'buyer', name: 'Harbor Push', contact: 'hello@harborpush.example', telegram: '@lumen_ads_alt', stage: 'kyc', stageSince: now - 4 * HOUR, manager: accountManagers[1]?.email ?? ADMIN, note: 'Push traffic, asks for a test cap of 30.' },
  ]
  for (const account of accounts) {
    const moves: DemoStageMove[] = [{ stage: 'kyc', at: account.createdAt - 2 * DAY, by: account.manager, note: '' }]
    if (account.stage !== 'kyc') moves.push({ stage: 'invited', at: account.createdAt, by: account.manager, note: 'Owner account created' })
    if (!['kyc', 'invited'].includes(account.stage)) moves.push({ stage: account.stage, at: account.stageSince, by: 'System', note: '' })
    account.stageHistory = moves
    const source = account.wallets.find((item) => item.direction === 'in')
    const payout = account.wallets.find((item) => item.direction === 'out' && item.state === 'verified')
    for (const entry of ledger) {
      if (entry.accountId !== account.id) continue
      if (entry.type === 'deposit' && source) entry.walletId = source.id
      if (entry.type === 'withdrawal' && payout) entry.walletId = payout.id
    }
  }
  push({ at: now - 20 * HOUR + 5 * 60_000, actor: 'System', actorKind: 'system', asAccount: null, category: 'security', text: 'New payout wallet matches the blocked account Vortex Capital', target: accountTarget(quantum ?? blocked), changes: [], ip: null })
  activity.sort((left, right) => right.at - left.at)

  return {
    now,
    ownDomain: ADMIN.split('@')[1],
    accounts,
    days,
    deliveries,
    ledger: ledger.sort((left, right) => right.at - left.at),
    stock,
    activity,
    prospects,
    checks: [],
    pipelines: { partner: DEFAULT_PIPELINES.partner.map((stage) => ({ ...stage })), buyer: DEFAULT_PIPELINES.buyer.map((stage) => ({ ...stage })) },
    managers,
  }
}
