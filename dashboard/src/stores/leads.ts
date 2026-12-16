import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { api } from '@/api'

export interface CabinetLead {
  uuid: string
  buyerId?: string
  buyerEmail?: string
  sellerId?: string | null
  sellerEmail?: string
  orderId?: string | null
  status?: string
  isDelivered?: boolean
  deliveryError?: boolean
  clientStatus?: string
  clientDeposit?: boolean
  clientRejected?: boolean
  rejectReason?: string
  phone: string
  email: string
  contactsHidden?: boolean
  firstName: string
  lastName: string
  country: string
  trafficSource: string
  age: string
  gender: string
  ip: string
  vertical: string
  meta?: Record<string, string>
  presetId?: string | null
  isTest?: boolean
  teamId?: string | null
  uniqId: string
  priceCents: number
  buyerNetCents?: number
  paid?: boolean
  platformFeeCents?: number
  partnerPriceCents?: number
  /** What the partner paid after a personal discount. Buyers and admins. */
  soldForCents?: number
  createdAt: string
  updatedAt: string
  soldAt: string | null
  liveInjectStatus?: string
  liveInjectDueAt?: string
  liveInjectOrderId?: string
  /** The order this lead was sold into. Present on a paged list, not on the unpaged journal. */
  order?: {
    id: string
    presetId: string
    paymentModel: string
    geo: string
    vertical: string
    trafficSource: string
    age: string
    gender: string
    priceCents: number
  } | null
}

export const HIDDEN_CONTACT = 'Hidden'

export interface LeadListQuery {
  page: number
  perPage: number
  from?: number
  to?: number
  review?: boolean
  lead?: string
  order?: string
  verticals?: string[]
  countries?: string[]
  traffics?: string[]
  statuses?: string[]
  phone?: string
  name?: string
  email?: string
  clientStatus?: string
  deposit?: 'yes' | 'no' | null
  partner?: string | null
  affiliate?: string | null
  /** JSON list of universal search rules. */
  search?: string
  sort?: string
  direction?: 'asc' | 'desc'
}

export interface LeadListPage {
  leads: CabinetLead[]
  total: number
  reviewCount?: number
  partners?: string[]
  affiliates?: string[]
}

function listParams(query: LeadListQuery): string {
  const params = new URLSearchParams()
  for (const [key, value] of Object.entries(query)) {
    if (value === undefined || value === null || value === '' || value === false) {
      continue
    }
    if (Array.isArray(value)) {
      if (value.length > 0) {
        params.set(key, value.join(','))
      }
      continue
    }
    params.set(key, value === true ? '1' : String(value))
  }
  return params.toString()
}

function withContacts(lead: CabinetLead): CabinetLead {
  return { ...lead, phone: lead.phone ?? '', email: lead.email ?? '' }
}

export const useLeadStore = defineStore('leads', () => {
  const leads = ref<CabinetLead[]>([])
  /** Statistics skip test leads: they only prove the integration works. */
  const counted = computed(() => leads.value.filter((lead) => lead.isTest !== true))
  const loading = ref(false)
  const error = ref('')

  async function load(): Promise<void> {
    loading.value = true
    error.value = ''
    try {
      const response = await api('/leads')
      if (response.status === 403) {
        error.value = 'This session does not belong to an organization. The journal opens for an affiliate or a partner of this organization.'
        return
      }
      if (!response.ok) {
        error.value = `Failed to load leads: ${response.status}`
        return
      }
      const body = await response.json() as { leads?: CabinetLead[] }
      leads.value = (body.leads ?? []).map(withContacts)
    } catch {
      error.value = 'Failed to load leads'
    } finally {
      loading.value = false
    }
  }

  async function loadOne(uuid: string): Promise<CabinetLead | null> {
    try {
      const response = await api(`/leads/${uuid}`)
      if (!response.ok) {
        return null
      }
      const body = await response.json() as { lead?: CabinetLead }
      return body.lead ? withContacts(body.lead) : null
    } catch {
      return null
    }
  }

  async function loadPage(query: LeadListQuery): Promise<LeadListPage> {
    const response = await api(`/leads?${listParams(query)}`)
    if (response.status === 403) {
      throw new Error('This session does not belong to an organization. The journal opens for an affiliate or a partner of this organization.')
    }
    if (!response.ok) {
      throw new Error(`Failed to load leads: ${response.status}`)
    }
    const body = await response.json() as LeadListPage
    return { ...body, leads: (body.leads ?? []).map(withContacts) }
  }

  return { leads, counted, loading, error, load, loadOne, loadPage }
})
