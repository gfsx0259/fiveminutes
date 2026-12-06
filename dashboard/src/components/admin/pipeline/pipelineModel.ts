import {
  accountExtras,
  accountPath,
  dailySpendCents,
  DAY,
  DEFAULT_PIPELINES,
  lastLeadAt,
  overlapsOf,
  riskOf,
  type AccountRole,
  type AccountStatus,
  type DemoAccount,
  type DemoProspect,
  type DemoStage,
  type DemoTarget,
  type DemoWorld,
} from '@/adminDemo'
import { initialsOf } from '@/components/admin/accounts/accountFacts'
import { compactDollars } from '@/money'
import type { useAdminDemoStore } from '@/stores/adminDemo'

type DemoStore = ReturnType<typeof useAdminDemoStore>

export const STOPPED_STAGE = 'stalled'
export const FIRST_STAGE = 'kyc'

export interface PipelineCard {
  key: string
  kind: 'account' | 'prospect'
  id: string
  role: AccountRole
  name: string
  stage: string
  since: number
  manager: string
  status: AccountStatus | null
  risk: { level: 'low' | 'medium' | 'high', score: number } | null
  overlaps: number
  figure: string
  figureLabel: string
  weekly: number
  month: number
  lastAt: number | null
  telegram: string
}

export interface PipelineFilters {
  role: AccountRole
  manager: string
  search: string
}

export interface ColumnView {
  stage: DemoStage
  index: number
  cards: PipelineCard[]
  summary: string
  stuck: number
  onward: number | null
}

export interface PipelineStats {
  total: number
  stuck: number
  lost: PipelineCard[]
  lostVolume: string
  reached: number
  conversion: number | null
}

export const ROLE_TERMS: Record<AccountRole, { stopLabel: string, volumeWord: string, since: string }> = {
  partner: { stopLabel: 'last purchase', volumeWord: 'spent', since: 'bought' },
  buyer: { stopLabel: 'last lead', volumeWord: 'sent', since: 'sent' },
}

export function daysIn(since: number, now: number): number {
  return Math.max(0, Math.floor((now - since) / DAY))
}

export function ago(at: number | null, now: number): string {
  if (at === null) return 'never'
  const days = Math.floor((now - at) / DAY)
  if (days <= 0) {
    const hours = Math.max(1, Math.floor((now - at) / 3_600_000))
    return `${hours} h ago`
  }
  return `${days} d ago`
}

export function managerName(world: DemoWorld, email: string): string {
  return world.managers.find((manager) => manager.email === email)?.name ?? ''
}

export function managerInitials(world: DemoWorld, email: string): string {
  const name = managerName(world, email)
  return name ? initialsOf(name) : ''
}

export function stageIsStuck(stage: DemoStage | undefined, card: PipelineCard, now: number): boolean {
  return Boolean(stage && stage.stallDays > 0 && daysIn(card.since, now) > stage.stallDays)
}

export function prospectAsAccount(prospect: DemoProspect, now: number): DemoAccount {
  return {
    ...accountExtras(),
    id: prospect.id,
    role: prospect.role,
    name: prospect.name,
    email: prospect.contact,
    status: 'invited',
    createdAt: now,
    balanceCents: 0,
    heldCents: 0,
    markupPercent: null,
    countries: [],
    verticals: [],
    members: [],
    notes: prospect.note,
    crm: null,
    api: null,
    trafficSources: [],
    telegram: prospect.telegram,
    stage: prospect.stage,
    stageSince: prospect.stageSince,
    manager: prospect.manager,
  }
}

function usageIndex(world: DemoWorld): Map<string, { week: number, month: number, weekLeads: number, monthLeads: number }> {
  const result = new Map<string, { week: number, month: number, weekLeads: number, monthLeads: number }>()
  const weekFrom = world.now - 7 * DAY
  const monthFrom = world.now - 30 * DAY
  for (const day of world.days) {
    if (day.day < monthFrom) continue
    const entry = result.get(day.accountId) ?? { week: 0, month: 0, weekLeads: 0, monthLeads: 0 }
    entry.month += day.moneyCents
    entry.monthLeads += day.leads
    if (day.day >= weekFrom) {
      entry.week += day.moneyCents
      entry.weekLeads += day.leads
    }
    result.set(day.accountId, entry)
  }
  return result
}

