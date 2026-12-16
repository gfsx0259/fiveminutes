import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api, apiDelete, apiPost, apiPut } from '@/api'
import { payload, type CrmAdapter, type CrmAdapterTestResult, type CrmCatalog, type CrmDraft, type CrmPreview } from '@/crmAdapters'

interface Listing {
  adapters: CrmAdapter[]
  catalog: CrmCatalog
}

export const useCrmAdapterStore = defineStore('crmAdapters', () => {
  const adapters = ref<CrmAdapter[]>([])
  const catalog = ref<CrmCatalog | null>(null)
  const loading = ref(false)
  const error = ref('')

  async function load(): Promise<void> {
    loading.value = true
    error.value = ''
    try {
      const response = await api('/crm-adapters')
      const data = await response.json() as Listing & { error?: string }
      if (!response.ok) {
        error.value = data.error ?? `Request failed: ${response.status}`
        return
      }
      adapters.value = data.adapters.sort((left, right) => left.name.localeCompare(right.name))
      catalog.value = data.catalog
    } catch {
      error.value = 'Network error'
    } finally {
      loading.value = false
    }
  }

  async function save(draft: CrmDraft): Promise<CrmAdapter> {
    const body = payload(draft)
    const saved = draft.id
      ? await apiPut<{ adapter: CrmAdapter }>(`/crm-adapters/${draft.id}`, body)
      : await apiPost<{ adapter: CrmAdapter }>('/crm-adapters', body)
    await load()
    return adapters.value.find((adapter) => adapter.id === saved.adapter.id) ?? saved.adapter
  }

  async function remove(id: string): Promise<void> {
    await apiDelete(`/crm-adapters/${id}`)
    await load()
  }

  async function preview(draft: CrmDraft, values: Record<string, string>): Promise<CrmPreview> {
    const body = payload(draft)
    return apiPost<CrmPreview>('/crm-adapters/preview', {
      fields: body.fields,
      push_schema: body.push_schema,
      pull_schema: body.pull_schema,
      values,
    })
  }

  async function test(draft: CrmDraft, values: Record<string, string>): Promise<CrmAdapterTestResult> {
    const body = payload(draft)
    return apiPost<CrmAdapterTestResult>('/crm-adapters/test', {
      fields: body.fields,
      push_schema: body.push_schema,
      pull_schema: body.pull_schema,
      values,
    })
  }

  return { adapters, catalog, loading, error, load, save, remove, preview, test }
})
