import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'

export interface Geo {
  code: string
  name: string
}

/** Countries of the cabinet, as its country picker lists them. */
function countries(): Geo[] {
  const source = readFileSync(fileURLToPath(new URL('../../apps/dashboard/src/countries.ts', import.meta.url)), 'utf8')
  return [...source.matchAll(/\{ code: '([A-Z]{2})', name: '([^']+)' \}/g)].map((m) => ({ code: m[1], name: m[2] }))
}

/**
 * A preset is unique per organization and segment, and the organization lives between runs.
 * Every run takes a country no preset uses yet, so the segment is its own.
 */
export function freeGeo(used: Set<string>): Geo {
  const geo = countries().find((c) => !used.has(c.code) && !/[(]/.test(c.name) && c.name.length < 14)
  if (geo === undefined) {
    throw new Error('Every country already has a preset in the test organization')
  }
  return geo
}
