import type { PeriodChoice } from '@/purchases'
import { browserZone, isValidZone } from '@/zonedPeriod'
import {
  parseStockShareAssist,
  type StockShareAssist,
  STOCK_SHARE_ASSIST_KEYS,
} from '@/stockModalIntent'

export const TABLE_VIEW_MARK = 'view' as const

const LIST_SEP = ','

export function joinList(values: string[]): string | undefined {
  const trimmed = values.map((v) => v.trim()).filter((v) => v !== '')
  if (trimmed.length === 0) {
    return undefined
  }
  return trimmed.join(LIST_SEP)
}

export function splitList(raw: unknown): string[] {
  if (typeof raw !== 'string' || raw.trim() === '') {
    return []
  }
  return raw.split(LIST_SEP).map((part) => part.trim()).filter((part) => part !== '')
}

function put(out: Record<string, string>, key: string, value: string | undefined): void {
  if (value != null && value !== '') {
    out[key] = value
  }
}

function readString(raw: unknown): string {
  return typeof raw === 'string' ? raw.trim() : ''
}

const PERIOD_KEYS = new Set(['today', 'yesterday', '7', '30', 'month'])
const ISO_DAY = /^\d{4}-\d{2}-\d{2}$/

/** Lists open on the last week; anything else is written to the link. */
export function defaultPeriod(): PeriodChoice {
  return { key: '7', from: '', to: '' }
}

/** A date filter in a link: `all` for all time, a preset key, or `from..to` for a custom range. */
export function periodToToken(choice: PeriodChoice | null): string {
  if (choice === null) {
    return 'all'
  }
  return choice.key === 'custom' ? `${choice.from}..${choice.to}` : choice.key
}

/** `null` is all time; a missing or unknown token is the default week. */
export function periodFromToken(token: string): PeriodChoice | null {
  if (token === 'all') {
    return null
  }
  if (PERIOD_KEYS.has(token)) {
    return { key: token as PeriodChoice['key'], from: '', to: '' }
  }
  const [from = '', to = ''] = token.split('..')
  return ISO_DAY.test(from) && ISO_DAY.test(to) ? { key: 'custom', from, to } : defaultPeriod()
}

/** The zone of the browser stays out of the link; a zone nobody knows falls back to it. */
function zoneForLink(zone: string): string | undefined {
  const trimmed = zone.trim()
  return trimmed === '' || trimmed === browserZone ? undefined : trimmed
}

export function zoneFromLink(raw: string): string {
  return raw !== '' && isValidZone(raw) ? raw : browserZone
}

/** The default week stays out of the link. */
function periodForLink(token: string): string | undefined {
  const trimmed = token.trim()
  return trimmed === '' || trimmed === defaultPeriodToken ? undefined : trimmed
}

const defaultPeriodToken = '7'

export function tableViewShareAssist(user: { id: string; role: string } | null | undefined): StockShareAssist | undefined {
  if (!user || user.role !== 'partner') {
    return undefined
  }
  return { asUserId: user.id, forRole: 'partner' }
}

export function queryWithoutShareAssist(query: Record<string, unknown>): Record<string, string> {
  const out: Record<string, string> = {}
  for (const [key, value] of Object.entries(query)) {
    if (STOCK_SHARE_ASSIST_KEYS.includes(key as (typeof STOCK_SHARE_ASSIST_KEYS)[number])) {
      continue
    }
    if (typeof value === 'string' && value.trim() !== '') {
      out[key] = value
    }
  }
  return out
}

export function isTableViewShareQuery(query: Record<string, unknown>): boolean {
  return query[TABLE_VIEW_MARK] === '1'
}

export function buildTableShareUrl(
  origin: string,
  pathname: string,
  filterQuery: Record<string, string>,
  assist?: StockShareAssist,
): string {
  const query: Record<string, string> = {
    [TABLE_VIEW_MARK]: '1',
    ...filterQuery,
  }
  if (assist) {
    query.as = assist.asUserId
    query.for = assist.forRole
  }
  const params = new URLSearchParams(query)
  return `${origin}${pathname}?${params.toString()}`
}

