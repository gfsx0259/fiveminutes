import {
  DAY,
  capFulfilment,
  overlapPairs,
  riskOf,
  type DemoAccount,
  type DemoCap,
  type DemoCheck,
  type DemoOverlap,
  type DemoRisk,
  type DemoWorld,
} from '@/adminDemo'
import { activityAt, journal, journalKey, type DecisionKind } from '@/components/admin/approvals/decisionLog'

export type ApprovalTab = 'caps' | 'wallets' | 'checks' | 'decided'
export type CapSort = 'risk' | 'waiting'

export interface CapRequest {
  cap: DemoCap
  account: DemoAccount
  risk: DemoRisk
  waitingMs: number
}

export interface CapRiskFactor {
  label: string
  detail: string
  points: number
}

export interface CapRisk {
  score: number
  level: 'low' | 'medium' | 'high'
  factors: CapRiskFactor[]
}

export interface CapPastBar {
  id: string
  day: string | null
  volume: number
  supplied: number
  fill: number
}

/** Live Approvals Caps item from GET /approvals/caps. */
export interface CapApprovalItem {
  id: string
  volume: number
  stock: boolean
  serviceOn: string | null
  geo: string
  vertical: string
  trafficSource: string
  paymentModel: string
  priceCents: number
  presetCr: number
  buyerCr: number | null
  buyerSold: number
  buyerApproved: number
  buyerRejected: number
  buyerWaiting: number
  buyerDecided: number
  createdAt: string
  waitingMs: number
  buyer: {
    id: string
    email: string
    createdAt: string
  }
  pastCaps: CapPastBar[]
  fulfilment: { done: number, total: number }
  risk: CapRisk
}

export interface CapApprovalsSummary {
  waiting: number
  averageRisk: number | null
  approvedThisWeek: number
  rejectedThisWeek: number
  oldestWaitingMs: number | null
  highRisk: number
}

export interface RiskLine {
  text: string
  good: boolean
}

export interface CheckPair {
  key: string
  left: DemoAccount
  right: DemoAccount
  kinds: DemoOverlap['kind'][]
  blocked: boolean
  fresh: boolean
  newest: number
  check: DemoCheck | null
}

export const KIND_TITLE: Record<DemoOverlap['kind'], string> = {
  wallet: 'same wallet',
  telegram: 'same Telegram',
  ip: 'same IP',
  domain: 'same email domain',
}

export const KIND_ICON: Record<DemoOverlap['kind'], string> = {
  wallet: 'mdi-wallet-outline',
  telegram: 'mdi-send-outline',
  ip: 'mdi-lan',
  domain: 'mdi-at',
}

export function isApprovalTab(value: unknown): value is ApprovalTab {
  return value === 'caps' || value === 'wallets' || value === 'checks' || value === 'decided'
}

export function capRequests(world: DemoWorld, now: number): CapRequest[] {
  const found: CapRequest[] = []
  for (const account of world.accounts) {
    for (const cap of account.caps) {
      if (cap.status === 'pending') found.push({ cap, account, risk: riskOf(world, account, cap), waitingMs: Math.max(0, now - cap.requestedAt) })
    }
  }
  return found
}

export function sortCaps(items: CapApprovalItem[], by: CapSort): CapApprovalItem[] {
  return [...items].sort((left, right) => (by === 'risk' ? right.risk.score - left.risk.score || right.waitingMs - left.waitingMs : right.waitingMs - left.waitingMs))
}

export function riskLabel(level: CapRisk['level'] | DemoRisk['level']): string {
  return level === 'high' ? 'High risk' : level === 'medium' ? 'Medium risk' : 'Low risk'
}

function joinKinds(text: string): string {
  const parts = text.split(', ')
  return parts.length > 1 ? `${parts.slice(0, -1).join(', ')} and ${parts[parts.length - 1]}` : text
}

