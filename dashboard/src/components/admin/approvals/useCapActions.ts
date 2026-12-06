import { ref } from 'vue'
import { showToast } from '@/composables/useToast'
import { accountTarget } from '@/components/admin/wallets/walletModel'
import type { CapRequest } from '@/components/admin/approvals/approvalsModel'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'

export function useCapActions() {
  const demo = useAdminDemoStore()
  const session = useSessionStore()
  const deciding = ref<{ request: CapRequest, reject: boolean } | null>(null)

  function by(): string {
    return session.payload?.user?.email ?? 'admin'
  }

  function approve(request: CapRequest, reason: string, size: number | null): void {
    const { cap, account } = request
    const before = cap.capPerDay
    if (size !== null) cap.capPerDay = size
    cap.status = 'approved'
    cap.decidedBy = by()
    cap.decisionNote = reason
    const offer = `${cap.country} ${cap.vertical} ${cap.model}`
    demo.log(
      'marketplace',
      `Approved a cap of ${cap.capPerDay} a day for ${account.name}: ${offer}${reason ? `. ${reason}` : ''}`,
      accountTarget(account),
      size !== null ? [{ field: 'Cap per day', from: String(before), to: String(size) }] : [],
    )
    showToast(size !== null ? `Approved ${size} a day for ${account.name}` : `Cap approved for ${account.name}`)
    deciding.value = null
  }

  function decline(request: CapRequest, reason: string): void {
    const { cap, account } = request
    cap.status = 'rejected'
    cap.decidedBy = by()
    cap.decisionNote = reason
    demo.log('marketplace', `Rejected a cap of ${cap.capPerDay} a day for ${account.name}: ${cap.country} ${cap.vertical} ${cap.model}. ${reason}`, accountTarget(account))
    showToast(`Cap of ${account.name} rejected`)
    deciding.value = null
  }

  return { deciding, approve, decline }
}
