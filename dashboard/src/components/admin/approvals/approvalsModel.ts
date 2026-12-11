import {
  DAY,
  capFinished,
  capFulfilment,
  overlapPairs,
  riskOf,
  type DeskAccount,
  type DeskCap,
  type DeskCheck,
  type DeskOverlap,
  type DeskRisk,
  type DeskWorld,
} from '@/desk'

export type DecisionKind = 'cap' | 'wallet' | 'check'
export type ApprovalTab = 'caps' | 'wallets' | 'checks' | 'decided'
export type CapSort = 'risk' | 'waiting'

export interface CapRequest {
  cap: DeskCap
  account: DeskAccount
  risk: DeskRisk
  waitingMs: number
}

export interface RiskLine {
  text: string
  good: boolean
}

export interface CheckPair {
  key: string
  left: DeskAccount
  right: DeskAccount
  kinds: DeskOverlap['kind'][]
  blocked: boolean
  fresh: boolean
  newest: number
  check: DeskCheck | null
}

export const KIND_TITLE: Record<DeskOverlap['kind'], string> = {
  wallet: 'same wallet',
  telegram: 'same Telegram',
  ip: 'same IP',
  domain: 'same email domain',
}

export const KIND_ICON: Record<DeskOverlap['kind'], string> = {
  wallet: 'mdi-wallet-outline',
  telegram: 'mdi-send-outline',
  ip: 'mdi-lan',
  domain: 'mdi-at',
}

export function isApprovalTab(value: unknown): value is ApprovalTab {
  return value === 'caps' || value === 'wallets' || value === 'checks' || value === 'decided'
}

export function capRequests(world: DeskWorld, now: number): CapRequest[] {
  const found: CapRequest[] = []
  for (const account of world.accounts) {
    for (const cap of account.caps) {
      if (cap.status === 'pending') found.push({ cap, account, risk: riskOf(world, account, cap), waitingMs: Math.max(0, now - cap.requestedAt) })
    }
  }
  return found
}

export function sortCaps(items: CapRequest[], by: CapSort): CapRequest[] {
  return [...items].sort((left, right) => (by === 'risk' ? right.risk.score - left.risk.score || right.waitingMs - left.waitingMs : right.waitingMs - left.waitingMs))
}

export function riskLabel(level: DeskRisk['level']): string {
  return level === 'high' ? 'High risk' : level === 'medium' ? 'Medium risk' : 'Low risk'
}

const SHARED_NAME: Record<string, string> = { wallet: 'a wallet', telegram: 'a Telegram', ip: 'an IP', domain: 'an email domain' }

function joinKinds(text: string): string {
  const parts = text.split(', ').map((kind) => SHARED_NAME[kind] ?? kind)
  return parts.length > 1 ? `${parts.slice(0, -1).join(', ')} and ${parts[parts.length - 1]}` : parts[0]
}

export function riskLines(risk: DeskRisk): RiskLine[] {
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

export function historyOf(account: DeskAccount): { key: string, fill: number, state: 'full' | 'part' | 'low', title: string }[] {
  return account.caps
    .filter(capFinished)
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

export function realCrOf(account: DeskAccount): number | null {
  const real = account.caps.filter((cap) => cap.status === 'approved' && cap.realCr !== null)
  if (real.length === 0) return null
  return real.reduce((sum, cap) => sum + (cap.realCr ?? 0), 0) / real.length
}

export function percent(value: number): string {
  return `${(value * 100).toFixed(1)}%`
}

export function fulfilmentText(account: DeskAccount): string {
  const { done, total } = capFulfilment(account)
  return total === 0 ? 'No finished caps yet' : `${done} of ${total} caps filled`
}

export function weekStats(world: DeskWorld, now: number): { approved: number, rejected: number } {
  let approved = 0
  let rejected = 0
  for (const item of decidedItems(world)) {
    if (item.kind !== 'cap' || item.at < now - 7 * DAY) continue
    if (item.approved) approved += 1
    else rejected += 1
  }
  return { approved, rejected }
}

export function checkPairs(world: DeskWorld, now: number): CheckPair[] {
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

export function decidedItems(world: DeskWorld): DecidedItem[] {
  const items: DecidedItem[] = []
  for (const account of world.accounts) {
    for (const cap of account.caps) {
      if (cap.status === 'pending' || !cap.decidedBy) continue
      items.push({
        key: `cap:${cap.id}`,
        kind: 'cap',
        id: cap.id,
        title: `${cap.country} ${cap.vertical} ${cap.model}, ${cap.capPerDay} a day`,
        accountId: account.id,
        otherId: null,
        approved: cap.status === 'approved',
        by: cap.decidedBy,
        at: cap.decidedAt ?? cap.requestedAt,
        note: cap.decisionNote,
        undoable: cap.undoable,
      })
    }
    for (const wallet of account.wallets) {
      if (wallet.direction !== 'out' || wallet.state === 'pending') continue
      items.push({
        key: `wallet:${wallet.id}`,
        kind: 'wallet',
        id: wallet.id,
        title: `${wallet.network} payout wallet ${wallet.address.slice(0, 6)}…${wallet.address.slice(-4)}`,
        accountId: account.id,
        otherId: null,
        approved: wallet.state === 'verified',
        by: wallet.verifiedBy ?? '',
        at: wallet.decidedAt ?? wallet.addedAt,
        note: wallet.note,
        undoable: wallet.decidedAt !== null,
      })
    }
  }
  for (const check of world.checks) {
    const [first, second] = check.key.split(':')
    items.push({
      key: `check:${check.key}`,
      kind: 'check',
      id: check.key,
      title: 'Overlap between two companies',
      accountId: first,
      otherId: second ?? null,
      approved: true,
      by: check.by,
      at: check.at,
      note: check.note,
      undoable: true,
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

export function riskRows(risk: DeskRisk): RiskRow[] {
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
