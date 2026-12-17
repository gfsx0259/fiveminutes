import {
  accountPath,
  daysOf,
  overlapsOf,
  riskOf,
  ROLE_PLURAL,
  ROLE_TITLE,
  decisionRate,
  lastLeadAt,
  runwayDays,
  dailySpendCents,
  totalsOf,
  DAY,
  HOUR,
  type AccountRole,
  type AccountStatus,
  type ActivityCategory,
  type CrmState,
  type DeskAccount,
  type DeskMember,
  type DeskOverlap,
  type DeskRisk,
  type DeskTarget,
  type DeskTotals,
  type DeskWorld,
  type LedgerType,
} from '@/desk'
import { stamp } from '@/dates'
import { dollars } from '@/money'
import { SUCCESS_STRONG, YELLOW_STRONG } from '@/palette'

export type ListType = 'all' | AccountRole

export const SHEET_TABS = ['overview', 'money', 'wallets', 'team', 'integration', 'rules', 'settings', 'activity'] as const

export type SheetTab = typeof SHEET_TABS[number]

export type QuickFilter = '' | 'low-balance' | 'crm-failing' | 'silent' | 'active' | 'paused' | 'blocked' | 'invited' | 'stopped' | 'attention' | 'high-risk'

export type AccountAction =
  | 'open'
  | 'sign-in'
  | 'adjust'
  | 'pause'
  | 'resume'
  | 'block'
  | 'unblock'
  | 'copy-id'
  | 'pause-crm'
  | 'resume-crm'
  | 'rotate-key'
  | 'resend-invite'
  | 'resend-failed'
  | 'set-fee'
  | 'team'
  | 'integration'

export type ProblemKey = 'blocked' | 'paused' | 'invited' | 'low-balance' | 'crm-failing' | 'crm-paused' | 'silent' | 'withdrawal' | 'two-factor'
export type ProblemTone = 'danger' | 'warning' | 'info'

export interface ProblemFix {
  label: string
  icon: string
  action?: AccountAction
  to?: string
  href?: string
}

export interface AccountProblem {
  key: ProblemKey
  tone: ProblemTone
  title: string
  text: string
  fixes: ProblemFix[]
}

export interface AccountRow {
  id: string
  account: DeskAccount
  role: AccountRole
  risk: DeskRisk
  stageTitle: string
  stageDays: number
  managerName: string
  name: string
  email: string
  status: AccountStatus
  balanceCents: number
  heldCents: number
  runway: number | null
  dailyCents: number
  totals: DeskTotals
  moneyCents: number
  feeCents: number
  leads: number
  soldRate: number | null
  approvalRate: number | null
  lastLeadAt: number | null
  silentHours: number | null
  crmState: CrmState
  notDelivered: number
  markupPercent: number | null
  problems: AccountProblem[]
  attention: number
}

export interface FactsContext {
  world: DeskWorld
  from: number
  to: number
  now: number
}

export const ROLE_COPY: Record<ListType, {
  title: string
  one: string
  line: string
  invite: string
  icon: string
}> = {
  all: {
    title: 'Companies',
    one: 'company',
    line: 'Every partner and affiliate in one list: stage, manager, money, problems and risk.',
    invite: 'Add company',
    icon: 'mdi-domain',
  },
  partner: {
    title: ROLE_PLURAL.partner,
    one: 'partner',
    line: 'Companies that buy leads: money, orders and CRM health.',
    invite: 'Add company',
    icon: 'mdi-handshake-outline',
  },
  buyer: {
    title: ROLE_PLURAL.buyer,
    one: 'affiliate',
    line: 'Companies that send leads: volume, caps, quality and payouts.',
    invite: 'Add company',
    icon: 'mdi-account-cash-outline',
  },
}

export const TYPE_ITEMS: { title: string, value: string }[] = [
  { title: 'All', value: 'all' },
  { title: ROLE_PLURAL.partner, value: 'partner' },
  { title: ROLE_PLURAL.buyer, value: 'affiliate' },
]

export function typeOfQuery(value: unknown): ListType {
  if (value === 'partner') return 'partner'
  if (value === 'affiliate') return 'buyer'
  return 'all'
}

export function queryOfType(type: ListType): string | null {
  if (type === 'partner') return 'partner'
  if (type === 'buyer') return 'affiliate'
  return null
}

