import type { PeriodChoice } from '@/purchases'

/** Day ranges of a date filter, counted in a chosen time zone instead of the one of the browser. */

export const browserZone = Intl.DateTimeFormat().resolvedOptions().timeZone

export interface ZonedRange {
  /** The first moment of the first day, in milliseconds. */
  from: number
  /** The first moment after the last day, in milliseconds. */
  to: number
  /** The first and the last day as `YYYY-MM-DD`. */
  first: string
  last: string
}

const COMMON_ZONES = [
  'UTC',
  'Europe/London',
  'Europe/Berlin',
  'Europe/Kyiv',
  'Europe/Istanbul',
  'Europe/Moscow',
  'Asia/Dubai',
  'Asia/Tbilisi',
  'Asia/Tashkent',
  'Asia/Kolkata',
  'Asia/Bangkok',
  'Asia/Singapore',
  'Asia/Tokyo',
  'Australia/Sydney',
  'America/Sao_Paulo',
  'America/New_York',
  'America/Chicago',
  'America/Denver',
  'America/Los_Angeles',
]

export function isValidZone(zone: string): boolean {
  try {
    new Intl.DateTimeFormat('en', { timeZone: zone })
    return true
  } catch {
    return false
  }
}

function partsIn(ms: number, zone: string) {
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: zone,
    hourCycle: 'h23',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  }).formatToParts(new Date(ms))
  const read = (type: string) => Number(parts.find((part) => part.type === type)?.value ?? 0)
  return { year: read('year'), month: read('month'), day: read('day'), hour: read('hour'), minute: read('minute'), second: read('second') }
}

/** Wall-clock parts of `ms` in the given zone. */
export function clockIn(ms: number, zone: string) {
  return partsIn(ms, zone)
}

/** How far the wall clock of the zone is ahead of UTC at this moment, in milliseconds. */
function offsetAt(ms: number, zone: string): number {
  const at = partsIn(ms, zone)
  return Date.UTC(at.year, at.month - 1, at.day, at.hour, at.minute, at.second) - Math.floor(ms / 1000) * 1000
}

function isoOf(year: number, month: number, day: number): string {
  return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
}

export function dayIn(ms: number, zone: string): string {
  const at = partsIn(ms, zone)
  return isoOf(at.year, at.month, at.day)
}

export function shiftDay(iso: string, days: number): string {
  const [year = 1970, month = 1, day = 1] = iso.split('-').map(Number)
  return new Date(Date.UTC(year, month - 1, day + days)).toISOString().slice(0, 10)
}

/** The moment a day begins in the zone. The second pass keeps it right on the days the clocks change. */
export function dayStartIn(iso: string, zone: string): number {
  const [year = 1970, month = 1, day = 1] = iso.split('-').map(Number)
  const guess = Date.UTC(year, month - 1, day)
  const first = guess - offsetAt(guess, zone)
  return guess - offsetAt(first, zone)
}

export function zonedRange(choice: PeriodChoice, now: number, zone: string): ZonedRange {
  const today = dayIn(now, zone)
  let first = today
  let last = today
  if (choice.key === 'yesterday') {
    first = shiftDay(today, -1)
    last = first
  } else if (choice.key === '7' || choice.key === '30') {
    first = shiftDay(today, -(Number(choice.key) - 1))
  } else if (choice.key === 'month') {
    first = `${today.slice(0, 8)}01`
  } else if (choice.key === 'custom') {
    ;[first, last] = choice.from <= choice.to ? [choice.from, choice.to] : [choice.to, choice.from]
  }
  return { from: dayStartIn(first, zone), to: dayStartIn(shiftDay(last, 1), zone), first, last }
}

export interface ZoneOption {
  value: string
  title: string
}

function offsetTitle(zone: string, now: number): string {
  const name = new Intl.DateTimeFormat('en', { timeZone: zone, timeZoneName: 'shortOffset' })
    .formatToParts(new Date(now))
    .find((part) => part.type === 'timeZoneName')?.value ?? ''
  return name === 'GMT' ? 'UTC' : name
}

/** The zones to choose from, the zone of the browser among them, from west to east. */
export function zoneOptions(now: number, current: string): ZoneOption[] {
  const names = new Set([browserZone, current, ...COMMON_ZONES].filter(isValidZone))
  return [...names]
    .map((zone) => ({ zone, offset: offsetAt(now, zone) }))
    .sort((a, b) => a.offset - b.offset || a.zone.localeCompare(b.zone))
    .map(({ zone }) => ({
      value: zone,
      title: `${zone.replace(/_/g, ' ')} (${offsetTitle(zone, now)})${zone === browserZone ? ' · yours' : ''}`,
    }))
}

/** A short name of the zone for the filter strip: UTC, GMT+3, EST. */
export function zoneLabel(zone: string, now: number): string {
  return new Intl.DateTimeFormat('en', { timeZone: zone, timeZoneName: 'short' })
    .formatToParts(new Date(now))
    .find((part) => part.type === 'timeZoneName')?.value ?? zone
}
