import type { DeliveryStatus, DemoAccount, DemoActivity, DemoAttempt, DemoDelivery, DemoHttp, DemoManager, DemoWorld } from '@/adminDemo'
import { stamp } from '@/dates'
import { dollars } from '@/money'
import { startOfDay } from '@/purchases'
import { leadDisplayId, matchesLeadDisplayId } from '@/orderDisplay'

export type DeliveryWindow = '1h' | '6h' | '24h' | '3d'
export type StatusTone = 'success' | 'error' | 'warning' | 'default'
export type ProblemKind = 'failing' | 'unstable' | 'paused'

export interface WindowOption {
  value: DeliveryWindow
  title: string
  hours: number
  phrase: string
}

export interface StatusView {
  label: string
  tone: StatusTone
  icon: string
}

export interface DeliveryTotals {
  pushes: number
  delivered: number
  failed: number
  retrying: number
  duplicate: number
  median: number | null
  p95: number | null
  failingPartners: number
}

export interface CrmProblem {
  partner: DemoAccount
  kind: ProblemKind
  pushes: number
  bad: number
  resendable: DemoDelivery[]
  lastFailure: DemoAttempt | null
  since: number | null
  sinceBy: string | null
  lastDeliveredAt: number | null
  manager: DemoManager | null
  stakeLeads: number
  stakeCents: number
  priceCents: number
}

export const DELIVERY_WINDOWS: WindowOption[] = [
  { value: '1h', title: 'Last hour', hours: 1, phrase: 'in the last hour' },
  { value: '6h', title: '6 hours', hours: 6, phrase: 'in the last 6 hours' },
  { value: '24h', title: '24 hours', hours: 24, phrase: 'in the last 24 hours' },
  { value: '3d', title: '3 days', hours: 72, phrase: 'in the last 3 days' },
]

export const DEFAULT_WINDOW: DeliveryWindow = '24h'

export const STATUS_VIEW: Record<DeliveryStatus, StatusView> = {
  delivered: { label: 'Delivered', tone: 'success', icon: 'mdi-check-circle-outline' },
  failed: { label: 'Failed', tone: 'error', icon: 'mdi-alert-circle-outline' },
  retrying: { label: 'Retrying', tone: 'warning', icon: 'mdi-timer-sand' },
  duplicate: { label: 'Duplicate', tone: 'default', icon: 'mdi-content-duplicate' },
}

export const DELIVERY_STATUSES: DeliveryStatus[] = ['delivered', 'failed', 'retrying', 'duplicate']

const REASONS: Record<number, string> = {
  200: 'OK',
  201: 'Created',
  400: 'Bad Request',
  401: 'Unauthorized',
  409: 'Conflict',
  422: 'Unprocessable Entity',
  429: 'Too Many Requests',
  500: 'Internal Server Error',
  502: 'Bad Gateway',
  503: 'Service Unavailable',
  504: 'Gateway Timeout',
}

const SECRET_HEADER = /^(authorization|proxy-authorization|x-api-key|api-key|x-auth-token|token)$/i
const PROBLEM_RATE = 0.2
const PROBLEM_MIN = 3

export function windowOf(value: unknown): WindowOption | null {
  return DELIVERY_WINDOWS.find((option) => option.value === value) ?? null
}

export function isDeliveryStatus(value: unknown): value is DeliveryStatus {
  return typeof value === 'string' && (DELIVERY_STATUSES as string[]).includes(value)
}

export function isResendable(delivery: DemoDelivery): boolean {
  return delivery.status === 'failed' || delivery.status === 'retrying'
}

export function lastAttempt(delivery: DemoDelivery): DemoAttempt | null {
  return delivery.attempts.at(-1) ?? null
}

export function httpText(code: number): string {
  const reason = REASONS[code]
  return reason ? `${code} ${reason}` : String(code)
}

export function durationText(ms: number): string {
  if (ms < 1000) return `${Math.round(ms)} ms`
  const seconds = ms / 1000
  return `${seconds < 10 ? seconds.toFixed(1) : Math.round(seconds)} s`
}

export function spanText(ms: number): string {
  const minutes = Math.max(0, Math.round(ms / 60_000))
  if (minutes < 1) return 'less than a minute'
  if (minutes < 60) return `${minutes}\u00a0min`
  const hours = Math.round(minutes / 60)
  if (hours < 48) return `${hours}\u00a0h`
  return `${Math.round(hours / 24)}\u00a0days`
}

export function agoText(at: number, now: number): string {
  if (now - at < 60_000) return 'just now'
  return `${spanText(now - at)} ago`
}

export function percentText(part: number, whole: number): string {
  if (whole === 0) return '—'
  const value = Math.round((part / whole) * 1000) / 10
  return `${value}%`
}

export function countText(count: number, one: string, many: string): string {
  return `${count.toLocaleString('en-US')} ${count === 1 ? one : many}`
}

