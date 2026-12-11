import type { RouteLocationRaw } from 'vue-router'
import {
  ROLE_TITLE,
  pendingApprovals,
  riskOf,
  type DemoAccount,
  type DemoWorld,
} from '@/adminDemo'
import { RISK_VIEW, STATUS_VIEW } from '@/components/admin/accounts/accountFacts'
import { stuckCompanies } from '@/components/admin/shell/adminBadges'
import { shortAddress, sharedAccounts } from '@/components/admin/wallets/walletModel'
import { leadDisplayId, matchesLeadDisplayId } from '@/orderDisplay'
import type { NavPage } from '@/navigation'

export type ChipTone = 'neutral' | 'success' | 'warning' | 'danger' | 'primary'

export interface PaletteChip {
  label: string
  tone: ChipTone
}

export interface PaletteHit {
  key: string
  group: string
  title: string
  note: string
  icon: string
  to: RouteLocationRaw
  words: string
  chips: PaletteChip[]
  score: number
}

export const ADMIN_SUGGESTIONS = ['vortex', '0x', 'LD-', 'approvals']

const GROUP_RANK = ['Actions', 'Companies', 'Prospects', 'Wallets', 'Leads', 'Managers', 'Pages']
const PER_GROUP = 5
const STATUS_CHIP: Record<string, ChipTone> = { success: 'success', warning: 'warning', error: 'danger', lavender: 'primary' }
const RISK_CHIP: Record<'low' | 'medium' | 'high', ChipTone> = { low: 'success', medium: 'warning', high: 'danger' }

export function scoreOf(fields: string[], needle: string): number | null {
  let best: number | null = null
  for (const field of fields) {
    const text = field.toLowerCase()
    const at = text.indexOf(needle)
    if (at === -1) continue
    const score = at === 0 ? 0 : /[\s@._-]/.test(text[at - 1] ?? '') ? 1 : 2
    if (best === null || score < best) best = score
  }
  return best
}

function companyHit(world: DemoWorld, account: DemoAccount, score: number): PaletteHit {
  const stage = world.pipelines[account.role].find((item) => item.id === account.stage)
  const risk = riskOf(world, account)
  const status = STATUS_VIEW[account.status]
  return {
    key: `company:${account.id}`,
    group: 'Companies',
    title: account.name,
    note: [account.email, account.telegram].filter(Boolean).join(' · '),
    icon: account.role === 'partner' ? 'mdi-domain' : 'mdi-bullhorn-outline',
    to: { path: '/companies', query: { account: account.id } },
    words: '',
    chips: [
      { label: ROLE_TITLE[account.role], tone: 'neutral' },
      { label: stage?.title ?? account.stage, tone: 'primary' },
      { label: status.label, tone: STATUS_CHIP[status.tone] ?? 'neutral' },
      { label: RISK_VIEW[risk.level].label, tone: RISK_CHIP[risk.level] },
    ],
    score,
  }
}

function companies(world: DemoWorld, needle: string): PaletteHit[] {
  const hits: PaletteHit[] = []
  for (const account of world.accounts) {
    const score = scoreOf([account.name, account.email, account.telegram, account.id], needle)
    if (score !== null) hits.push(companyHit(world, account, score))
  }
  return hits
}

function prospects(world: DemoWorld, needle: string): PaletteHit[] {
  const hits: PaletteHit[] = []
  for (const prospect of world.prospects) {
    const score = scoreOf([prospect.name, prospect.contact, prospect.telegram, prospect.id], needle)
    if (score === null) continue
    const stage = world.pipelines[prospect.role].find((item) => item.id === prospect.stage)
    hits.push({
      key: `prospect:${prospect.id}`,
      group: 'Prospects',
      title: prospect.name,
      note: [prospect.contact, prospect.telegram].filter(Boolean).join(' · '),
      icon: 'mdi-account-search-outline',
      to: { path: '/pipeline', query: { type: prospect.role === 'partner' ? 'partner' : 'affiliate' } },
      words: '',
      chips: [
        { label: ROLE_TITLE[prospect.role], tone: 'neutral' },
        { label: stage?.title ?? prospect.stage, tone: 'primary' },
        { label: 'No account yet', tone: 'warning' },
      ],
      score,
    })
  }
  return hits
}

function wallets(world: DemoWorld, needle: string): PaletteHit[] {
  const hits: PaletteHit[] = []
  const stateTone: Record<string, ChipTone> = { verified: 'success', pending: 'warning', rejected: 'danger' }
  for (const account of world.accounts) {
    for (const wallet of account.wallets) {
      const score = scoreOf([wallet.address], needle)
      if (score === null) continue
      const shared = sharedAccounts(world, account, wallet.address)
      const chips: PaletteChip[] = [
        { label: wallet.state === 'pending' ? 'Waiting' : wallet.state === 'verified' ? 'Verified' : 'Rejected', tone: stateTone[wallet.state] ?? 'neutral' },
        { label: wallet.direction === 'in' ? 'Top-up source' : 'Payout', tone: 'neutral' },
      ]
      if (shared.length) chips.push({ label: `Also used by ${shared.map((other) => other.name).join(', ')}`, tone: 'danger' })
      hits.push({
        key: `wallet:${wallet.id}`,
        group: 'Wallets',
        title: shortAddress(wallet.address),
        note: `${account.name} · ${wallet.network}`,
        icon: 'mdi-wallet-outline',
        to: { path: '/wallets', query: { wallet: wallet.id } },
        words: '',
        chips,
        score,
      })
    }
  }
  return hits
}