const ROLE_FILTERS: Record<ListType, QuickFilter[]> = {
  all: ['attention', 'low-balance', 'crm-failing', 'silent', 'high-risk', 'active', 'paused', 'blocked', 'invited', 'stopped'],
  partner: ['low-balance', 'crm-failing', 'high-risk', 'active', 'paused', 'blocked', 'invited', 'stopped'],
  buyer: ['silent', 'high-risk', 'active', 'paused', 'blocked', 'invited', 'stopped'],
}

export const QUICK_TITLE: Record<Exclude<QuickFilter, ''>, string> = {
  'low-balance': 'Low balance',
  'crm-failing': 'CRM failing',
  silent: 'Silent over 24 h',
  active: 'Active',
  paused: 'Paused',
  blocked: 'Blocked',
  invited: 'Invited',
  stopped: 'Paused or blocked',
  attention: 'Needs attention',
  'high-risk': 'High risk',
}

export const STATUS_VIEW: Record<AccountStatus, { label: string, tone: string }> = {
  active: { label: 'Active', tone: 'success' },
  paused: { label: 'Paused', tone: 'warning' },
  blocked: { label: 'Blocked', tone: 'error' },
  invited: { label: 'Invited', tone: 'lavender' },
}

export const CRM_VIEW: Record<CrmState, { label: string, short: string, tone: string }> = {
  connected: { label: 'Accepting leads', short: 'Working', tone: 'success' },
  failing: { label: 'Failing', short: 'Failing', tone: 'error' },
  paused: { label: 'Paused by admin', short: 'Paused', tone: 'warning' },
  none: { label: 'Not connected', short: 'Not connected', tone: 'default' },
}

export const LEDGER_VIEW: Record<LedgerType, { label: string, icon: string, color: string }> = {
  charge: { label: 'Leads charged', icon: 'mdi-cart-arrow-down', color: '#5b45e8' },
  buyer_credit: { label: 'Leads paid', icon: 'mdi-cash-plus', color: SUCCESS_STRONG },
  deposit: { label: 'Top-up', icon: 'mdi-arrow-bottom-left', color: SUCCESS_STRONG },
  withdrawal: { label: 'Withdrawal', icon: 'mdi-arrow-top-right', color: '#c42f50' },
  withdrawal_return: { label: 'Withdrawal returned', icon: 'mdi-undo', color: '#345caa' },
  adjustment: { label: 'Adjusted by admin', icon: 'mdi-scale-balance', color: YELLOW_STRONG },
}

export const CATEGORY_ICON: Record<ActivityCategory, string> = {
  money: 'mdi-cash-multiple',
  accounts: 'mdi-account-cog-outline',
  marketplace: 'mdi-storefront-outline',
  settings: 'mdi-cog-outline',
  security: 'mdi-shield-key-outline',
  integrations: 'mdi-lan-connect',
}

const TONE_WEIGHT: Record<ProblemTone, number> = { danger: 100, warning: 10, info: 1 }
const STATUS_ORDER: Record<AccountStatus, number> = { active: 0, paused: 1, invited: 2, blocked: 3 }

export function quickOf(value: unknown, role: ListType): QuickFilter {
  if (typeof value !== 'string') return ''
  return ROLE_FILTERS[role].find((key) => key === value) ?? ''
}

export function statusItems(role: ListType): { title: string, value: QuickFilter }[] {
  return ROLE_FILTERS[role]
    .filter((key) => !['low-balance', 'crm-failing', 'silent', 'attention', 'high-risk'].includes(key))
    .map((key) => ({ title: QUICK_TITLE[key as Exclude<QuickFilter, ''>], value: key }))
}

export function matchesQuick(row: AccountRow, quick: QuickFilter): boolean {
  if (quick === '') return true
  if (quick === 'attention') return row.attention > 0
  if (quick === 'high-risk') return row.risk.level === 'high'
  if (quick === 'low-balance' || quick === 'silent') return row.problems.some((problem) => problem.key === quick)
  if (quick === 'crm-failing') return row.crmState === 'failing'
  if (quick === 'stopped') return row.status === 'paused' || row.status === 'blocked'
  return row.status === quick
}

export function accountTarget(account: DeskAccount): DeskTarget {
  return { kind: 'account', id: account.id, label: account.name, path: accountPath(account) }
}

export function ownerOf(account: DeskAccount): DeskMember | null {
  return account.members.find((member) => member.role === 'Owner') ?? null
}

