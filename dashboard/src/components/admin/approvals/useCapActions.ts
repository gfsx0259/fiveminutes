import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { showToast } from '@/composables/useToast'
import { journal, journalKey } from '@/components/admin/approvals/decisionLog'
import type { CapRequest } from '@/components/admin/approvals/approvalsModel'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'

export function useCapActions() {
  const demo = useAdminDemoStore()
  const session = useSessionStore()
  const router = useRouter()
  const deciding = ref<{ request: CapRequest, reject: boolean } | null>(null)

  function by(): string {
    return session.payload?.user?.email ?? 'admin'
  }

  function approve(request: CapRequest, reason: string, size: number | null): void {
    const { cap, account } = request
    const prevStage = account.stage
    const prevCapPerDay = cap.capPerDay
    demo.decideCap(cap.id, 'approved', reason, size ?? undefined)
    deciding.value = null
    if (cap.status !== 'approved') return
    journal.set(journalKey('cap', cap.id), { kind: 'cap', id: cap.id, at: Date.now(), by: by(), prevStage, prevCapPerDay, note: reason })
    const moved = account.stage !== prevStage
    const stage = demo.world.pipelines[account.role].find((item) => item.id === account.stage)?.title ?? account.stage
    showToast({
      title: size !== null ? `Approved ${size} a day for ${account.name}` : `Cap approved for ${account.name}`,
      lines: moved ? [`${account.name} moved to ${stage} in the pipeline.`] : ['You can undo it in Decided.'],
      action: moved ? { label: 'Open pipeline', run: () => { void router.push(`/pipeline?type=${account.role === 'buyer' ? 'affiliate' : 'partner'}`) } } : undefined,
    })
  }

  function decline(request: CapRequest, reason: string): void {
    const { cap, account } = request
    const prevStage = account.stage
    const prevCapPerDay = cap.capPerDay
    demo.decideCap(cap.id, 'rejected', reason)
    deciding.value = null
    if (cap.status !== 'rejected') return
    journal.set(journalKey('cap', cap.id), { kind: 'cap', id: cap.id, at: Date.now(), by: by(), prevStage, prevCapPerDay, note: reason })
    showToast({ title: `Cap of ${account.name} rejected`, lines: ['You can undo it in Decided.'] })
  }

  return { deciding, approve, decline }
}