/** Buy leads (/stock) */
export type StockTableShareState = {
  tab: 'stock' | 'orders'
  verticals: string[]
  countries: string[]
  traffics: string[]
  model: string | null
  cr: string | null
  availability: string | null
}

export function stockTableShareToQuery(state: StockTableShareState): Record<string, string> {
  const out: Record<string, string> = {}
  if (state.tab === 'stock') {
    out.tab = 'stock'
  }
  put(out, 'fv', joinList(state.verticals))
  put(out, 'fc', joinList(state.countries))
  put(out, 'ft', joinList(state.traffics))
  put(out, 'fm', state.model ?? undefined)
  put(out, 'fcr', state.cr ?? undefined)
  put(out, 'fa', state.availability ?? undefined)
  return out
}

function queryLists(query: Record<string, unknown>, keys: readonly string[]): boolean {
  return keys.some((key) => {
    const value = query[key]
    return typeof value === 'string' && value.trim() !== ''
  })
}

export function assistQuery(
  user: { id: string; role: string } | null | undefined,
): Record<string, string> {
  const assist = tableViewShareAssist(user)
  if (!assist) {
    return {}
  }
  return { as: assist.asUserId, for: assist.forRole }
}

export function applyStockTableShareFromQuery(
  query: Record<string, unknown>,
  target: StockTableShareState,
): boolean {
  if (!isTableViewShareQuery(query) && !queryLists(query, ['tab', 'fv', 'fc', 'ft', 'fm', 'fcr', 'fa'])) {
    return false
  }
  const tab = readString(query.tab)
  target.tab = tab === 'stock' ? 'stock' : 'orders'
  target.verticals = splitList(query.fv)
  target.countries = splitList(query.fc)
  target.traffics = splitList(query.ft)
  target.model = readString(query.fm) || null
  target.cr = readString(query.fcr) || null
  target.availability = readString(query.fa) || null
  return true
}

export const STOCK_TABLE_SHARE_QUERY_KEYS = [
  TABLE_VIEW_MARK,
  'tab',
  'fv',
  'fc',
  'ft',
  'fm',
  'fcr',
  'fa',
] as const

/** My orders (/orders) */
export type OrdersTableShareState = {
  orderId: string
  scope: 'active' | 'past' | 'all'
  verticals: string[]
  countries: string[]
  traffics: string[]
  paymentModel: string | null
  orderType: 'live' | 'stock' | null
  /** The date filter as a link token, see periodToToken. */
  period: string
  timeZone: string
}

export function ordersTableShareToQuery(state: OrdersTableShareState): Record<string, string> {
  const out: Record<string, string> = {}
  put(out, 'oid', state.orderId.trim() || undefined)
  if (state.scope !== 'active') {
    out.scope = state.scope
  }
  put(out, 'fv', joinList(state.verticals))
  put(out, 'fc', joinList(state.countries))
  put(out, 'ft', joinList(state.traffics))
  put(out, 'fpm', state.paymentModel ?? undefined)
  put(out, 'otyp', state.orderType ?? undefined)
  put(out, 'per', periodForLink(state.period))
  put(out, 'tz', zoneForLink(state.timeZone))
  return out
}

export function applyOrdersTableShareFromQuery(
  query: Record<string, unknown>,
  target: OrdersTableShareState,
): boolean {
  if (!isTableViewShareQuery(query) && !queryLists(query, ['oid', 'scope', 'fv', 'fc', 'ft', 'fpm', 'otyp', 'per', 'tz'])) {
    return false
  }
  target.orderId = readString(query.oid)
  const scope = readString(query.scope)
  target.scope = scope === 'past' || scope === 'all' ? scope : 'active'
  target.verticals = splitList(query.fv)
  target.countries = splitList(query.fc)
  target.traffics = splitList(query.ft)
  target.paymentModel = readString(query.fpm) || null
  const otyp = readString(query.otyp)
  target.orderType = otyp === 'live' || otyp === 'stock' ? otyp : null
  target.period = readString(query.per)
  target.timeZone = readString(query.tz)
  return true
}

