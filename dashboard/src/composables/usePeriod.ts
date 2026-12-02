import { ref, watch } from 'vue'
import type { PeriodChoice } from '@/purchases'

const STORAGE_KEY = 'rider:period'
const KEYS = new Set(['today', 'yesterday', '7', '30', 'month', 'custom'])

function restore(): PeriodChoice {
  try {
    const saved = JSON.parse(sessionStorage.getItem(STORAGE_KEY) ?? 'null') as Partial<PeriodChoice> | null
    if (saved && KEYS.has(String(saved.key))) {
      return { key: saved.key as PeriodChoice['key'], from: String(saved.from ?? ''), to: String(saved.to ?? '') }
    }
  } catch {
    return { key: '7', from: '', to: '' }
  }
  return { key: '7', from: '', to: '' }
}

const shared = ref<PeriodChoice>(restore())

watch(shared, (value) => {
  try {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(value))
  } catch {
    return
  }
}, { deep: true })

export function usePeriodChoice() {
  return shared
}
