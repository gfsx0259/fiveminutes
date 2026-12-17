export interface LeadCheckSchema {
  type: 'boolean'
  title: string
  default: boolean
  readOnly?: boolean
}

export interface LeadRuleSchema {
  type: 'object'
  title: string
  description: string
  properties: Record<string, LeadCheckSchema>
}

export interface LeadRulesSchema {
  $schema: string
  type: 'object'
  properties: Record<string, LeadRuleSchema>
}

/** Rule id → check id → on or off. The same shape holds the base and the own choices of one company. */
export type LeadRules = Record<string, Record<string, boolean>>

export interface LeadCheckRow {
  id: string
  title: string
  on: boolean
  own: boolean
  planned: boolean
}

export interface LeadRuleRow {
  id: string
  title: string
  description: string
  on: boolean
  own: boolean
  planned: boolean
  checks: LeadCheckRow[]
}

/** Stands in for the organization setting until the API returns it. A `readOnly` check is drawn but has no service behind it. */
export const LEAD_RULES_SCHEMA: LeadRulesSchema = {
  $schema: 'https://json-schema.org/draft/2020-12/schema',
  type: 'object',
  properties: {
    phone: {
      type: 'object',
      title: 'Phone is not valid',
      description: 'The number cannot exist in its country.',
      properties: {
        format: { type: 'boolean', title: 'Number format', default: true },
        hlr: { type: 'boolean', title: 'HLR request to the operator', default: false, readOnly: true },
      },
    },
    email: {
      type: 'object',
      title: 'Email is not valid',
      description: 'The domain cannot receive mail, or it is on the black list.',
      properties: {
        dns: { type: 'boolean', title: 'Domain DNS', default: true },
        blacklist: { type: 'boolean', title: 'Black list', default: true },
      },
    },
    country: {
      type: 'object',
      title: 'Country does not match the phone',
      description: 'The lead says Germany, but the phone number is Polish.',
      properties: {
        match: { type: 'boolean', title: 'Country of the phone', default: true },
      },
    },
    name: {
      type: 'object',
      title: 'Name is not valid',
      description: 'Digits or random letters instead of a first or last name.',
      properties: {
        valid: { type: 'boolean', title: 'First and last name', default: true },
      },
    },
    social: {
      type: 'object',
      title: 'No social networks found',
      description: 'No profile is linked to the phone or the email.',
      properties: {
        found: { type: 'boolean', title: 'Profile search', default: false, readOnly: true },
      },
    },
  },
}

export function defaultLeadRules(schema: LeadRulesSchema): LeadRules {
  return Object.fromEntries(Object.entries(schema.properties).map(([rule, { properties }]) => [
    rule,
    Object.fromEntries(Object.entries(properties).map(([check, item]) => [check, item.default])),
  ]))
}

export function leadRuleRows(schema: LeadRulesSchema, base: LeadRules, own: LeadRules = {}): LeadRuleRow[] {
  return Object.entries(schema.properties).map(([rule, { title, description, properties }]) => {
    const checks = Object.entries(properties).map(([check, item]): LeadCheckRow => {
      const shared = base[rule]?.[check] ?? item.default
      const on = own[rule]?.[check] ?? shared
      return { id: check, title: item.title, on, own: on !== shared, planned: item.readOnly === true }
    })
    return {
      id: rule,
      title,
      description,
      on: checks.some((check) => check.on),
      own: checks.some((check) => check.own),
      planned: checks.every((check) => check.planned),
      checks,
    }
  })
}

export function withChecks(rules: LeadRules, rule: string, checks: string[], on: boolean): LeadRules {
  return { ...rules, [rule]: { ...rules[rule], ...Object.fromEntries(checks.map((check) => [check, on])) } }
}

/** A choice equal to the base is not an own one: the company goes back to following the base. */
export function withOwnChecks(own: LeadRules, base: LeadRules, rule: string, checks: string[], on: boolean): LeadRules {
  const kept = Object.entries(withChecks(own, rule, checks, on)[rule] ?? {}).filter(([check, value]) => value !== base[rule]?.[check])
  return { ...own, [rule]: Object.fromEntries(kept) }
}
