import { defineStore } from 'pinia'
import { ref } from 'vue'
import { trackingDummy, type DummyContract, type DummyContractDto, type DummyLead } from '@/trackingDummy'

function messageOf(error: unknown): string {
  if (error instanceof TypeError) return 'Tracking dummy is not reachable'

  return error instanceof Error ? error.message : 'Request failed'
}

export const useTrackingDummyStore = defineStore('trackingDummy', () => {
  const leads = ref<DummyLead[]>([])
  const contracts = ref<DummyContract[]>([])
  const loadingLeads = ref(false)
  const loadingContracts = ref(false)
  const saving = ref(false)
  const error = ref('')

  async function loadLeads(): Promise<void> {
    loadingLeads.value = true
    error.value = ''
    try {
      leads.value = (await trackingDummy.leads()) ?? []
    } catch (failure) {
      error.value = messageOf(failure)
    } finally {
      loadingLeads.value = false
    }
  }

  async function loadContracts(): Promise<void> {
    loadingContracts.value = true
    error.value = ''
    try {
      contracts.value = (await trackingDummy.contracts()) ?? []
    } catch (failure) {
      error.value = messageOf(failure)
    } finally {
      loadingContracts.value = false
    }
  }

  /** Throws the message when the dummy refuses, so the dialog can show it and stay open. */
  async function saveContract(slug: string, contract: DummyContractDto): Promise<void> {
    saving.value = true
    try {
      await trackingDummy.saveContract(slug, contract)
    } catch (failure) {
      throw new Error(messageOf(failure))
    } finally {
      saving.value = false
    }
    await loadContracts()
  }

  async function changeLead(id: number, change: () => Promise<DummyLead>): Promise<void> {
    error.value = ''
    try {
      const updated = await change()
      leads.value = leads.value.map((lead) => (lead.id === id ? { ...lead, ...updated } : lead))
    } catch (failure) {
      error.value = messageOf(failure)
    }
  }

  const setStatus = (id: number, status: string): Promise<void> => changeLead(id, () => trackingDummy.setStatus(id, status))

  const setDeposited = (id: number, deposited: boolean): Promise<void> =>
    changeLead(id, () => trackingDummy.setDeposited(id, deposited))

  return { leads, contracts, loadingLeads, loadingContracts, saving, error, loadLeads, loadContracts, saveContract, setStatus, setDeposited }
})