export const ORDERS_TABLE_SHARE_QUERY_KEYS = [
  TABLE_VIEW_MARK,
  'oid',
  'scope',
  'fv',
  'fc',
  'ft',
  'fpm',
  'otyp',
  'per',
  'tz',
] as const

/** My leads (/leads) */
export type LeadsTableShareState = {
  orderFilter: string
  leadId: string
  verticals: string[]
  countries: string[]
  traffics: string[]
  statuses: string[]
  phone: string
  name: string
  email: string
  clientStatus: string
  deposit: 'yes' | 'no' | null
  /** JSON universal search rules. */
  search: string
  /** The date filter as a link token, see periodToToken. */
  period: string
  timeZone: string
}

export function leadsTableShareToQuery(state: LeadsTableShareState): Record<string, string> {
  const out: Record<string, string> = {}
  put(out, 'order', state.orderFilter.trim() || undefined)
  put(out, 'lid', state.leadId.trim() || undefined)
  put(out, 'fv', joinList(state.verticals))
  put(out, 'fc', joinList(state.countries))
  put(out, 'ft', joinList(state.traffics))
  put(out, 'fst', joinList(state.statuses))
  put(out, 'fph', state.phone.trim() || undefined)
  put(out, 'fnm', state.name.trim() || undefined)
  put(out, 'fem', state.email.trim() || undefined)
  put(out, 'fcs', state.clientStatus.trim() || undefined)
  put(out, 'fdp', state.deposit ?? undefined)
  put(out, 'fs', state.search.trim() || undefined)
  put(out, 'per', periodForLink(state.period))
  put(out, 'tz', zoneForLink(state.timeZone))
  return out
}

export function applyLeadsTableShareFromQuery(
  query: Record<string, unknown>,
  target: LeadsTableShareState,
): boolean {
  if (!isTableViewShareQuery(query) && !queryLists(query, ['order', 'lid', 'fv', 'fc', 'ft', 'fst', 'fph', 'fnm', 'fem', 'fcs', 'fdp', 'fs', 'per', 'tz'])) {
    return false
  }
  target.orderFilter = readString(query.order)
  target.leadId = readString(query.lid)
  target.verticals = splitList(query.fv)
  target.countries = splitList(query.fc)
  target.traffics = splitList(query.ft)
  target.statuses = splitList(query.fst).filter((value) => value === 'new' || value === 'in_stock' || value === 'sold' || value === 'expired')
  target.phone = readString(query.fph)
  target.name = readString(query.fnm)
  target.email = readString(query.fem)
  target.clientStatus = readString(query.fcs)
  const dep = readString(query.fdp)
  target.deposit = dep === 'yes' || dep === 'no' ? dep : null
  target.search = readString(query.fs)
  target.period = readString(query.per)
  target.timeZone = readString(query.tz)
  return true
}

export const LEADS_TABLE_SHARE_QUERY_KEYS = [
  TABLE_VIEW_MARK,
  'order',
  'lid',
  'fv',
  'fc',
  'ft',
  'fst',
  'fph',
  'fnm',
  'fem',
  'fcs',
  'fdp',
  'fs',
  'per',
  'tz',
] as const

export function assistPresent(query: Record<string, unknown>): boolean {
  return parseStockShareAssist(query) != null
}

/** Wait for admin impersonation before reading shared table filters from the URL. */
export function shouldDeferTableShareAssist(
  user: { id: string; role: string } | null | undefined,
  query: Record<string, unknown>,
): boolean {
  const assist = parseStockShareAssist(query)
  if (!assist) {
    return false
  }
  if (!user) {
    return true
  }
  if (user.id === assist.asUserId && user.role === assist.forRole) {
    return false
  }
  return user.role === 'admin'
}