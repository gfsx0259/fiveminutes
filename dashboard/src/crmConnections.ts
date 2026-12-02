export type CrmScope = 'all' | 'cpl' | 'cpa'

export interface CrmField {
  key: string
  secret: boolean
  required: boolean
  default: string | null
}

/** A CRM a partner may connect. The recipe itself stays with the admin. */
export interface CrmChoice {
  id: string
  /** Stable name of the CRM; the logo is looked up by it. */
  slug: string
  name: string
  fields: CrmField[]
  canPull: boolean
}

export interface CrmConnection {
  id: string
  adapterId: string
  adapterName: string
  adapterSlug: string
  canPull: boolean
  name: string
  scope: CrmScope
  /** Secret values come masked: `••••3f9a`. */
  values: Record<string, string>
  active: boolean
  createdAt: string
  updatedAt: string
}

export interface CrmDraft {
  id: string | null
  adapterId: string
  name: string
  scope: CrmScope
  values: Record<string, string>
  active: boolean
}

export interface CrmTestResult {
  request: { method: string, url: string, headers: Record<string, string>, body: string }
  sent: boolean
  status: number | null
  body: string
  error: string
  durationMs: number
  answer: { accepted: boolean, externalId: string | null, autologin: string | null, error: string } | null
}

export type CrmDeliveryKind = 'push' | 'pull' | 'deposit'

/** One line of the CRM journal: a push of a lead, a check for deposits, or a deposit it found. */
export interface CrmDelivery {
  id: string
  attempt: number
  connectionId: string
  leadUuid: string | null
  kind: CrmDeliveryKind
  isTest: boolean
  status: 'sent' | 'retry' | 'failed'
  method: string
  url: string
  headers: Record<string, string>
  body: string
  responseCode: number | null
  responseBody: string
  error: string
  externalId: string
  autologin: string
  durationMs: number
  nextAttemptAt: string | null
  createdAt: string
}

export interface CrmPullResult {
  requests: number
  rows: number
  deposits: number
  approved: number
  error: string
  summary: string
}

/** The payment models of the orders whose leads a connection takes. */
export const SCOPES: { value: CrmScope, title: string }[] = [
  { value: 'all', title: 'All' },
  { value: 'cpl', title: 'CPL' },
  { value: 'cpa', title: 'CPA' },
]

export const MASK = '••••'

export function scopeLabel(scope: CrmScope): string {
  return scope === 'all' ? 'All orders' : scope.toUpperCase()
}

/** Words that stay in capitals inside a field caption. */
const ACRONYMS = new Set(['API', 'URL', 'ID', 'CRM', 'IP', 'UTM', 'FTD', 'CPA', 'CPL', 'SMS', 'UUID', 'HTTP', 'HTTPS', 'JWT', 'AI', 'GI', 'CI', 'MPC'])

/** `API_DATA_URL` reads as "API data URL": the adapter has no separate caption for a field. */
export function labelOf(key: string): string {
  const words = key.split('_').filter(Boolean).map((word) => {
    const upper = word.toUpperCase()
    return ACRONYMS.has(upper) ? upper : word.toLowerCase()
  })
  const caption = words.join(' ')
  return caption.charAt(0).toUpperCase() + caption.slice(1)
}

export function emptyDraft(choice: CrmChoice | null): CrmDraft {
  return {
    id: null,
    adapterId: choice?.id ?? '',
    name: choice?.name ?? '',
    scope: 'all',
    values: {},
    active: true,
  }
}

export function draftOf(connection: CrmConnection): CrmDraft {
  return {
    id: connection.id,
    adapterId: connection.adapterId,
    name: connection.name,
    scope: connection.scope,
    values: { ...connection.values },
    active: connection.active,
  }
}

export function payload(draft: CrmDraft): Record<string, unknown> {
  return {
    adapter_id: draft.adapterId,
    name: draft.name,
    scope: draft.scope,
    values: draft.values,
    active: draft.active,
  }
}

/** The lead is pushed by the active connection whose scope covers its order model, if any. */
export function takenBy(connections: CrmConnection[], model: 'cpl' | 'cpa'): CrmConnection | null {
  return connections.find((connection) => connection.active && (connection.scope === 'all' || connection.scope === model)) ?? null
}

/** Fields that need a value before the connection can be saved. */
export function missing(choice: CrmChoice | null, draft: CrmDraft): string[] {
  if (!choice) return []
  return choice.fields
    .filter((field) => field.required && field.default === null && (draft.values[field.key] ?? '').trim() === '')
    .map((field) => field.key)
}
