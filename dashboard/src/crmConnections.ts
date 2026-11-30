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
  name: string
  fields: CrmField[]
  canPull: boolean
}

export interface CrmConnection {
  id: string
  adapterId: string
  adapterName: string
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

export const SCOPES: { value: CrmScope, title: string, hint: string }[] = [
  { value: 'all', title: 'All orders', hint: 'Every lead you buy goes to this CRM' },
  { value: 'cpl', title: 'CPL', hint: 'Only leads of CPL orders' },
  { value: 'cpa', title: 'CPA', hint: 'Only leads of CPA orders' },
]

export const MASK = '••••'

export function scopeLabel(scope: CrmScope): string {
  return scope === 'all' ? 'All orders' : scope.toUpperCase()
}

/** `API_URL` reads as "API URL": the adapter has no separate caption for a field. */
export function labelOf(key: string): string {
  return key.replace(/_/g, ' ')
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