export function cardsOf(world: DemoWorld, role: AccountRole): PipelineCard[] {
  const usage = usageIndex(world)
  const cards: PipelineCard[] = []
  for (const account of world.accounts) {
    if (account.role !== role) continue
    const used = usage.get(account.id) ?? { week: 0, month: 0, weekLeads: 0, monthLeads: 0 }
    const risk = riskOf(world, account)
    const lastAt = lastLeadAt(world, account)
    let figure = 'No activity yet'
    let figureLabel = ''
    let weekly = 0
    let month = 0
    if (role === 'partner') {
      weekly = used.week
      month = used.month
      if (used.week > 0) {
        figure = compactDollars(used.week / 100)
        figureLabel = 'spent in 7 d'
      } else if (account.balanceCents > 0) {
        figure = compactDollars(account.balanceCents / 100)
        figureLabel = dailySpendCents(world, account.id) > 0 ? 'balance' : 'balance, not spent'
      }
    } else {
      weekly = used.weekLeads
      month = used.monthLeads
      if (used.weekLeads > 0) {
        figure = used.weekLeads.toLocaleString('en-US')
        figureLabel = 'leads in 7 d'
      } else if (lastAt !== null) {
        figure = ago(lastAt, world.now)
        figureLabel = 'last lead'
      }
    }
    cards.push({
      key: `a:${account.id}`,
      kind: 'account',
      id: account.id,
      role,
      name: account.name,
      stage: account.stage,
      since: account.stageSince || account.createdAt,
      manager: account.manager,
      status: account.status,
      risk: { level: risk.level, score: risk.score },
      overlaps: overlapsOf(world, account).length,
      figure,
      figureLabel,
      weekly,
      month,
      lastAt,
      telegram: account.telegram,
    })
  }
  for (const prospect of world.prospects) {
    if (prospect.role !== role) continue
    cards.push({
      key: `p:${prospect.id}`,
      kind: 'prospect',
      id: prospect.id,
      role,
      name: prospect.name,
      stage: prospect.stage,
      since: prospect.stageSince,
      manager: prospect.manager,
      status: null,
      risk: null,
      overlaps: overlapsOf(world, prospectAsAccount(prospect, world.now)).length,
      figure: prospect.telegram || prospect.contact,
      figureLabel: prospect.telegram ? 'Telegram' : 'contact',
      weekly: 0,
      month: 0,
      lastAt: null,
      telegram: prospect.telegram,
    })
  }
  return cards
}

export function matches(card: PipelineCard, filters: PipelineFilters): boolean {
  if (filters.manager && card.manager !== filters.manager) return false
  const query = filters.search.trim().toLowerCase()
  if (query && !`${card.name} ${card.telegram}`.toLowerCase().includes(query)) return false
  return true
}

function summaryOf(role: AccountRole, cards: PipelineCard[], stage: DemoStage): string {
  if (cards.length === 0) return ''
  const weekly = cards.reduce((sum, card) => sum + card.weekly, 0)
  if (weekly === 0) return stage.id === FIRST_STAGE ? 'Not started' : 'No volume yet'
  return role === 'partner' ? `${compactDollars(weekly / 100)} spent in 7 d` : `${weekly.toLocaleString('en-US')} leads in 7 d`
}

export function columnsOf(world: DemoWorld, role: AccountRole, cards: PipelineCard[], visible: PipelineCard[]): ColumnView[] {
  const stages = world.pipelines[role]
  const reachedAt = (index: number) => cards.filter((card) => indexOf(stages, card.stage) >= index).length
  return stages.map((stage, index) => {
    const inStage = visible.filter((card) => indexOf(stages, card.stage) === index)
    const here = reachedAt(index)
    return {
      stage,
      index,
      cards: inStage,
      summary: summaryOf(role, inStage, stage),
      stuck: inStage.filter((card) => stageIsStuck(stage, card, world.now)).length,
      onward: index < stages.length - 1 && here > 0 ? Math.round((reachedAt(index + 1) / here) * 100) : null,
    }
  })
}

export function indexOf(stages: DemoStage[], id: string): number {
  const found = stages.findIndex((stage) => stage.id === id)
  return found === -1 ? 0 : found
}

export function statsOf(world: DemoWorld, role: AccountRole, cards: PipelineCard[]): PipelineStats {
  const stages = world.pipelines[role]
  const activeIndex = stages.findIndex((stage) => stage.id === 'active')
  const lost = cards.filter((card) => card.stage === STOPPED_STAGE && card.kind === 'account')
  const volume = lost.reduce((sum, card) => sum + card.month, 0)
  const reached = activeIndex === -1 ? 0 : cards.filter((card) => indexOf(stages, card.stage) >= activeIndex).length
  return {
    total: cards.length,
    stuck: cards.filter((card) => stageIsStuck(stages[indexOf(stages, card.stage)], card, world.now)).length,
    lost,
    lostVolume: role === 'partner' ? `${compactDollars(volume / 100)} spent in 30 d` : `${volume.toLocaleString('en-US')} leads in 30 d`,
    reached,
    conversion: cards.length ? Math.round((reached / cards.length) * 100) : null,
  }
}

