import { reactive } from 'vue'
import type { DemoActivity, DemoWorld } from '@/adminDemo'

export type DecisionKind = 'cap' | 'wallet' | 'check'

export interface JournalEntry {
  kind: DecisionKind
  id: string
  at: number
  by: string
  prevStage: string | null
  prevCapPerDay: number | null
  note: string
}

export const journal = reactive(new Map<string, JournalEntry>())

export function journalKey(kind: DecisionKind, id: string): string {
  return `${kind}:${id}`
}

export function activityAt(world: DemoWorld, accountId: string, prefix: string): DemoActivity | null {
  return world.activity.find((item) => item.target?.id === accountId && item.text.startsWith(prefix)) ?? null
}
