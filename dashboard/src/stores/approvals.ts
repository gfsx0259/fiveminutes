import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api, apiPost } from '@/api'
import type { CapApprovalItem, CapApprovalsSummary } from '@/components/admin/approvals/approvalsModel'

const emptySummary = (): CapApprovalsSummary => ({
  waiting: 0,
  averageRisk: null,
  approvedThisWeek: 0,
  rejectedThisWeek: 0,
  oldestWaitingMs: null,
  highRisk: 0,
})

export const useApprovalsStore = defineStore('approvals', () => {
  const caps = ref<CapApprovalItem[]>([])
  const summary = ref<CapApprovalsSummary>(emptySummary())
  const loading = ref(false)
  const error = ref('')
  const acting = ref('')

  async function loadCaps(): Promise<void> {
    loading.value = true
    error.value = ''
    try {
      const response = await api('/approvals/caps')
      const body = await response.json() as {
        summary?: CapApprovalsSummary
        items?: CapApprovalItem[]
        error?: string
      }
      if (!response.ok) {
        error.value = typeof body.error === 'string' ? body.error : `Failed to load cap requests: ${response.status}`
        return
      }
      summary.value = body.summary ?? emptySummary()
      caps.value = body.items ?? []
    } catch {
      error.value = 'Failed to load cap requests'
    } finally {
      loading.value = false
    }
  }

  async function decide(id: string, action: 'approve' | 'reject'): Promise<void> {
    acting.value = id
    error.value = ''
    try {
      await apiPost(`/offers/${id}/${action}`, {})
      caps.value = caps.value.filter((item) => item.id !== id)
      summary.value = {
        ...summary.value,
        waiting: Math.max(0, summary.value.waiting - 1),
        approvedThisWeek: summary.value.approvedThisWeek + (action === 'approve' ? 1 : 0),
        rejectedThisWeek: summary.value.rejectedThisWeek + (action === 'reject' ? 1 : 0),
        highRisk: caps.value.filter((item) => item.risk.level === 'high').length,
        averageRisk: caps.value.length
          ? Math.round(caps.value.reduce((sum, item) => sum + item.risk.score, 0) / caps.value.length)
          : null,
        oldestWaitingMs: caps.value.length
          ? Math.max(...caps.value.map((item) => item.waitingMs))
          : null,
      }
    } catch (caught) {
      error.value = caught instanceof Error ? caught.message : `Failed to ${action} offer`
      throw caught
    } finally {
      acting.value = ''
    }
  }

  function refreshWaiting(now: number): void {
    caps.value = caps.value.map((item) => ({
      ...item,
      waitingMs: Math.max(0, now - Date.parse(item.createdAt)),
    }))
    summary.value = {
      ...summary.value,
      oldestWaitingMs: caps.value.length
        ? Math.max(...caps.value.map((item) => item.waitingMs))
        : null,
    }
  }

  return { caps, summary, loading, error, acting, loadCaps, decide, refreshWaiting }
})
