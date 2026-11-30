export type PostbackEventName = 'lead.rejected' | 'lead.accepted' | 'lead.sold' | 'lead.converted'

export interface MacroInfo {
  name: string
  sample: string
}

export interface EventInfo {
  event: PostbackEventName
  label: string
  description: string
  macros: MacroInfo[]
}

export interface Catalog {
  events: EventInfo[]
  filterFields: string[]
  methods: string[]
}

export interface PostbackFilter {
  field: string
  operator: 'eq' | 'ne' | 'in'
  value: string
}

export interface PostbackHeader {
  name: string
  value: string
}

export interface Delivery {
  id: string
  postbackId: string
  leadUuid: string | null
  event: PostbackEventName
  isTest: boolean
  status: 'pending' | 'sent' | 'failed'
  attempt: number
  nextAttemptAt: string
  method: string
  url: string
  headers: Record<string, string>
  body: string
  responseCode: number | null
  responseBody: string
  error: string
  durationMs: number | null
  createdAt: string
  sentAt: string | null
}

export interface Postback {
  id: string
  name: string
  event: PostbackEventName
  method: 'GET' | 'POST'
  url: string
  headers: PostbackHeader[]
  body: string
  filters: PostbackFilter[]
  active: boolean
  createdAt: string
  updatedAt: string
  sent: number
  failed: number
  last: Delivery | null
}

export interface PostbackDraft {
  id: string | null
  name: string
  event: PostbackEventName
  method: 'GET' | 'POST'
  url: string
  headers: PostbackHeader[]
  body: string
  filters: PostbackFilter[]
  active: boolean
}

export const EVENT_STYLE: Record<PostbackEventName, { icon: string, tone: string }> = {
  'lead.rejected': { icon: 'mdi-shield-alert-outline', tone: 'red' },
  'lead.accepted': { icon: 'mdi-inbox-arrow-down-outline', tone: 'blue' },
  'lead.sold': { icon: 'mdi-handshake-outline', tone: 'green' },
  'lead.converted': { icon: 'mdi-flag-checkered', tone: 'violet' },
}

export const FILTER_LABELS: Record<string, string> = {
  'lead.country_code': 'Country',
  'lead.vertical': 'Vertical',
  'lead.traffic_source': 'Traffic source',
  'lead.gender': 'Gender',
  'lead.status': 'Status',
  'lead.deposit': 'Deposit (yes / no)',
}

export interface Template {
  id: string
  title: string
  hint: string
  method: 'GET' | 'POST'
  url: string
  body: string
  headers: PostbackHeader[]
}

export const TEMPLATES: Template[] = [
  {
    id: 'keitaro',
    title: 'Keitaro',
    hint: 'Postback with subid and status',
    method: 'GET',
    url: 'https://YOUR-KEITARO/postback?subid={lead.uuid}&status={lead.status}&payout={lead.price}',
    body: '',
    headers: [],
  },
  {
    id: 'binom',
    title: 'Binom',
    hint: 'cnv_id, payout and conversion status',
    method: 'GET',
    url: 'https://YOUR-BINOM/click.php?cnv_id={lead.uuid}&payout={lead.price}&cnv_status={lead.status}',
    body: '',
    headers: [],
  },
  {
    id: 'voluum',
    title: 'Voluum',
    hint: 'cid, payout and transaction id',
    method: 'GET',
    url: 'https://YOUR-VOLUUM/postback?cid={lead.uuid}&payout={lead.price}&txid={lead.uuid}',
    body: '',
    headers: [],
  },
  {
    id: 'json',
    title: 'Webhook (JSON)',
    hint: 'POST with the lead as JSON',
    method: 'POST',
    url: 'https://example.com/webhook',
    body: '{\n  "event": "{event.name}",\n  "email": "{lead.email}",\n  "phone": "{lead.phone}",\n  "status": "{lead.status}",\n  "price": "{lead.price}"\n}',
    headers: [{ name: 'Content-Type', value: 'application/json' }],
  },
]

const MACRO = /\{\{\s*([a-z_]+\.[a-z_]+)\s*\}\}|\{([a-z_]+\.[a-z_]+)\}/g

export function macroNames(text: string): string[] {
  const found = new Set<string>()
  for (const match of text.matchAll(MACRO)) {
    found.add(match[2] || match[1] || '')
  }
  return [...found]
}

type Target = 'url' | 'json' | 'plain'

function encode(value: string, target: Target): string {
  if (target === 'url') return encodeURIComponent(value)
  if (target === 'json') return JSON.stringify(value).slice(1, -1)
  return value.replace(/[\r\n]+/g, ' ')
}

export function renderMacros(text: string, values: Record<string, string>, target: Target): string {
  return text.replace(MACRO, (_all, a: string | undefined, b: string | undefined) => encode(values[b || a || ''] ?? '', target))
}

const KNOWN_OPEN = '\u0001'
const KNOWN_CLOSE = '\u0002'

/** Like renderMacros, but wraps each filled value so a preview can highlight it. */
export function renderMarked(text: string, values: Record<string, string>, target: Target): string {
  return text.replace(MACRO, (_all, a: string | undefined, b: string | undefined) => {
    const name = b || a || ''
    if (!(name in values)) return `\u0003{${name}}\u0004`
    return `${KNOWN_OPEN}${encode(values[name] ?? '', target)}${KNOWN_CLOSE}`
  })
}

export function markedHtml(text: string): string {
  return text
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/\u0001/g, '<mark>')
    .replace(/\u0002/g, '</mark>')
    .replace(/\u0003/g, '<mark class="bad">')
    .replace(/\u0004/g, '</mark>')
}

export function sampleValues(info: EventInfo | undefined): Record<string, string> {
  return Object.fromEntries((info?.macros ?? []).map((macro) => [macro.name, macro.sample]))
}

/** The starter body of a new postback. A rejected lead was never stored, so it has no uuid to send. */
export function sampleBody(event: PostbackEventName): string {
  const fields = ['phone', 'email', ...(event === 'lead.rejected' ? [] : ['uuid'])]
  return `{\n${fields.map((field) => `  "${field}": "{lead.${field}}"`).join(',\n')}\n}`
}

export function emptyDraft(event: PostbackEventName): PostbackDraft {
  return {
    id: null,
    name: '',
    event,
    method: 'POST',
    url: '',
    headers: [],
    body: sampleBody(event),
    filters: [],
    active: true,
  }
}

export function draftOf(postback: Postback): PostbackDraft {
  return {
    id: postback.id,
    name: postback.name,
    event: postback.event,
    method: postback.method,
    url: postback.url,
    headers: postback.headers.map((header) => ({ ...header })),
    body: postback.body,
    filters: postback.filters.map((filter) => ({ ...filter })),
    active: postback.active,
  }
}