export function initialsOf(name: string): string {
  const words = name.trim().split(/\s+/).filter(Boolean)
  return words.slice(0, 2).map((word) => word.charAt(0).toUpperCase()).join('') || '?'
}

export function dayDate(at: number): string {
  return new Date(at).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
}

export function ago(at: number | null, now: number): string {
  if (at === null) return 'Never'
  const diff = Math.max(0, now - at)
  if (diff < 60_000) return 'Just now'
  if (diff < HOUR) return `${Math.floor(diff / 60_000)} min ago`
  if (diff < 2 * DAY) return `${Math.floor(diff / HOUR)} h ago`
  if (diff < 60 * DAY) return `${Math.floor(diff / DAY)} days ago`
  return `on ${dayDate(at)}`
}

export function since(at: number | null, now: number): string {
  const text = ago(at, now)
  return text.charAt(0).toLowerCase() + text.slice(1)
}

export function when(at: number | null, now: number): string {
  if (at === null) return 'Never'
  return now - at < 7 * DAY ? ago(at, now) : stamp(at, now)
}

export function hoursText(hours: number): string {
  if (hours < 72) return `${hours} h`
  return `${Math.floor(hours / 24)} days`
}

export function runwayText(runway: number | null, left = true): string {
  if (runway === null) return ''
  if (runway <= 0) return 'Empty'
  if (runway < 1) return `≈ ${Math.max(1, Math.round(runway * 24))} h${left ? ' left' : ''}`
  if (runway > 60) return '60+ days'
  if (runway < 10) return `≈ ${runway.toFixed(1)} days`
  return `≈ ${Math.round(runway)} days`
}

export function runwayTone(runway: number | null): 'danger' | 'warning' | 'calm' {
  if (runway === null) return 'calm'
  if (runway < 1) return 'danger'
  if (runway < 3) return 'warning'
  return 'calm'
}

export function rateText(rate: number | null): string {
  return rate === null ? '—' : `${Math.round(rate * 100)}%`
}

export function count(value: number): string {
  return Math.round(value).toLocaleString('en-US')
}

export function feeText(markup: number | null): string {
  return markup === null ? 'Default' : `${markup}%`
}

export function lastLeadOf(world: DeskWorld, account: DeskAccount): number | null {
  const fromDeliveries = lastLeadAt(world, account)
  if (fromDeliveries !== null) return fromDeliveries
  const lastDay = world.days.filter((day) => day.accountId === account.id && day.leads > 0).at(-1)
  return lastDay ? Math.min(world.now, lastDay.day + DAY - HOUR) : null
}

export function notDeliveredIds(world: DeskWorld, accountId: string, now: number): string[] {
  return world.deliveries
    .filter((delivery) => delivery.partnerId === accountId && delivery.at > now - DAY && (delivery.status === 'failed' || delivery.status === 'retrying'))
    .map((delivery) => delivery.id)
}

function mailto(account: DeskAccount): string {
  return `mailto:${account.email}`
}

export function statusNote(world: DeskWorld, account: DeskAccount, now: number): string {
  const label = account.status === 'blocked' ? 'Blocked' : 'Paused'
  const entry = world.activity
    .filter((item) => item.target?.id === account.id && item.changes.some((change) => change.field === 'Status' && change.to === label))
    .sort((left, right) => right.at - left.at)[0]
  if (!entry) return ''
  const reason = entry.text.includes(': ') ? entry.text.slice(entry.text.indexOf(': ') + 2) : ''
  return ` ${label} ${since(entry.at, now)} by ${entry.actor}${reason ? `: “${reason}”` : ''}.`
}