function leads(world: DemoWorld, needle: string): PaletteHit[] {
  if (needle.length < 3) return []
  const seen = new Set<string>()
  const hits: PaletteHit[] = []
  for (const delivery of world.deliveries) {
    if (seen.has(delivery.leadId) || !matchesLeadDisplayId(delivery.leadId, needle)) continue
    seen.add(delivery.leadId)
    const partner = world.accounts.find((account) => account.id === delivery.partnerId)
    const display = leadDisplayId(delivery.leadId)
    hits.push({
      key: `lead:${delivery.leadId}`,
      group: 'Leads',
      title: display,
      note: `${delivery.country} · ${delivery.vertical} ${delivery.model} · to ${partner?.name ?? 'partner'}`,
      icon: 'mdi-send-check-outline',
      to: { path: '/deliveries', query: { lead: delivery.leadId } },
      words: '',
      chips: [{ label: delivery.status === 'delivered' ? 'Delivered' : delivery.status === 'failed' ? 'Failed' : delivery.status === 'retrying' ? 'Retrying' : 'Duplicate', tone: delivery.status === 'delivered' ? 'success' : delivery.status === 'failed' ? 'danger' : 'warning' }],
      score: display.toLowerCase().startsWith(needle) ? 0 : 1,
    })
    if (hits.length >= PER_GROUP * 2) break
  }
  return hits
}

function managers(world: DemoWorld, needle: string): PaletteHit[] {
  const hits: PaletteHit[] = []
  for (const manager of world.managers) {
    const score = scoreOf([manager.name, manager.email], needle)
    if (score === null) continue
    hits.push({
      key: `manager:${manager.email}`,
      group: 'Managers',
      title: manager.name,
      note: manager.email,
      icon: 'mdi-account-tie-outline',
      to: '/managers',
      words: '',
      chips: manager.roles.map((role) => ({ label: role[0].toUpperCase() + role.slice(1), tone: 'neutral' as const })),
      score,
    })
  }
  return hits
}

export function adminActions(world: DemoWorld, now: number): PaletteHit[] {
  const approvals = pendingApprovals(world).total
  const stuck = stuckCompanies(world, now)
  const action = (key: string, title: string, note: string, icon: string, to: RouteLocationRaw, words: string, chips: PaletteChip[] = []): PaletteHit => ({
    key: `act:${key}`, group: 'Actions', title, note, icon, to, words, chips, score: 0,
  })
  return [
    action('add', 'Add company', 'Create a partner or an affiliate', 'mdi-domain-plus', { path: '/companies', query: { add: '1' } }, 'add new company partner affiliate invite create'),
    action('adjust', 'New balance adjustment', 'Correct a balance with a reason', 'mdi-scale-balance', { path: '/ledger', query: { new: 'adjustment' } }, 'balance adjustment correct refund credit debit money'),
    action('approvals', 'Review approvals', approvals ? 'Caps, payout wallets and overlap checks' : 'Nothing is waiting', 'mdi-shield-check-outline', '/approvals', 'review approvals approve caps wallets checks', approvals ? [{ label: `${approvals} waiting`, tone: 'warning' }] : []),
    action('stuck', 'Open stuck companies', stuck ? 'Over the limit of their pipeline stage' : 'No company is over its stage limit', 'mdi-timer-alert-outline', { path: '/pipeline', query: { stuck: '1' } }, 'stuck companies pipeline stalled over limit', stuck ? [{ label: `${stuck} stuck`, tone: 'warning' }] : []),
  ]
}

export function adminPages(pages: NavPage[]): PaletteHit[] {
  return pages.map((page) => ({
    key: `page:${page.to}`,
    group: 'Pages',
    title: page.title,
    note: page.note,
    icon: page.icon,
    to: page.to,
    words: `${page.title} ${page.note}`.toLowerCase(),
    chips: [],
    score: 0,
  }))
}

export function searchAdmin(world: DemoWorld, pages: NavPage[], query: string, now: number): PaletteHit[] {
  const needle = query.trim().toLowerCase()
  const fixed = [...adminActions(world, now), ...adminPages(pages)]
  if (needle === '') return fixed
  const matched = fixed
    .map((item) => ({ item, score: scoreOf([item.title, item.words], needle) }))
    .filter((row): row is { item: PaletteHit, score: number } => row.score !== null)
    .map((row) => ({ ...row.item, score: row.score }))
  const found = [...matched, ...companies(world, needle), ...prospects(world, needle), ...wallets(world, needle), ...leads(world, needle), ...managers(world, needle)]
  const byGroup = new Map<string, PaletteHit[]>()
  for (const hit of found) byGroup.set(hit.group, [...(byGroup.get(hit.group) ?? []), hit])
  return [...byGroup.entries()]
    .map(([group, hits]) => ({ group, hits: hits.sort((left, right) => left.score - right.score).slice(0, PER_GROUP) }))
    .sort((left, right) => left.hits[0].score - right.hits[0].score || GROUP_RANK.indexOf(left.group) - GROUP_RANK.indexOf(right.group))
    .flatMap((entry) => entry.hits)
}
