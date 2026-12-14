import { ref } from 'vue'
import { showToast } from '@/composables/useToast'
import type { CapApprovalItem } from '@/components/admin/approvals/approvalsModel'
import { useApprovalsStore } from '@/stores/approvals'

export function useCapActions() {
  const approvals = useApprovalsStore()
  const deciding = ref<{ request: CapApprovalItem, reject: boolean } | null>(null)

  async function approve(request: CapApprovalItem, _reason: string): Promise<void> {
    try {
      await approvals.decide(request.id, 'approve')
      showToast(`Cap approved for ${request.buyer.email || 'affiliate'}`)
      deciding.value = null
    } catch {
      /* store sets error */
    }
  }

  async function decline(request: CapApprovalItem, _reason: string): Promise<void> {
    try {
      await approvals.decide(request.id, 'reject')
      showToast(`Cap of ${request.buyer.email || 'affiliate'} rejected`)
      deciding.value = null
    } catch {
      /* store sets error */
    }
  }

  return { deciding, approve, decline }
}