export function riskLines(risk: CapRisk | DemoRisk): RiskLine[] {
  return risk.factors.map((factor) => {
    const good = factor.points < 0 || factor.label === 'Delivers caps'
    let text = factor.detail
    if (factor.label === 'Brand new account') text = `Account created ${factor.detail.replace('Created ', '').replace('1 d ago', 'yesterday')}`
    else if (factor.label === 'Young account') text = `Account is only ${factor.detail.replace('With us for ', '')} old`
    else if (factor.label === 'Long history') text = `With us for ${factor.detail.replace('With us for ', '')}`
    else if (factor.label === 'No caps delivered yet') text = 'No finished caps yet to judge by'
    else if (factor.label === 'Real CR below declared') {
      const match = /Declared ([\d.]+%), real ([\d.]+%)/.exec(factor.detail)
      if (match) text = `Real CR ${match[2]} vs declared ${match[1]}`
    } else if (factor.label === 'Matches a blocked account') {
      const match = /^Same (\w+) as (.+)$/.exec(factor.detail)
      if (match) text = `Same ${match[1]} as the blocked ${match[2]}`
    } else if (factor.label === 'Shares data with another account') {
      const match = /^(\d+) match(?:es)?: (.+)$/.exec(factor.detail)
      if (match) text = `Shares ${joinKinds(match[2])} with another company`
    } else if (factor.label === 'New payout wallet') text = 'New payout wallet, not verified yet'
    else if (factor.label === 'Large cap for a young account') text = `Asks for ${factor.detail} on a young account`
    return { text, good }
  })
}

export function historyOf(account: DemoAccount): { key: string, fill: number, state: 'full' | 'part' | 'low', title: string }[] {
  return account.caps
    .filter((cap) => cap.status === 'approved' && cap.delivered !== null && cap.day !== null)
    .sort((left, right) => (left.day ?? 0) - (right.day ?? 0))
    .slice(-10)
    .map((cap) => {
      const delivered = cap.delivered ?? 0
      const ratio = cap.capPerDay > 0 ? delivered / cap.capPerDay : 0
      return {
        key: cap.id,
        fill: Math.max(0.12, Math.min(1, ratio)),
        state: ratio >= 0.9 ? 'full' : ratio >= 0.6 ? 'part' : 'low',
        title: `${delivered} of ${cap.capPerDay} leads`,
      }
    })
}

export function realCrOf(account: DemoAccount): number | null {
  const real = account.caps.filter((cap) => cap.status === 'approved' && cap.realCr !== null)
  if (real.length === 0) return null
  return real.reduce((sum, cap) => sum + (cap.realCr ?? 0), 0) / real.length
}

export function percent(value: number): string {
  return `${(value * 100).toFixed(1)}%`
}

export function percentCr(value: number): string {
  return `${Number.isInteger(value) ? value : value.toFixed(1)}%`
}

export function historyBars(past: CapPastBar[]): { key: string, fill: number, state: 'full' | 'part' | 'low', title: string }[] {
  return past.map((cap) => {
    const ratio = cap.fill
    return {
      key: cap.id,
      fill: Math.max(0.12, Math.min(1, ratio)),
      state: ratio >= 0.9 ? 'full' : ratio >= 0.6 ? 'part' : 'low',
      title: `${cap.supplied} of ${cap.volume} leads`,
    }
  })
}

export function fulfilmentText(fulfilment: { done: number, total: number } | DemoAccount): string {
  const { done, total } = 'caps' in fulfilment ? capFulfilment(fulfilment) : fulfilment
  return total === 0 ? 'No finished caps yet' : `${done} of ${total} caps filled`
}

export function weekStats(world: DemoWorld, now: number): { approved: number, rejected: number } {
  let approved = 0
  let rejected = 0
  for (const item of decidedItems(world)) {
    if (item.kind !== 'cap' || item.at < now - 7 * DAY) continue
    if (item.approved) approved += 1
    else rejected += 1
  }
  return { approved, rejected }
}

export function checkPairs(world: DemoWorld, now: number): CheckPair[] {
  const found: CheckPair[] = []
  for (const pair of overlapPairs(world)) {
    const left = world.accounts.find((item) => item.id === pair.accountId)
    const right = world.accounts.find((item) => item.id === pair.otherId)
    if (!left || !right) continue
    found.push({
      key: pair.key,
      left,
      right,
      kinds: [...new Set(pair.overlaps.map((item) => item.kind))],
      blocked: pair.blocked,
      fresh: left.createdAt > now - 14 * DAY || left.wallets.some((wallet) => wallet.addedAt > now - 3 * DAY),
      newest: Math.max(left.createdAt, ...left.wallets.map((wallet) => wallet.addedAt)),
      check: pair.check,
    })
  }
  return found.sort((first, second) => Number(second.blocked) - Number(first.blocked) || Number(second.fresh) - Number(first.fresh) || second.newest - first.newest || first.key.localeCompare(second.key))
}