function stateProblem(world: DeskWorld, account: DeskAccount, now: number): AccountProblem | null {
  const partner = account.role === 'partner'
  if (account.status === 'blocked') {
    return {
      key: 'blocked',
      tone: 'danger',
      title: 'The account is blocked',
      text: `${partner ? 'Nobody on the team can sign in, open orders are stopped and no leads are delivered.' : 'Nobody on the team can sign in and the API rejects their leads.'}${statusNote(world, account, now)}`,
      fixes: [{ action: 'unblock', label: 'Unblock', icon: 'mdi-lock-open-variant-outline' }],
    }
  }
  if (account.status === 'paused') {
    return {
      key: 'paused',
      tone: 'warning',
      title: partner ? 'Buying is paused' : 'Lead intake is paused',
      text: `${partner ? 'Open orders take no leads until you resume. The team can still sign in and top up.' : 'The API rejects new leads from this affiliate until you resume. They can still sign in and withdraw.'}${statusNote(world, account, now)}`,
      fixes: [{ action: 'resume', label: 'Resume', icon: 'mdi-play-circle-outline' }],
    }
  }
  if (account.status === 'invited') {
    return {
      key: 'invited',
      tone: 'info',
      title: 'Invitation not accepted yet',
      text: `Sent to ${account.email} ${since(account.createdAt, now)}. The account starts working once the owner sets a password.`,
      fixes: [{ action: 'resend-invite', label: 'Resend invitation', icon: 'mdi-email-fast-outline' }],
    }
  }
  return null
}

export function problemsOf(ctx: FactsContext, account: DeskAccount): AccountProblem[] {
  const list: AccountProblem[] = []
  const state = stateProblem(ctx.world, account, ctx.now)
  if (state) list.push(state)
  const partner = account.role === 'partner'

  if (partner && account.status === 'active') {
    const runway = runwayDays(ctx.world, account)
    const daily = dailySpendCents(ctx.world, account.id)
    if (runway !== null && runway < 1) {
      const hours = Math.round(runway * 24)
      list.push({
        key: 'low-balance',
        tone: 'danger',
        title: account.balanceCents <= 0 ? 'The balance is empty' : hours < 1 ? 'The balance runs out within the hour' : `The balance runs out in ≈ ${hours} h`,
        text: `${dollars(account.balanceCents / 100)} left at about ${dollars(daily / 100)} a day (7\u2011day average). Open orders stop taking leads at zero.`,
        fixes: [
          { to: '/balances', label: 'Top-ups waiting', icon: 'mdi-tray-arrow-down' },
          { action: 'adjust', label: 'Adjust balance', icon: 'mdi-scale-balance' },
          { href: mailto(account), label: 'Email owner', icon: 'mdi-email-outline' },
        ],
      })
    }
  }

  if (partner && account.crm && account.status !== 'invited') {
    const missed = notDeliveredIds(ctx.world, account.id, ctx.now).length
    if (account.crm.state === 'failing') {
      list.push({
        key: 'crm-failing',
        tone: 'danger',
        title: 'The CRM is not accepting leads',
        text: `${account.crm.lastError ?? 'The CRM answers with errors'}. ${count(missed)} ${missed === 1 ? 'lead was' : 'leads were'} not delivered in 24 h, last check ${since(account.crm.checkedAt, ctx.now)}.`,
        fixes: [
          { to: `/deliveries?status=failed&partner=${account.id}`, label: 'Failed deliveries', icon: 'mdi-truck-alert-outline' },
          ...(missed > 0 ? [{ action: 'resend-failed' as const, label: `Resend ${count(missed)}`, icon: 'mdi-send-outline' }] : []),
          { action: 'pause-crm', label: 'Pause deliveries', icon: 'mdi-pause' },
        ],
      })
    } else if (account.crm.state === 'paused') {
      list.push({
        key: 'crm-paused',
        tone: 'warning',
        title: 'Deliveries to the CRM are paused',
        text: 'New leads stay in the partner’s lead list and are not sent to their CRM until you resume.',
        fixes: [
          { action: 'resume-crm', label: 'Resume deliveries', icon: 'mdi-play' },
          { to: `/deliveries?partner=${account.id}`, label: 'Deliveries', icon: 'mdi-truck-outline' },
        ],
      })
    }
  }

  if (!partner && account.status === 'active') {
    const last = lastLeadOf(ctx.world, account)
    const silent = last === null ? null : Math.floor((ctx.now - last) / HOUR)
    if (last === null || (silent !== null && silent >= 24)) {
      const before = last === null ? null : totalsOf(daysOf(ctx.world, last - 7 * DAY, last, account.id)).leads / 7
      list.push({
        key: 'silent',
        tone: 'warning',
        title: silent === null ? 'No leads yet' : `No leads for ${hoursText(silent)}`,
        text: last === null
          ? 'The account is active but has not sent a single lead.'
          : `The account is active, but the last lead came ${stamp(last)}.${before ? ` Before that it sent about ${count(before)} a day.` : ''}`,
        fixes: [
          { action: 'integration', label: 'API key', icon: 'mdi-key-outline' },
          { action: 'sign-in', label: 'Sign in as', icon: 'mdi-login-variant' },
          { href: mailto(account), label: 'Email owner', icon: 'mdi-email-outline' },
        ],
      })
    }
  }

  if (!partner && account.heldCents > 0) {
    list.push({
      key: 'withdrawal',
      tone: 'info',
      title: `${dollars(account.heldCents / 100)} waiting to be paid out`,
      text: 'The affiliate asked for a withdrawal. The money is held until you mark it paid or reject it.',
      fixes: [{ to: '/balances', label: 'Open Balances', icon: 'mdi-scale-balance' }],
    })
  }

  const owner = ownerOf(account)
  if (owner && !owner.twoFactor && account.status !== 'invited') {
    list.push({
      key: 'two-factor',
      tone: 'info',
      title: 'The owner signs in without two-factor',
      text: `${owner.email} can sign in with a password alone. Ask them to turn on two-factor sign-in in their profile.`,
      fixes: [
        { action: 'team', label: 'Team', icon: 'mdi-account-group-outline' },
        { href: mailto(account), label: 'Email owner', icon: 'mdi-email-outline' },
      ],
    })
  }
  return list
}

