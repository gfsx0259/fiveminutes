import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api, apiDelete, apiPost, apiPut } from '@/api'
import { payload, type CrmChoice, type CrmConnection, type CrmDelivery, type CrmDraft, type CrmPullResult, type CrmTestResult } from '@/crmConnections'

interface Listing {
  adapters: CrmChoice[]
  connections: CrmConnection[]
  deliveries: CrmDelivery[]
}

export const useCrmConnectionStore = defineStore('crmConnections', () => {
  const choices = ref<CrmChoice[]>([])
  const connections = ref<CrmConnection[]>([])
  const deliveries = ref<CrmDelivery[]>([])
  const loaded = ref(false)
  const error = ref('')

  async function load(): Promise<void> {
    error.value = ''
    try {
      const response = await api('/crm-connections')
      const data = await response.json() as Listing & { error?: string }
      if (!response.ok) {
        error.value = data.error ?? `Request failed: ${response.status}`
        return
      }
      choices.value = data.adapters
      connections.value = data.connections
      deliveries.value = data.deliveries
      loaded.value = true
    } catch {
      error.value = 'Network error'
    }
  }

  async function save(draft: CrmDraft): Promise<CrmConnection> {
    const body = payload(draft)
    const saved = draft.id
      ? await apiPut<{ connection: CrmConnection }>(`/crm-connections/${draft.id}`, body)
      : await apiPost<{ connection: CrmConnection }>('/crm-connections', body)
    await load()
    return connections.value.find((connection) => connection.id === saved.connection.id) ?? saved.connection
  }

  async function pause(id: string, active: boolean): Promise<void> {
    const response = await api(`/crm-connections/${id}`, { method: 'PATCH', body: JSON.stringify({ active }) })
    const data = await response.json() as { error?: string }
    if (!response.ok) {
      throw new Error(data.error ?? `Request failed: ${response.status}`)
    }
    await load()
  }

  async function remove(id: string): Promise<void> {
    await apiDelete(`/crm-connections/${id}`)
    await load()
  }

  async function test(id: string, dryRun: boolean): Promise<CrmTestResult> {
    return apiPost<CrmTestResult>(`/crm-connections/${id}/test`, { dry_run: dryRun })
  }

  async function pull(id: string): Promise<CrmPullResult> {
    try {
      return await apiPost<CrmPullResult>(`/crm-connections/${id}/pull`, {})
    } finally {
      await load()
    }
  }

  return { choices, connections, deliveries, loaded, error, load, save, pause, remove, test, pull }
})
