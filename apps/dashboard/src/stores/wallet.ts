import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/api'

export interface WalletTransaction {
  id: string
  kind: string
  direction: 'credit' | 'debit'
  amountCents: number
  balanceAfterCents?: number
  leadUuid: string | null
  orderId: string | null
  createdAt: string
}

export const useWalletStore = defineStore('wallet', () => {
  const transactions = ref<WalletTransaction[]>([])
  const loading = ref(false)
  const error = ref('')

  async function load(): Promise<void> {
    loading.value = true
    try {
      const response = await api('/wallet/transactions')
      if (!response.ok) {
        error.value = `Failed to load wallet history: ${response.status}`
        return
      }
      const body = await response.json() as { transactions?: WalletTransaction[] }
      transactions.value = body.transactions ?? []
    } catch {
      error.value = 'Failed to load wallet history'
    } finally {
      loading.value = false
    }
  }

  return { transactions, loading, error, load }
})
