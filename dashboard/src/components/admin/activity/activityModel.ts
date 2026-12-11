import type { ActivityCategory, DemoAccount, DemoActivity, DemoManager, DemoTarget } from '@/adminDemo'
import { stamp } from '@/dates'

export type QuickView = 'impersonation' | 'changes' | 'system'

export interface CategoryView {
  value: ActivityCategory
  label: string
  icon: string
}

export const CATEGORIES: CategoryView[] = [
  { value: 'money', label: 'Money', icon: 'mdi-cash-multiple' },
  { value: 'accounts', label: 'Accounts', icon: 'mdi-account-multiple-outline' },
  { value: 'marketplace', label: 'Marketplace', icon: 'mdi-storefront-outline' },
  { value: 'settings', label: 'Settings', icon: 'mdi-cog-outline' },
  { value: 'security', label: 'Security', icon: 'mdi-shield-key-outline' },
  { value: 'integrations', label: 'Integrations', icon: 'mdi-transit-connection-variant' },
]

export interface WhoItem {
  value: string
  title: string
}

export const WHO_ACCOUNTS = 'accounts'
export const WHO_SYSTEM = 'system'

export function whoItems(managers: DemoManager[]): WhoItem[] {
  return [
    ...managers.map((manager) => ({ value: `manager:${manager.email}`, title: manager.name })),
    { value: WHO_ACCOUNTS, title: 'Partner and affiliate accounts' },
    { value: WHO_SYSTEM, title: 'System' },
  ]
}

export function whoTitle(value: string, managers: DemoManager[]): string {
  return whoItems(managers).find((item) => item.value === value)?.title ?? value
}

export function isWho(value: unknown, managers: DemoManager[]): value is string {
  return typeof value === 'string' && whoItems(managers).some((item) => item.value === value)
}

function byManager(entry: DemoActivity, manager: DemoManager | undefined): boolean {
  if (!manager || entry.actorKind !== 'admin') return false
  const actor = entry.actor.toLowerCase()
  return actor === manager.email.toLowerCase() || actor === manager.name.toLowerCase()
}

export function matchesWho(entry: DemoActivity, who: string, managers: DemoManager[]): boolean {
  if (!who) return true
  if (who === WHO_SYSTEM) return entry.actorKind === 'system'
  if (who === WHO_ACCOUNTS) return entry.actorKind === 'partner' || entry.actorKind === 'buyer'
  return byManager(entry, managers.find((manager) => `manager:${manager.email}` === who))
}

export interface QuickViewItem {
  value: QuickView
  label: string
  icon: string
  hint: string
}

export const QUICK_VIEWS: QuickViewItem[] = [
  { value: 'impersonation', label: 'Sign-ins as accounts', icon: 'mdi-incognito', hint: 'Admins who opened a partner or affiliate cabinet as its owner' },
  { value: 'changes', label: 'Changes by admins', icon: 'mdi-pencil-outline', hint: 'Edits by admins with the value before and after' },
  { value: 'system', label: 'System alerts', icon: 'mdi-robot-outline', hint: 'Events the platform raised by itself' },
]

const TARGET_ICONS: Record<DemoTarget['kind'], string> = {
  account: 'mdi-account-outline',
  order: 'mdi-clipboard-text-outline',
  lead: 'mdi-account-details-outline',
  preset: 'mdi-tag-outline',
  request: 'mdi-scale-balance',
  delivery: 'mdi-send-check-outline',
  setting: 'mdi-cog-outline',
  stock: 'mdi-warehouse',
}

export function categoryView(value: ActivityCategory): CategoryView {
  return CATEGORIES.find((item) => item.value === value) ?? CATEGORIES[0]!
}

export function targetIcon(target: DemoTarget): string {
  return TARGET_ICONS[target.kind]
}

export function isCategory(value: unknown): value is ActivityCategory {
  return CATEGORIES.some((item) => item.value === value)
}

export function isQuickView(value: unknown): value is QuickView {
  return QUICK_VIEWS.some((item) => item.value === value)
}

export interface ActivityFilter {
  category: ActivityCategory | ''
  actor: string
  account: string
  search: string
  quick: QuickView | ''
}

export function emailsOf(account: DemoAccount): Set<string> {
  return new Set([account.email, ...account.members.map((member) => member.email)].map((email) => email.toLowerCase()))
}

export function matchesQuick(entry: DemoActivity, quick: QuickView | ''): boolean {
  if (quick === 'impersonation') return entry.asAccount !== null
  if (quick === 'changes') return entry.actorKind === 'admin' && entry.changes.length > 0
  if (quick === 'system') return entry.actorKind === 'system'
  return true
}

