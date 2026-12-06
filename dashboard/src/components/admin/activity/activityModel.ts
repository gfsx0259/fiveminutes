import type { ActivityCategory, ActorKind, DemoAccount, DemoActivity, DemoTarget } from '@/adminDemo'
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

export interface ActorView {
  value: ActorKind
  label: string
  icon: string
}

export const ACTORS: ActorView[] = [
  { value: 'admin', label: 'Admins', icon: 'mdi-shield-account-outline' },
  { value: 'partner', label: 'Partners', icon: 'mdi-handshake-outline' },
  { value: 'buyer', label: 'Affiliates', icon: 'mdi-account-tie-outline' },
  { value: 'system', label: 'System', icon: 'mdi-robot-outline' },
]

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

export function actorView(value: ActorKind): ActorView {
  return ACTORS.find((item) => item.value === value) ?? ACTORS[0]!
}

export function targetIcon(target: DemoTarget): string {
  return TARGET_ICONS[target.kind]
}

export function isCategory(value: unknown): value is ActivityCategory {
  return CATEGORIES.some((item) => item.value === value)
}

export function isActor(value: unknown): value is ActorKind {
  return ACTORS.some((item) => item.value === value)
}

export function isQuickView(value: unknown): value is QuickView {
  return QUICK_VIEWS.some((item) => item.value === value)
}

export interface ActivityFilter {
  category: ActivityCategory | ''
  actor: ActorKind | ''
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

export function matchesActivity(entry: DemoActivity, filter: ActivityFilter, accountEmails: Set<string> | null, skip: 'category' | 'quick' | '' = ''): boolean {
  if (skip !== 'category' && filter.category && entry.category !== filter.category) return false
  if (skip !== 'quick' && !matchesQuick(entry, filter.quick)) return false
  if (filter.actor && entry.actorKind !== filter.actor) return false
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
    case 'actorKind': return actorView(entry.actorKind).label
    case 'asAccount': return entry.asAccount ?? ''
    case 'text': return entry.text
    case 'target': return entry.target?.label ?? ''
    case 'changes': return changesText(entry)
    case 'ip': return entry.ip ?? ''
    default: return ''
  }
}