export function rowOf(ctx: FactsContext, account: DeskAccount): AccountRow {
  const totals = totalsOf(daysOf(ctx.world, ctx.from, ctx.to, account.id))
  const partner = account.role === 'partner'
  const last = lastLeadOf(ctx.world, account)
  const problems = problemsOf(ctx, account)
  const silent = problems.find((problem) => problem.key === 'silent')
  const stage = ctx.world.pipelines[account.role].find((item) => item.id === account.stage)
  const manager = ctx.world.managers.find((item) => item.email === account.manager)
  return {
    id: account.id,
    account,
    role: account.role,
    risk: riskOf(ctx.world, account),
    stageTitle: stage?.title ?? '—',
    stageDays: account.stageSince > 0 ? Math.max(0, Math.floor((ctx.now - account.stageSince) / DAY)) : 0,
    managerName: manager?.name ?? '',
    name: account.name,
    email: account.email,
    status: account.status,
    balanceCents: account.balanceCents,
    heldCents: account.heldCents,
    runway: partner && account.status === 'active' ? runwayDays(ctx.world, account) : null,
    dailyCents: partner ? dailySpendCents(ctx.world, account.id) : 0,
    totals,
    moneyCents: totals.moneyCents,
    feeCents: totals.feeCents,
    leads: totals.leads,
    soldRate: !partner && totals.leads > 0 ? totals.sold / totals.leads : null,
    approvalRate: decisionRate(totals),
    lastLeadAt: last,
    silentHours: silent && last !== null ? Math.floor((ctx.now - last) / HOUR) : null,
    crmState: account.crm?.state ?? 'none',
    notDelivered: partner ? notDeliveredIds(ctx.world, account.id, ctx.now).length : 0,
    markupPercent: account.markupPercent,
    problems,
    attention: problems.reduce((sum, problem) => sum + (problem.key === 'paused' || problem.key === 'blocked' || problem.key === 'invited' ? 0 : TONE_WEIGHT[problem.tone]), 0),
  }
}

export function byAttention(left: AccountRow, right: AccountRow): number {
  return right.attention - left.attention
    || STATUS_ORDER[left.status] - STATUS_ORDER[right.status]
    || right.moneyCents - left.moneyCents
    || left.name.localeCompare(right.name)
}

export function badgesOf(row: AccountRow): { key: string, label: string, tone: string }[] {
  const badges: { key: string, label: string, tone: string }[] = []
  for (const problem of row.problems) {
    if (problem.key === 'low-balance') badges.push({ key: problem.key, label: 'Low balance', tone: 'error' })
    if (problem.key === 'crm-failing') badges.push({ key: problem.key, label: 'CRM failing', tone: 'error' })
    if (problem.key === 'crm-paused') badges.push({ key: problem.key, label: 'CRM paused', tone: 'warning' })
    if (problem.key === 'silent') badges.push({ key: problem.key, label: row.silentHours === null ? 'No leads yet' : `Silent ${hoursText(row.silentHours)}`, tone: 'warning' })
  }
  return badges
}