function targetOf(card: PipelineCard): DemoTarget {
  const path = card.kind === 'account' ? accountPath({ id: card.id, role: card.role }) : `/pipeline?type=${card.role === 'partner' ? 'partner' : 'affiliate'}`
  return { kind: 'account', id: card.id, label: card.name, path }
}

export function moveCard(demo: DemoStore, card: PipelineCard, stageId: string): boolean {
  const stages = demo.world.pipelines[card.role]
  const to = stages.find((stage) => stage.id === stageId)
  const from = stages[indexOf(stages, card.stage)]
  if (!to || !from || from.id === to.id) return false
  const now = Date.now()
  if (card.kind === 'account') {
    const account = demo.account(card.id)
    if (!account) return false
    account.stage = to.id
    account.stageSince = now
  } else {
    const prospect = demo.world.prospects.find((item) => item.id === card.id)
    if (!prospect) return false
    prospect.stage = to.id
    prospect.stageSince = now
  }
  demo.log('accounts', `Moved ${card.name} in the pipeline: ${from.title} to ${to.title}`, targetOf(card), [{ field: 'Pipeline stage', from: from.title, to: to.title }])
  return true
}

export function winBack(demo: DemoStore, card: PipelineCard, text: string): void {
  const account = demo.account(card.id)
  if (!account) return
  account.agreements.unshift({ id: crypto.randomUUID(), at: Date.now(), by: demo.world.managers.find((manager) => manager.email === card.manager)?.name ?? 'Admin', text })
  demo.log('accounts', `Win-back note for ${card.name}: ${text}`, targetOf(card))
}

export function addProspect(demo: DemoStore, input: { role: AccountRole, name: string, contact: string, telegram: string, manager: string, note: string }): DemoProspect {
  const prospect: DemoProspect = {
    id: crypto.randomUUID(),
    role: input.role,
    name: input.name,
    contact: input.contact,
    telegram: input.telegram,
    stage: FIRST_STAGE,
    stageSince: Date.now(),
    manager: input.manager,
    note: input.note,
  }
  demo.world.prospects.push(prospect)
  demo.log('accounts', `Added ${input.name} to the pipeline as a ${input.role === 'partner' ? 'partner' : 'affiliate'} prospect`, {
    kind: 'account',
    id: prospect.id,
    label: prospect.name,
    path: `/pipeline?type=${input.role === 'partner' ? 'partner' : 'affiliate'}`,
  })
  return prospect
}

export function createOwnerAccount(demo: DemoStore, prospect: DemoProspect): DemoAccount {
  const now = Date.now()
  const owner = prospect.contact.trim().toLowerCase()
  const invited = demo.world.pipelines[prospect.role].find((stage) => stage.id === 'invited')
  const account: DemoAccount = {
    ...prospectAsAccount(prospect, now),
    id: crypto.randomUUID(),
    stage: invited?.id ?? 'invited',
    stageSince: now,
    email: owner,
    members: [{ id: crypto.randomUUID(), email: owner, role: 'Owner', team: 'Account', lastSeenAt: null, twoFactor: false }],
    api: prospect.role === 'buyer' ? { keyCreatedAt: now, lastLeadAt: null } : null,
  }
  demo.world.accounts.push(account)
  const index = demo.world.prospects.findIndex((item) => item.id === prospect.id)
  if (index !== -1) demo.world.prospects.splice(index, 1)
  demo.log('accounts', `Created the owner account for ${account.name} (${owner}) from the pipeline`, { kind: 'account', id: account.id, label: account.name, path: accountPath(account) })
  return account
}

export function resetStages(world: DemoWorld, role: AccountRole): void {
  const defaults = DEFAULT_PIPELINES[role].map((stage) => ({ ...stage }))
  const known = new Set(defaults.map((stage) => stage.id))
  for (const account of world.accounts) {
    if (account.role === role && !known.has(account.stage)) account.stage = FIRST_STAGE
  }
  for (const prospect of world.prospects) {
    if (prospect.role === role && !known.has(prospect.stage)) prospect.stage = FIRST_STAGE
  }
  world.pipelines[role] = defaults
}