export function hostOf(url: string): string {
  try {
    return new URL(url).host
  } catch {
    return url
  }
}

function percentile(sorted: number[], share: number): number | null {
  if (sorted.length === 0) return null
  const index = Math.min(sorted.length - 1, Math.max(0, Math.ceil(share * sorted.length) - 1))
  return sorted[index]
}

export function deliveryTotals(list: DemoDelivery[]): DeliveryTotals {
  const totals: DeliveryTotals = { pushes: list.length, delivered: 0, failed: 0, retrying: 0, duplicate: 0, median: null, p95: null, failingPartners: 0 }
  const failing = new Set<string>()
  for (const delivery of list) {
    totals[delivery.status] += 1
    if (isResendable(delivery)) failing.add(delivery.partnerId)
  }
  const durations = list.map((delivery) => delivery.durationMs).sort((left, right) => left - right)
  totals.median = percentile(durations, 0.5)
  totals.p95 = percentile(durations, 0.95)
  totals.failingPartners = failing.size
  return totals
}

export function trendOf(list: DemoDelivery[], from: number, to: number, keep: (delivery: DemoDelivery) => boolean, buckets = 12): number[] {
  const size = (to - from) / buckets
  const values = Array.from({ length: buckets }, () => 0)
  for (const delivery of list) {
    if (!keep(delivery)) continue
    const index = Math.min(buckets - 1, Math.max(0, Math.floor((delivery.at - from) / size)))
    values[index] += 1
  }
  return values
}

function lastFailureOf(list: DemoDelivery[]): DemoAttempt | null {
  let found: DemoAttempt | null = null
  for (const delivery of list) {
    for (const attempt of delivery.attempts) {
      if (attempt.status >= 300 && attempt.status !== 409 && (!found || attempt.at > found.at)) found = attempt
    }
  }
  return found
}

function lastDeliveredOf(list: DemoDelivery[]): number | null {
  let latest = 0
  for (const delivery of list) {
    if (delivery.status !== 'delivered') continue
    latest = Math.max(latest, lastAttempt(delivery)?.at ?? delivery.at)
  }
  return latest || null
}

function latestEntry(activity: DemoActivity[], partnerId: string, match: (entry: DemoActivity) => boolean): DemoActivity | null {
  let found: DemoActivity | null = null
  for (const entry of activity) {
    if (entry.category !== 'integrations' || entry.target?.id !== partnerId || !match(entry)) continue
    if (!found || entry.at > found.at) found = entry
  }
  return found
}

export function leadPriceCents(world: DemoWorld, partnerId: string): number {
  let money = 0
  let sold = 0
  for (const day of world.days) {
    if (day.accountId !== partnerId) continue
    money += day.moneyCents
    sold += day.sold
  }
  return sold > 0 ? Math.round(money / sold) : 0
}

export function crmProblems(partners: DemoAccount[], all: DemoDelivery[], inWindow: DemoDelivery[], activity: DemoActivity[], world: DemoWorld, now: number): CrmProblem[] {
  const problems: CrmProblem[] = []
  for (const partner of partners) {
    const crm = partner.crm
    if (!crm || crm.state === 'none') continue
    const own = inWindow.filter((delivery) => delivery.partnerId === partner.id)
    const resendable = own.filter(isResendable)
    const bad = resendable.length
    const unstable = bad >= PROBLEM_MIN && bad / Math.max(1, own.length) >= PROBLEM_RATE
    const kind: ProblemKind | null = crm.state === 'paused' ? 'paused' : crm.state === 'failing' ? 'failing' : unstable ? 'unstable' : null
    if (!kind) continue
    const history = all.filter((delivery) => delivery.partnerId === partner.id)
    let since: number | null = null
    let sinceBy: string | null = null
    if (kind === 'paused') {
      const entry = latestEntry(activity, partner.id, (item) => item.text.startsWith('Paused deliveries'))
      since = entry?.at ?? crm.checkedAt
      sinceBy = entry?.actor ?? null
    } else if (kind === 'failing') {
      const entry = latestEntry(activity, partner.id, (item) => item.actorKind === 'system')
      since = entry?.at ?? null
    }
    if (since === null && resendable.length > 0) {
      since = Math.min(...resendable.map((delivery) => delivery.at))
    }
    const today = startOfDay(now)
    const stakeLeads = history.filter((delivery) => delivery.at >= today && isResendable(delivery)).length
    const priceCents = leadPriceCents(world, partner.id)
    problems.push({
      partner,
      kind,
      pushes: own.length,
      bad,
      resendable,
      lastFailure: lastFailureOf(history),
      since,
      sinceBy,
      lastDeliveredAt: lastDeliveredOf(history),
      manager: world.managers.find((item) => item.email === partner.manager) ?? null,
      stakeLeads,
      stakeCents: stakeLeads * priceCents,
      priceCents,
    })
  }
  const order: Record<ProblemKind, number> = { failing: 0, unstable: 1, paused: 2 }
  return problems.sort((left, right) => order[left.kind] - order[right.kind] || right.bad - left.bad)
}

