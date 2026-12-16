import {
  accountExtras,
  dailySpendCents,
  DAY,
  stageHint,
  lastLeadAt,
  overlapsOf,
  passedStages,
  riskOf,
  type AccountRole,
  type AccountStatus,
  type DeskAccount,
  type DeskProspect,
  type DeskStage,
  type StageHint,
  type DeskWorld,
} from '@/desk'
import { initialsOf } from '@/components/admin/accounts/accountFacts'
import { compactDollars } from '@/money'

export const STOPPED_STAGE = 'stalled'
export const FIRST_STAGE = 'kyc'

export interface PipelineCard {
  key: string
  kind: 'account' | 'prospect'
  id: string
  role: AccountRole
  name: string
  stage: string
  passed: string[]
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
  hint: StageHint | null
}

export interface PipelineFilters {
  role: AccountRole
  manager: string
  search: string
}

export interface ColumnView {
  stage: DeskStage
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

export function managerName(world: DeskWorld, email: string): string {
  return world.managers.find((manager) => manager.email === email)?.name ?? ''
}

export function managerInitials(world: DeskWorld, email: string): string {
  const name = managerName(world, email)
  return name ? initialsOf(name) : ''
}

export function stageIsStuck(stage: DeskStage | undefined, card: PipelineCard, now: number): boolean {
  return Boolean(stage && stage.stallDays > 0 && daysIn(card.since, now) > stage.stallDays)
}

export function prospectAsAccount(prospect: DeskProspect, now: number): DeskAccount {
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
    discountPercent: null,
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

function usageIndex(world: DeskWorld): Map<string, { week: number, month: number, weekLeads: number, monthLeads: number }> {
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

export function cardsOf(world: DeskWorld, role: AccountRole): PipelineCard[] {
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
      passed: passedStages(account),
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
      hint: stageHint(world, account),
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
      passed: [prospect.stage],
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
      hint: null,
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

function summaryOf(role: AccountRole, cards: PipelineCard[], stage: DeskStage): string {
  if (cards.length === 0) return ''
  const weekly = cards.reduce((sum, card) => sum + card.weekly, 0)
  if (weekly === 0) return stage.id === FIRST_STAGE ? 'Not started' : 'No volume yet'
  return role === 'partner' ? `${compactDollars(weekly / 100)} spent in 7 d` : `${weekly.toLocaleString('en-US')} leads in 7 d`
}

export function columnsOf(world: DeskWorld, role: AccountRole, cards: PipelineCard[], visible: PipelineCard[]): ColumnView[] {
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

export function indexOf(stages: DeskStage[], id: string): number {
  const found = stages.findIndex((stage) => stage.id === id)
  return found === -1 ? 0 : found
}

export function statsOf(world: DeskWorld, role: AccountRole, cards: PipelineCard[]): PipelineStats {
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

export interface NewCompany {
  role: AccountRole
  name: string
  contact: string
  telegram: string
  manager: string
  note: string
}

export function draftOf(input: NewCompany, now: number): DeskProspect {
  return {
    id: crypto.randomUUID(),
    role: input.role,
    name: input.name,
    contact: input.contact,
    telegram: input.telegram,
    stage: FIRST_STAGE,
    stageSince: now,
    manager: input.manager,
    note: input.note,
  }
}

export function pipelinePath(role: AccountRole): string {
  return `/pipeline?type=${role === 'partner' ? 'partner' : 'affiliate'}`
}
