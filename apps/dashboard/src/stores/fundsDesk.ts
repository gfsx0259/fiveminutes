import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { api, apiPost, apiPut } from '@/api'
import type { FundsDesk, FundsMethod } from '@/funds'

export const useFundsDeskStore = defineStore('fundsDesk', () => {
  const desk = ref<FundsDesk | null>(null)
  const loading = ref(false)
  const error = ref('')

  const pending = computed(() => (desk.value?.requests ?? []).filter((request) => request.status === 'pending'))

  async function load(): Promise<void> {
    loading.value = true
    error.value = ''
    try {
      const response = await api('/funds')
      const data = await response.json() as FundsDesk & { error?: string }
      if (!response.ok) throw new Error(data.error ?? `Request failed: ${response.status}`)
      desk.value = data
    } catch (failure) {
      error.value = failure instanceof Error ? failure.message : 'Failed to load balances'
    } finally {
      loading.value = false
    }
  }

  async function resolve(id: string, action: 'approve' | 'paid' | 'reject', body: { amount_cents?: number, reference?: string, note?: string }): Promise<void> {
    desk.value = await apiPost<FundsDesk>(`/funds/${id}/${action}`, body)
  }

  async function saveDetails(details: Record<string, string>): Promise<void> {
    const data = await apiPut<{ methods: FundsMethod[] }>('/funds/details', details)
    if (desk.value) desk.value.methods = data.methods
  }

  return { desk, loading, error, pending, load, resolve, saveDetails }
})
