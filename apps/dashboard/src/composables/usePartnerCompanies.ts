import { computed, ref } from 'vue'
import { api } from '@/api'

export interface PartnerCompany {
  id: string
  email: string
  company: string
}

interface OrgUser {
  id: string
  email: string
  role: string
  company: string
}

const partners = ref<PartnerCompany[]>([])
const loaded = ref(false)

async function load(): Promise<void> {
  const response = await api('/users')
  if (!response.ok) {
    return
  }
  const body = await response.json() as { items?: OrgUser[] }
  partners.value = (body.items ?? [])
    .filter((user) => user.role === 'partner')
    .map((user) => ({ id: user.id, email: user.email, company: user.company }))
    .sort((left, right) => (left.company || left.email).localeCompare(right.company || right.email))
  loaded.value = true
}

export function usePartnerCompanies() {
  const items = computed(() => partners.value.map((partner) => ({
    value: partner.id,
    title: partner.company ? `${partner.company} (${partner.email})` : partner.email,
  })))

  async function ensure(): Promise<void> {
    if (!loaded.value) {
      await load()
    }
  }

  return { partners, items, ensure }
}
