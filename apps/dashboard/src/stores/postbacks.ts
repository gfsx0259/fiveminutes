import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api, apiDelete, apiPost, apiPut } from '@/api'
import type { Catalog, Delivery, Postback, PostbackDraft } from '@/postbacks'

interface Listing {
  catalog: Catalog
  postbacks: Postback[]
  deliveries: Delivery[]
}

function body(draft: PostbackDraft): Record<string, unknown> {
  return {
    name: draft.name,
    event: draft.event,
    method: draft.method,
    url: draft.url,
    headers: draft.headers.filter((header) => header.name.trim() !== ''),
    body: draft.method === 'POST' ? draft.body : '',
    filters: draft.filters,
    active: draft.active,
  }
}

export const usePostbackStore = defineStore('postbacks', () => {
  const catalog = ref<Catalog | null>(null)
  const postbacks = ref<Postback[]>([])
  const deliveries = ref<Delivery[]>([])
  const loading = ref(false)
  const error = ref('')

  async function load(): Promise<void> {
    loading.value = true
    error.value = ''
    try {
      const response = await api('/postbacks')
      const data = await response.json() as Listing & { error?: string }
      if (!response.ok) {
        error.value = data.error ?? `Request failed: ${response.status}`
        return
      }
      catalog.value = data.catalog
      postbacks.value = data.postbacks
      deliveries.value = data.deliveries
    } catch {
      error.value = 'Network error'
    } finally {
      loading.value = false
    }
  }

  async function save(draft: PostbackDraft): Promise<Postback> {
    const saved = draft.id
      ? await apiPut<{ postback: Postback }>(`/postbacks/${draft.id}`, body(draft))
      : await apiPost<{ postback: Postback }>('/postbacks', body(draft))
    await load()
    return postbacks.value.find((postback) => postback.id === saved.postback.id) ?? saved.postback
  }

  async function switchActive(id: string, active: boolean): Promise<void> {
    const response = await api(`/postbacks/${id}`, { method: 'PATCH', body: JSON.stringify({ active }) })
    const data = await response.json() as { error?: string }
    if (!response.ok) throw new Error(data.error ?? `Request failed: ${response.status}`)
    await load()
  }

  async function remove(id: string): Promise<void> {
    await apiDelete(`/postbacks/${id}`)
    await load()
  }

  async function test(id: string, leadUuid: string): Promise<Delivery> {
    const data = await apiPost<{ delivery: Delivery }>(`/postbacks/${id}/test`, { lead_uuid: leadUuid })
    await load()
    return data.delivery
  }

  async function resend(deliveryId: string): Promise<void> {
    await apiPost(`/postback-deliveries/${deliveryId}/resend`, {})
    await load()
  }

  return { catalog, postbacks, deliveries, loading, error, load, save, switchActive, remove, test, resend }
})