export interface DecidedItem {
  key: string
  kind: DecisionKind
  id: string
  title: string
  accountId: string
  otherId: string | null
  approved: boolean
  by: string
  at: number
  note: string
  undoable: boolean
}

const DECIDED_LIMIT = 20

export function decidedItems(world: DemoWorld): DecidedItem[] {
  const items: DecidedItem[] = []
  for (const account of world.accounts) {
    for (const cap of account.caps) {
      if (cap.status === 'pending' || !cap.decidedBy) continue
      const key = journalKey('cap', cap.id)
      const verb = cap.status === 'approved' ? 'Approved a cap request' : 'Rejected a cap request'
      items.push({
        key,
        kind: 'cap',
        id: cap.id,
        title: `${cap.country} ${cap.vertical} ${cap.model}, ${cap.capPerDay} a day`,
        accountId: account.id,
        otherId: null,
        approved: cap.status === 'approved',
        by: cap.decidedBy,
        at: journal.get(key)?.at ?? activityAt(world, account.id, verb)?.at ?? cap.requestedAt,
        note: cap.decisionNote,
        undoable: journal.has(key),
      })
    }
    for (const wallet of account.wallets) {
      if (wallet.direction !== 'out' || wallet.state === 'pending') continue
      const key = journalKey('wallet', wallet.id)
      const entry = activityAt(world, account.id, wallet.state === 'verified' ? 'Verified a payout wallet' : 'Rejected a payout wallet')
      items.push({
        key,
        kind: 'wallet',
        id: wallet.id,
        title: `${wallet.network} payout wallet ${wallet.address.slice(0, 6)}…${wallet.address.slice(-4)}`,
        accountId: account.id,
        otherId: null,
        approved: wallet.state === 'verified',
        by: wallet.verifiedBy ?? journal.get(key)?.by ?? entry?.actor ?? '',
        at: journal.get(key)?.at ?? entry?.at ?? wallet.addedAt,
        note: journal.get(key)?.note ?? '',
        undoable: journal.has(key),
      })
    }
  }
  for (const check of world.checks) {
    const [first, second] = check.key.split(':')
    const key = journalKey('check', check.key)
    items.push({
      key,
      kind: 'check',
      id: check.key,
      title: 'Overlap between two companies',
      accountId: first,
      otherId: second ?? null,
      approved: true,
      by: check.by,
      at: check.at,
      note: check.note,
      undoable: journal.has(key),
    })
  }
  return items.sort((left, right) => right.at - left.at || left.key.localeCompare(right.key)).slice(0, DECIDED_LIMIT)
}

export const RISK_START = 20

export interface RiskRow {
  label: string
  text: string
  tip: string
  points: number
  good: boolean
}

const FACTOR_TIPS: Record<string, string> = {
  'Brand new account': 'Drops to +15 after 3 days and to −10 once the account is 30 days old.',
  'Young account': 'Turns into a bonus of −10 after 30 days.',
  'Long history': 'Accounts older than 30 days get a bonus.',
  'No caps delivered yet': 'Goes away once the first cap is delivered.',
  'Often misses caps': 'Falls as more caps are filled. Under 15% missed gives a bonus.',
  'Delivers caps': 'Stays low while the affiliate fills at least 90% of every cap.',
  'Real CR below declared': 'Grows with the gap, up to +25. Gone when real CR is within 2 points of declared.',
  'Matches a blocked account': 'The strongest signal. Gone only if the shared wallet, IP or Telegram is not shared any more.',
  'Shares data with another account': 'Marking the pair as checked in Approvals does not change the score, only the signal.',
  'New payout wallet': 'Goes away when the wallet is approved in Approvals.',
  'Large cap for a young account': 'A smaller cap removes it. Counted for caps of 150 or more on accounts under 30 days.',
}

export function riskRows(risk: CapRisk | DemoRisk): RiskRow[] {
  const lines = riskLines(risk)
  return risk.factors.map((factor, index) => ({
    label: factor.label,
    text: lines[index]?.text ?? factor.detail,
    tip: FACTOR_TIPS[factor.label] ?? '',
    points: factor.points,
    good: factor.points <= 0,
  }))
}

export function pairSentence(pair: CheckPair): string {
  const kinds = pair.kinds.map((kind) => KIND_TITLE[kind])
  const text = kinds.length > 1 ? `${kinds.slice(0, -1).join(', ')} and ${kinds[kinds.length - 1]}` : kinds[0]
  return text.charAt(0).toUpperCase() + text.slice(1)
}
