import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api, apiPost } from '@/api'
import type { FundsOverview, FundsRequest } from '@/funds'
import { useSessionStore } from '@/stores/session'
import { useWalletStore } from '@/stores/wallet'

export const useFundsStore = defineStore('funds', () => {
  const session = useSessionStore()
  const overview = ref<FundsOverview | null>(null)
  const loading = ref(false)
  const error = ref('')

  function apply(data: FundsOverview): void {
    overview.value = data
    if (session.payload?.user) {
      session.payload.user.balanceCents = data.balanceCents
    }
  }

  async function load(): Promise<void> {
    loading.value = true
    error.value = ''
    try {
      const response = await api('/wallet/funds')
      const data = await response.json() as FundsOverview & { error?: string }
      if (!response.ok) throw new Error(data.error ?? `Request failed: ${response.status}`)
      apply(data)
    } catch (failure) {
      error.value = failure instanceof Error ? failure.message : 'Failed to load the balance'
    } finally {
      loading.value = false
    }
  }

  async function send(path: string, body: unknown): Promise<FundsRequest> {
    const data = await apiPost<FundsOverview & { request: FundsRequest }>(path, body)
    apply(data)
    void useWalletStore().load()
    return data.request
  }

  function deposit(body: { amount_cents: number, method: string, reference: string, sender: string, comment: string }): Promise<FundsRequest> {
    return send('/wallet/funds/deposit', body)
  }

  function withdraw(body: { amount_cents: number, method: string, destination: string, comment: string }): Promise<FundsRequest> {
    return send('/wallet/funds/withdraw', body)
  }

  function cancel(id: string): Promise<FundsRequest> {
    return send(`/wallet/funds/${id}/cancel`, {})
  }

  return { overview, loading, error, load, deposit, withdraw, cancel }
})