export function matchesActivity(entry: DemoActivity, filter: ActivityFilter, accountEmails: Set<string> | null, managers: DemoManager[], skip: 'category' | 'quick' | '' = ''): boolean {
  if (skip !== 'category' && filter.category && entry.category !== filter.category) return false
  if (skip !== 'quick' && !matchesQuick(entry, filter.quick)) return false
  if (!matchesWho(entry, filter.actor, managers)) return false
  if (filter.account) {
    const onTarget = entry.target?.kind === 'account' && entry.target.id === filter.account
    const byMember = accountEmails !== null && (accountEmails.has(entry.actor.toLowerCase()) || (entry.asAccount !== null && accountEmails.has(entry.asAccount.toLowerCase())))
    if (!onTarget && !byMember) return false
  }
  const search = filter.search.trim().toLowerCase()
  if (search) {
    const haystack = [
      entry.text,
      entry.actor,
      entry.asAccount ?? '',
      entry.target?.label ?? '',
      entry.ip ?? '',
      categoryView(entry.category).label,
      ...entry.changes.flatMap((change) => [change.field, change.from, change.to]),
    ].join(' ').toLowerCase()
    if (!haystack.includes(search)) return false
  }
  return true
}

export function changesText(entry: DemoActivity): string {
  return entry.changes.map((change) => `${change.field}: ${change.from} → ${change.to}`).join('; ')
}

export const EXPORT_COLUMNS = [
  { title: 'Time', key: 'at' },
  { title: 'Category', key: 'category' },
  { title: 'Who', key: 'actor' },
  { title: 'Who kind', key: 'actorKind' },
  { title: 'Signed in as', key: 'asAccount' },
  { title: 'What', key: 'text' },
  { title: 'Target', key: 'target' },
  { title: 'Changes', key: 'changes' },
  { title: 'IP', key: 'ip' },
]

export function exportCellOf(key: string, entry: DemoActivity): string {
  switch (key) {
    case 'at': return stamp(entry.at)
    case 'category': return categoryView(entry.category).label
    case 'actor': return entry.actor
    case 'actorKind': return entry.actorKind === 'admin' ? 'Manager' : entry.actorKind === 'system' ? 'System' : 'Account'
    case 'asAccount': return entry.asAccount ?? ''
    case 'text': return entry.text
    case 'target': return entry.target?.label ?? ''
    case 'changes': return changesText(entry)
    case 'ip': return entry.ip ?? ''
    default: return ''
  }
}

export type ActivityKind = 'stage' | 'manager' | 'cap' | 'wallet' | 'check' | 'stock' | 'other'

export function activityKind(entry: DemoActivity): ActivityKind {
  const fields = entry.changes.map((change) => change.field)
  if (fields.includes('Stage')) return 'stage'
  if (fields.includes('Manager')) return 'manager'
  if (/^(Approved|Rejected) a cap request/.test(entry.text)) return 'cap'
  if (/ wallet/.test(entry.text) && /^(Verified|Rejected)/.test(entry.text)) return 'wallet'
  if (entry.text.startsWith('Checked the match')) return 'check'
  if (entry.target?.kind === 'stock') return 'stock'
  return 'other'
}

export interface ActivityLink {
  label: string
  icon: string
  to: { path: string, query?: Record<string, string> }
}

export function extraLinkOf(entry: DemoActivity): ActivityLink | null {
  const kind = activityKind(entry)
  const target = entry.target
  if (kind === 'cap') return { label: 'Decided requests', icon: 'mdi-check-decagram-outline', to: { path: '/approvals', query: { tab: 'decided' } } }
  if (kind === 'check') return { label: 'Checks', icon: 'mdi-shield-search', to: { path: '/approvals', query: { tab: 'checks' } } }
  if (kind === 'wallet' && target?.kind === 'account') return { label: 'Company wallets', icon: 'mdi-wallet-outline', to: { path: '/wallets', query: { account: target.id } } }
  return null
}

const CLUSTER_GAP = 10 * 60_000

export type ActivityBlock =
  | { kind: 'single', entry: DemoActivity }
  | { kind: 'cluster', id: string, entries: DemoActivity[] }

function sameKind(first: DemoActivity, second: DemoActivity): boolean {
  return first.actor === second.actor
    && first.actorKind === second.actorKind
    && first.category === second.category
    && first.asAccount === second.asAccount
    && activityKind(first) === activityKind(second)
    && first.changes.length > 0 === second.changes.length > 0
}

export function blocksOf(entries: DemoActivity[]): ActivityBlock[] {
  const blocks: ActivityBlock[] = []
  let run: DemoActivity[] = []
  const flush = (): void => {
    if (run.length > 1) blocks.push({ kind: 'cluster', id: `cluster-${run[0]!.id}`, entries: run })
    else if (run.length === 1) blocks.push({ kind: 'single', entry: run[0]! })
    run = []
  }
  for (const entry of entries) {
    const last = run.at(-1)
    if (last && !(sameKind(last, entry) && Math.abs(last.at - entry.at) <= CLUSTER_GAP)) flush()
    run.push(entry)
  }
  flush()
  return blocks
}

export function actorIcon(kind: DemoActivity['actorKind']): string {
  if (kind === 'system') return 'mdi-robot-outline'
  if (kind === 'partner') return 'mdi-handshake-outline'
  if (kind === 'buyer') return 'mdi-account-tie-outline'
  return 'mdi-shield-account-outline'
}

export function actorTitle(kind: DemoActivity['actorKind']): string {
  if (kind === 'system') return 'System'
  if (kind === 'admin') return 'Manager'
  return kind === 'partner' ? 'Partner account' : 'Affiliate account'
}
