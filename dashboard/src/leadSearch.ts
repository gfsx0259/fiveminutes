export type LeadSearchOperator = 'in' | 'not_in' | 'contains' | 'prefix'

export interface LeadSearchRule {
  field: string
  operator: LeadSearchOperator
  value: string
}

export interface LeadSearchChoice {
  title: string
  value: string
}

export interface LeadSearchField {
  value: string
  title: string
  operators: LeadSearchOperator[]
  /** Pull choices from partner/affiliate email lists on the page. */
  source?: 'partners' | 'affiliates'
}

export const LEAD_SEARCH_OPERATORS: Record<LeadSearchOperator, string> = {
  in: 'is',
  not_in: 'is not',
  contains: 'contains',
  prefix: 'starts with',
}

export const LEAD_SEARCH_FIELDS: LeadSearchField[] = [
  { value: 'email', title: 'Email', operators: ['contains', 'in', 'not_in'] },
  { value: 'phone', title: 'Phone', operators: ['contains', 'in', 'not_in'] },
  { value: 'first_name', title: 'First name', operators: ['contains', 'in', 'not_in'] },
  { value: 'last_name', title: 'Last name', operators: ['contains', 'in', 'not_in'] },
  { value: 'name', title: 'Full name', operators: ['contains'] },
  { value: 'ip', title: 'IP', operators: ['prefix', 'in', 'contains'] },
  { value: 'traffic_source', title: 'Traffic source', operators: ['in', 'not_in', 'contains'] },
  { value: 'partner', title: 'Partner', operators: ['in', 'not_in'], source: 'partners' },
  { value: 'affiliate', title: 'Affiliate', operators: ['in', 'not_in'], source: 'affiliates' },
  { value: 'client_status', title: 'Client status', operators: ['contains', 'in', 'not_in'] },
]

export function leadSearchField(field: string): LeadSearchField | undefined {
  return LEAD_SEARCH_FIELDS.find((item) => item.value === field)
}

export function splitSearchValues(value: string): string[] {
  return [...new Set(value.split(/[\s,;]+/).map((item) => item.trim()).filter(Boolean))]
}

export function encodeLeadSearch(rules: LeadSearchRule[]): string {
  const clean = rules
    .map((rule) => ({
      field: rule.field,
      op: rule.operator,
      value: rule.value.trim(),
    }))
    .filter((rule) => rule.field !== '' && rule.value !== '')
  return clean.length > 0 ? JSON.stringify(clean) : ''
}

export function decodeLeadSearch(raw: string): LeadSearchRule[] {
  if (!raw.trim()) return []
  try {
    const parsed = JSON.parse(raw) as unknown
    if (!Array.isArray(parsed)) return []
    const out: LeadSearchRule[] = []
    for (const row of parsed) {
      if (!row || typeof row !== 'object') continue
      const field = String((row as { field?: unknown }).field ?? '')
      const operator = String((row as { op?: unknown, operator?: unknown }).op
        ?? (row as { operator?: unknown }).operator
        ?? '') as LeadSearchOperator
      const value = String((row as { value?: unknown }).value ?? '').trim()
      const definition = leadSearchField(field)
      if (!definition || !definition.operators.includes(operator) || value === '') continue
      out.push({ field, operator, value })
    }
    return out
  } catch {
    return []
  }
}