export function csvOf(role: ListType, rows: AccountRow[], periodTitle: string): string[][] {
  if (role === 'all') {
    return [
      ['Company', 'Type', 'Stage', 'Manager', 'Email', 'Status', 'Problems', 'Balance', `Money (${periodTitle})`, 'Last lead', 'Risk', 'ID'],
      ...rows.map((row) => [
        row.name,
        ROLE_TITLE[row.role],
        row.stageTitle,
        row.managerName,
        row.email,
        STATUS_VIEW[row.status].label,
        badgesOf(row).map((badge) => badge.label).join('; '),
        (row.balanceCents / 100).toFixed(2),
        (row.moneyCents / 100).toFixed(2),
        row.lastLeadAt === null ? '' : stamp(row.lastLeadAt),
        `${row.risk.score}%`,
        row.id,
      ]),
    ]
  }
  if (role === 'partner') {
    return [
      ['Account', 'Email', 'Status', 'Problems', 'Balance', 'Runway', `Spend (${periodTitle})`, 'Leads bought', 'Approval rate', 'CRM', 'CRM state', 'Discount', 'Last lead', 'ID'],
      ...rows.map((row) => [
        row.name,
        row.email,
        STATUS_VIEW[row.status].label,
        badgesOf(row).map((badge) => badge.label).join('; '),
        (row.balanceCents / 100).toFixed(2),
        runwayText(row.runway),
        (row.moneyCents / 100).toFixed(2),
        String(row.leads),
        rateText(row.approvalRate),
        row.account.crm?.adapter ?? '',
        CRM_VIEW[row.crmState].label,
        row.account.discountPercent ? `${row.account.discountPercent}%` : '0%',
        row.lastLeadAt === null ? '' : stamp(row.lastLeadAt),
        row.id,
      ]),
    ]
  }
  return [
    ['Account', 'Email', 'Status', 'Problems', `Leads sent (${periodTitle})`, 'Sold', 'Approval rate', 'Earned', 'Balance', 'Held', 'Last lead', 'Traffic sources', 'ID'],
    ...rows.map((row) => [
      row.name,
      row.email,
      STATUS_VIEW[row.status].label,
      badgesOf(row).map((badge) => badge.label).join('; '),
      String(row.leads),
      rateText(row.soldRate),
      rateText(row.approvalRate),
      (row.moneyCents / 100).toFixed(2),
      (row.balanceCents / 100).toFixed(2),
      (row.heldCents / 100).toFixed(2),
      row.lastLeadAt === null ? '' : stamp(row.lastLeadAt),
      row.account.trafficSources.join(', '),
      row.id,
    ]),
  ]
}

export const RISK_VIEW: Record<DeskRisk['level'], { label: string, color: string, soft: string }> = {
  low: { label: 'Low risk', color: 'var(--success-strong)', soft: 'var(--success-soft)' },
  medium: { label: 'Medium risk', color: 'var(--yellow-strong)', soft: 'var(--yellow-soft)' },
  high: { label: 'High risk', color: '#c42f50', soft: '#fde8ed' },
}

export function overlapSentence(kind: 'wallet' | 'telegram' | 'ip' | 'domain'): string {
  if (kind === 'wallet') return 'Same wallet as'
  if (kind === 'telegram') return 'Same Telegram as'
  if (kind === 'ip') return 'Same IP address as'
  return 'Same email domain as'
}

const FREE_MAIL = ['gmail.com', 'outlook.com', 'yahoo.com', 'icloud.com', 'proton.me', 'hotmail.com', 'mail.com']

export function sharedOverlaps(world: DeskWorld, account: DeskAccount): DeskOverlap[] {
  return overlapsOf(world, account).filter((item) => item.kind !== 'domain' || !FREE_MAIL.includes(item.value))
}

export function uniqueOverlaps(world: DeskWorld, account: DeskAccount): DeskOverlap[] {
  const seen = new Set<string>()
  return sharedOverlaps(world, account).filter((item) => {
    const key = `${item.kind}:${item.value}:${item.otherId}`
    if (seen.has(key)) return false
    seen.add(key)
    return true
  })
}

export function personName(world: DeskWorld, email: string): string {
  if (!email) return 'Nobody'
  return world.managers.find((item) => item.email === email)?.name ?? email
}

export function accountManagers(world: DeskWorld, current: string): { title: string, value: string }[] {
  const list = world.managers.filter((item) => item.roles.includes('accounts') || item.email === current)
  return list.map((item) => ({ title: item.name, value: item.email }))
}
