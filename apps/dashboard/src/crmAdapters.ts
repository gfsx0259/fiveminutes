export interface CrmField {
  key: string
  secret: boolean
  required: boolean
  default: string | null
}

export interface CrmCondition {
  path: string
  eq?: string | number | boolean
  not_empty?: boolean
  in?: Array<string | number | boolean>
}

export interface CrmRequestSchema {
  method: 'GET' | 'POST'
  url: string
  encoding: 'json' | 'form' | 'query'
  headers: Record<string, string>
  body: unknown
}

export interface CrmPushSchema extends CrmRequestSchema {
  response: {
    ok: CrmCondition | null
    error: string | null
    external_id: string | null
    autologin: string | null
  }
}

export interface CrmPullSchema extends CrmRequestSchema {
  window_days: number
  date_format: string
  paging: Record<string, unknown> | null
  rows: string
  id: string
  match: 'external_id' | 'lead_id'
  deposit: {
    rules: CrmCondition[]
    request?: Partial<CrmRequestSchema> & { rows?: string }
  }
}

export interface CrmAdapter {
  id: string
  slug: string
  name: string
  fields: CrmField[]
  pushSchema: CrmPushSchema
  pullSchema: CrmPullSchema | null
  active: boolean
  createdAt: string
  updatedAt: string
}

export interface CrmCatalog {
  leadNames: string[]
  filters: string[]
  encodings: string[]
  methods: string[]
  matches: string[]
  sampleLead: Record<string, string>
}

export interface CrmDraft {
  id: string | null
  slug: string
  name: string
  active: boolean
  fields: string
  push: string
  pull: string
}

export interface RenderedRequest {
  method: string
  url: string
  headers: Record<string, string>
  body: string
}

export interface CrmAnswer {
  accepted: boolean
  externalId: string | null
  autologin: string | null
  error: string
}

export interface CrmPreview {
  push: RenderedRequest
  pull?: RenderedRequest
}

export interface CrmAdapterTestResult {
  request: RenderedRequest
  status: number | null
  body: string
  error: string
  durationMs: number
  answer: CrmAnswer | null
}

const STARTER_PUSH = {
  method: 'POST',
  url: '{{static.API_URL}}/leads',
  encoding: 'json',
  headers: { Authorization: 'Bearer {{static.API_TOKEN}}' },
  body: {
    email: '{{lead.email}}',
    phone: '{{lead.phone}}',
    first_name: '{{lead.first_name}}',
    last_name: '{{lead.last_name}}',
    ip: '{{lead.ip}}',
    country: '{{lead.country_code}}',
  },
  response: {
    ok: { path: 'success', eq: true },
    error: 'message',
    external_id: 'data.id',
    autologin: null,
  },
}

const STARTER_FIELDS: CrmField[] = [
  { key: 'API_URL', secret: false, required: true, default: null },
  { key: 'API_TOKEN', secret: true, required: true, default: null },
]

export function emptyDraft(): CrmDraft {
  return {
    id: null,
    slug: '',
    name: '',
    active: true,
    fields: pretty(STARTER_FIELDS),
    push: pretty(STARTER_PUSH),
    pull: '',
  }
}

const PUSH_ORDER = ['method', 'url', 'encoding', 'headers', 'body', 'response']
const PULL_ORDER = ['method', 'url', 'encoding', 'headers', 'body', 'window_days', 'date_format', 'paging', 'rows', 'id', 'match', 'deposit']

/** Postgres jsonb forgets the order of keys; the editor shows the parts in the order a person reads them. */
function inReadingOrder(value: object, order: string[]): object {
  const entries = Object.entries(value)
  const rank = (key: string): number => (order.includes(key) ? order.indexOf(key) : order.length)
  return Object.fromEntries(entries.sort(([left], [right]) => rank(left) - rank(right)))
}

export function draftOf(adapter: CrmAdapter): CrmDraft {
  return {
    id: adapter.id,
    slug: adapter.slug,
    name: adapter.name,
    active: adapter.active,
    fields: pretty(adapter.fields),
    push: pretty(inReadingOrder(adapter.pushSchema, PUSH_ORDER)),
    pull: adapter.pullSchema ? pretty(inReadingOrder(adapter.pullSchema, PULL_ORDER)) : '',
  }
}

export function pretty(value: unknown): string {
  return JSON.stringify(value, null, 2)
}

export interface Parsed<T> {
  value: T | null
  error: string
}

export function parseJson<T>(text: string, label: string, optional = false): Parsed<T> {
  if (text.trim() === '') {
    return optional ? { value: null, error: '' } : { value: null, error: `${label} is empty` }
  }
  try {
    return { value: JSON.parse(text) as T, error: '' }
  } catch (error) {
    return { value: null, error: `${label}: ${error instanceof Error ? error.message : 'invalid JSON'}` }
  }
}

export function payload(draft: CrmDraft): Record<string, unknown> {
  return {
    slug: draft.slug,
    name: draft.name,
    active: draft.active,
    fields: JSON.parse(draft.fields),
    push_schema: JSON.parse(draft.push),
    pull_schema: draft.pull.trim() === '' ? null : JSON.parse(draft.pull),
  }
}

/** The one-line label of what an adapter does, for the list. */
export function summary(adapter: CrmAdapter): string {
  const push = `${adapter.pushSchema.method} · ${adapter.pushSchema.encoding.toUpperCase()}`
  const pull = adapter.pullSchema ? (adapter.pullSchema.deposit.rules.length || adapter.pullSchema.deposit.request ? 'deposit' : 'no deposit rule') : 'push only'
  return `${push} · ${pull}`
}

export type MacroKind = 'lead' | 'static' | 'poll' | 'text'

export interface Token {
  text: string
  kind: MacroKind
}

const MACRO = /(\{\{\s*[a-z]+\.[A-Za-z0-9_]+(?:\s*\|\s*[a-z_]+)*\s*\}\})/g

/** Splits a template into plain text and macros, so a macro can be painted by where its value comes from. */
export function tokens(text: string): Token[] {
  return text.split(MACRO).filter((part) => part !== '').map((part) => {
    if (!part.startsWith('{{')) return { text: part, kind: 'text' as const }
    const group = part.replace(/^\{\{\s*/, '').split('.')[0]
    return { text: part, kind: group === 'lead' || group === 'static' || group === 'poll' ? group : 'text' }
  })
}
