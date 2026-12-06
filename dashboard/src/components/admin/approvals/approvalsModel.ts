import { reactive } from 'vue'
import {
  DAY,
  capFulfilment,
  overlapsOf,
  riskOf,
  type DemoAccount,
  type DemoCap,
  type DemoOverlap,
  type DemoRisk,
  type DemoWorld,
} from '@/adminDemo'

export type ApprovalTab = 'caps' | 'wallets' | 'checks'
export type CapSort = 'risk' | 'waiting'

export interface CapRequest {
  cap: DemoCap
  account: DemoAccount
  risk: DemoRisk
  waitingMs: number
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
  checked: boolean
}

export const checkedPairs = reactive(new Set<string>())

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
  return value === 'caps' || value === 'wallets' || value === 'checks'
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

export function sortCaps(items: CapRequest[], by: CapSort): CapRequest[] {
  return [...items].sort((left, right) => (by === 'risk' ? right.risk.score - left.risk.score || right.waitingMs - left.waitingMs : right.waitingMs - left.waitingMs))
}

export function riskLabel(level: DemoRisk['level']): string {
  return level === 'high' ? 'High risk' : level === 'medium' ? 'Medium risk' : 'Low risk'
}

function joinKinds(text: string): string {
  const parts = text.split(', ')
  return parts.length > 1 ? `${parts.slice(0, -1).join(', ')} and ${parts[parts.length - 1]}` : text
}

export function riskLines(risk: DemoRisk): RiskLine[] {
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

export function fulfilmentText(account: DemoAccount): string {
  const { done, total } = capFulfilment(account)
  return total === 0 ? 'No finished caps yet' : `${done} of ${total} caps filled`
}

export function weekStats(world: DemoWorld, now: number): { approved: number, rejected: number } {
  let approved = 0
  let rejected = 0
  for (const account of world.accounts) {
    for (const cap of account.caps) {
      if (cap.requestedAt < now - 7 * DAY) continue
      if (cap.status === 'approved') approved += 1
      else if (cap.status === 'rejected') rejected += 1
    }
  }
  return { approved, rejected }
}

export function checkPairs(world: DemoWorld, now: number): CheckPair[] {
  const byKey = new Map<string, CheckPair>()
  for (const account of world.accounts) {
    for (const overlap of overlapsOf(world, account)) {
      const other = world.accounts.find((item) => item.id === overlap.otherId)
      if (!other) continue
      const [left, right] = account.createdAt >= other.createdAt ? [account, other] : [other, account]
      const key = [left.id, right.id].sort().join(':')
      const found = byKey.get(key)
      if (found) {
        if (!found.kinds.includes(overlap.kind)) found.kinds.push(overlap.kind)
        continue
      }
      byKey.set(key, {
        key,
        left,
        right,
        kinds: [overlap.kind],
        blocked: left.status === 'blocked' || right.status === 'blocked',
        fresh: left.createdAt > now - 14 * DAY || left.wallets.some((wallet) => wallet.addedAt > now - 3 * DAY),
        newest: Math.max(left.createdAt, ...left.wallets.map((wallet) => wallet.addedAt)),
        checked: checkedPairs.has(key),
      })
    }
  }
  return [...byKey.values()].sort((left, right) => Number(left.checked) - Number(right.checked) || Number(right.blocked) - Number(left.blocked) || Number(right.fresh) - Number(left.fresh) || right.newest - left.newest)
}

export function pairSentence(pair: CheckPair): string {
  const kinds = pair.kinds.map((kind) => KIND_TITLE[kind])
  const text = kinds.length > 1 ? `${kinds.slice(0, -1).join(', ')} and ${kinds[kinds.length - 1]}` : kinds[0]
  return text.charAt(0).toUpperCase() + text.slice(1)
}
