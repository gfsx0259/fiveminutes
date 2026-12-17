import { defineStore } from 'pinia'
import { ref, watch } from 'vue'
import { defaultLeadRules, LEAD_RULES_SCHEMA, leadRuleRows, withChecks, withOwnChecks, type LeadRuleRow, type LeadRules } from '@/leadRules'

const STORAGE_KEY = 'rider:lead-rules-demo'

interface SavedRules {
  base: LeadRules
  own: Record<string, LeadRules>
}

function saved(): SavedRules {
  const empty: SavedRules = { base: defaultLeadRules(LEAD_RULES_SCHEMA), own: {} }
  try {
    return { ...empty, ...JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}') as Partial<SavedRules> }
  } catch {
    return empty
  }
}

/** Demo: the choice lives in this browser. The API replaces `saved` and the watcher, the screens stay the same. */
export const useLeadRulesStore = defineStore('leadRules', () => {
  const start = saved()
  const base = ref<LeadRules>(start.base)
  const own = ref<Record<string, LeadRules>>(start.own)

  watch([base, own], () => {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify({ base: base.value, own: own.value }))
    } catch {
      return
    }
  })

  function baseRows(): LeadRuleRow[] {
    return leadRuleRows(LEAD_RULES_SCHEMA, base.value)
  }

  function companyRows(companyId: string): LeadRuleRow[] {
    return leadRuleRows(LEAD_RULES_SCHEMA, base.value, own.value[companyId])
  }

  function ownChecks(companyId: string): { title: string, on: boolean }[] {
    return companyRows(companyId).flatMap((rule) => rule.checks
      .filter((check) => check.own)
      .map((check) => ({ title: rule.checks.length > 1 ? `${rule.title}: ${check.title}` : rule.title, on: check.on })))
  }

  function setBase(rule: string, checks: string[], on: boolean): void {
    base.value = withChecks(base.value, rule, checks, on)
  }

  function setOwn(companyId: string, rule: string, checks: string[], on: boolean): void {
    own.value = { ...own.value, [companyId]: withOwnChecks(own.value[companyId] ?? {}, base.value, rule, checks, on) }
  }

  function reset(companyId: string): void {
    const { [companyId]: _, ...rest } = own.value
    own.value = rest
  }

  return { baseRows, companyRows, ownChecks, setBase, setOwn, reset }
})