export function errorHint(delivery: DemoDelivery): string {
  const code = delivery.response.status
  if (delivery.status === 'delivered') return ''
  if (delivery.status === 'duplicate') return 'The partner CRM already has a lead with these contacts. Rider does not resend duplicates.'
  if (code === 422 || code === 400) return 'The CRM refused the data. Check the field mapping of the adapter before resending, or the same data fails again.'
  if (code === 401) return 'The CRM did not accept the credentials. Ask the partner for a new token and update the integration.'
  if (code === 504) return 'The CRM did not answer within 30 seconds. Resend; if timeouts repeat, ask the partner to check their server.'
  if (code === 502 || code === 503) return 'The partner CRM is down or unreachable. Resend when it is back. If it stays down, pause deliveries and contact the partner.'
  return 'The CRM failed while saving the lead. Resend; if it repeats, send the request below to the partner.'
}

export function maskedHeaders(headers: Record<string, string>): Record<string, string> {
  return Object.fromEntries(Object.entries(headers).map(([name, value]) => [name, SECRET_HEADER.test(name) ? maskSecret(value) : value]))
}

function maskSecret(value: string): string {
  const [scheme, rest] = value.split(' ')
  if (rest !== undefined && /^(bearer|basic|token)$/i.test(scheme)) return `${scheme} ••••••••`
  return '••••••••'
}

export function requestText(request: DemoHttp): string {
  const headers = Object.entries(maskedHeaders(request.headers)).map(([name, value]) => `${name}: ${value}`)
  return [`${request.method} ${request.url}`, ...headers, '', request.body].join('\n')
}

export function matchesDeliverySearch(delivery: DemoDelivery, query: string): boolean {
  const needle = query.trim().toLowerCase()
  if (needle === '') return true
  if (delivery.crmLeadId && delivery.crmLeadId.toLowerCase().includes(needle)) return true
  return matchesLeadDisplayId(delivery.leadId, needle)
}

export function findDeliveryByLead(list: DemoDelivery[], lead: string): DemoDelivery | null {
  const needle = lead.trim().toLowerCase()
  if (needle === '') return null
  return list.find((delivery) => delivery.leadId.toLowerCase() === needle)
    ?? list.find((delivery) => leadDisplayId(delivery.leadId).toLowerCase() === needle)
    ?? null
}

export function stakeText(problem: CrmProblem): string {
  if (problem.stakeLeads === 0) return 'Nothing sold today is stuck'
  const money = problem.priceCents > 0 ? `${dollars(problem.stakeCents / 100)} at stake` : 'Money at stake unknown'
  return `${money} · ${countText(problem.stakeLeads, 'lead', 'leads')} sold today not delivered`
}

export function partnerMessage(problem: CrmProblem, now: number, windowPhrase: string): string {
  const crm = problem.partner.crm
  const host = hostOf(crm?.endpoint ?? '')
  const error = problem.lastFailure
  const lines = [`Hello ${problem.partner.name} team,`, '']
  if (problem.kind === 'paused') {
    lines.push(`We paused lead deliveries to your CRM (${crm?.adapter ?? 'CRM'}, ${host})${problem.since ? ` on ${stamp(problem.since, now)}` : ''}, so new leads are not pushed there right now.`)
  } else {
    lines.push(`Leads we send to your CRM (${crm?.adapter ?? 'CRM'}, ${host}) are not being accepted.`)
    lines.push(`What fails: ${countText(problem.bad, 'push', 'pushes')} of ${problem.pushes.toLocaleString('en-US')} ${windowPhrase} did not go through${error ? `. The last answer from your server was ${httpText(error.status)}${error.error ? ` (${error.error})` : ''} on ${stamp(error.at, now)}` : ''}.`)
    if (problem.since) lines.push(`Since when: ${stamp(problem.since, now)}, about ${spanText(now - problem.since).replace('\u00a0', ' ')} ago.`)
  }
  if (problem.lastDeliveredAt) lines.push(`The last lead reached you on ${stamp(problem.lastDeliveredAt, now)}.`)
  const waiting = problem.resendable.length
  lines.push('')
  lines.push('What we did:')
  if (problem.kind !== 'paused') lines.push('- Rider retried every failed push automatically.')
  if (problem.kind === 'paused') lines.push('- We stopped pushing so that no lead gets lost on the way.')
  lines.push(waiting ? `- ${countText(waiting, 'lead is', 'leads are')} kept on our side and will be sent again as soon as your CRM answers.` : '- No leads are waiting on our side.')
  lines.push('', 'Please check that your CRM is reachable and the token is valid, and let us know when it is back. We will resend everything that is waiting.', '', 'Thank you,', 'The Rider team')
  return lines.join('\n')
}
