/**
 * The tracking-dummy is a mock partner CRM: it takes leads like a tracker, keeps them and answers
 * status and deposit polls by the contract of an adapter.
 * A set address wins. A built cabinet calls /dummy-api on its own host, which nginx
 * forwards to the mock. Local dev stays hidden until an address is set.
 */

const configuredDummyUrl = String(import.meta.env.VITE_TRACKING_DUMMY_URL ?? '').replace(/\/$/, '')

export const showTrackingDummy = configuredDummyUrl !== '' || import.meta.env.PROD

export function trackingDummyUrl(): string {
  if (configuredDummyUrl !== '') return configuredDummyUrl
  if (!import.meta.env.PROD || typeof window === 'undefined') return ''

  return `${window.location.origin}/dummy-api`
}

export const DUMMY_LEADS_PATH = '/dummy/leads'
export const DUMMY_CONTRACTS_PATH = '/dummy/contracts'

export interface DummyLead {
  id?: number
  external_id: string
  adapter_slug: string | null
  status: string
  deposited?: boolean
  created_at: string
  headers: Record<string, string>
  request_path?: string | null
  rejection?: {
    missing_headers?: string[]
    missing_fields?: string[]
    missing_query?: string[]
  } | null
  [key: string]: unknown
}

export type DummyTemplate = Record<string, unknown> | unknown[]

export interface DummyContract {
  slug: string
  ingest_path: string | null
  status_path: string | null
  deposit_path?: string | null
  required_headers: string[]
  required_fields: string[]
  status_template: DummyTemplate | null
  ingest_template: DummyTemplate | null
  ingest_reject_template: DummyTemplate | null
  deposit_template?: DummyTemplate | null
  status_values: string[]
}

export type DummyContractDto = Omit<DummyContract, 'slug'>

export const defaultStatusValues = ['new', 'approved', 'unavailable', 'not_interested', 'invalid_data']

/** Default partner GET body. Placeholders are filled per accepted lead. */
export const defaultStatusTemplate = {
  success: true,
  data: [
    {
      id: '{{lead.id}}',
      link_id: '{{lead.link_id}}',
      registration_date: '{{lead.created_at}}',
      status: '{{lead.status}}',
      acq: '{{lead.acq}}',
    },
  ],
}

export const defaultIngestTemplate = {
  success: true,
  id: '{{lead.id}}',
  autologin: '{{lead.login_url}}',
}

/** Default partner FTD poll body. An empty deposit template falls back to the status template. */
export const defaultDepositTemplate = {
  success: true,
  data: [
    {
      id: '{{lead.id}}',
      link_id: '{{lead.link_id}}',
      deposited: '{{lead.deposited}}',
    },
  ],
}

/** A value of the pushed body by the first key that has one. A key may be a dotted path: the body of some CRMs is nested. */
function bodyValue(lead: DummyLead, keys: string[]): string {
  for (const key of keys) {
    const value = key in lead
      ? lead[key]
      : key.split('.').reduce<unknown>((node, step) => (node && typeof node === 'object' ? (node as Record<string, unknown>)[step] : undefined), lead)
    if ((typeof value === 'string' || typeof value === 'number') && String(value).trim() !== '') {
      return String(value).trim()
    }
  }

  return ''
}

/** CRMs name the same thing differently, so the table reads a lead through these. */
export function leadName(lead: DummyLead): string {
  const first = bodyValue(lead, ['first_name', 'firstName', 'firstname', 'FirstName', 'fname', 'profile.first_name', 'profile.firstName'])
  const last = bodyValue(lead, ['last_name', 'lastName', 'lastname', 'LastName', 'lname', 'profile.last_name', 'profile.lastName'])

  return [first, last].filter(Boolean).join(' ') || bodyValue(lead, ['full_name', 'fullName', 'name', 'Name'])
}

export const leadEmail = (lead: DummyLead): string => bodyValue(lead, ['email', 'Email', 'profile.email'])

export const leadPhone = (lead: DummyLead): string =>
  bodyValue(lead, ['phone', 'fullphone', 'Phone', 'PhoneNumber', 'phone_number', 'phoneNumber', 'profile.phone'])

export function leadCountry(lead: DummyLead): string {
  const code = bodyValue(lead, ['country_code', 'countryCode', 'CountryCode', 'country', 'Country', 'profile.country']).toUpperCase()

  return /^[A-Z]{2}$/.test(code) ? code : ''
}

async function call<T>(method: string, path: string, body?: unknown): Promise<T> {
  const response = await fetch(`${trackingDummyUrl()}${path}`, {
    method,
    credentials: 'omit',
    headers: { Accept: 'application/json', ...(body === undefined ? {} : { 'Content-Type': 'application/json' }) },
    body: body === undefined ? undefined : JSON.stringify(body),
  })
  const data = await response.json().catch(() => null) as { data?: T, error_message?: string, message?: string } | null
  if (!response.ok) {
    throw new Error(data?.error_message ?? data?.message ?? `Request failed: ${response.status}`)
  }

  return (data?.data ?? data) as T
}

export const trackingDummy = {
  leads: () => call<DummyLead[]>('GET', '/leads'),
  contracts: () => call<DummyContract[]>('GET', '/v1/adapter-contract'),
  saveContract: (slug: string, contract: DummyContractDto) =>
    call<DummyContract>('PUT', `/v1/adapter-contract/${encodeURIComponent(slug)}`, contract),
  setStatus: (id: number, status: string) => call<DummyLead>('PUT', `/v1/leads/${id}/status`, { status }),
  setDeposited: (id: number, deposited: boolean) => call<DummyLead>('PUT', `/v1/leads/${id}/deposited`, { deposited }),
}
