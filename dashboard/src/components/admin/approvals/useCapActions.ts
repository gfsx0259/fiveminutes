import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { attempt } from '@/components/admin/attempt'
import type { CapRequest } from '@/components/admin/approvals/approvalsModel'
import { showToast } from '@/composables/useToast'
import { useDeskStore } from '@/stores/desk'

export function useCapActions() {
  const desk = useDeskStore()
  const router = useRouter()
  const deciding = ref<{ request: CapRequest, reject: boolean } | null>(null)

  async function approve(request: CapRequest, reason: string, size: number | null): Promise<void> {
    const { cap, account } = request
    if (!await attempt(() => desk.decideCap(cap.id, 'approved', reason, size ?? undefined), 'The cap is not approved')) return
    deciding.value = null
    const stageId = desk.account(account.id)?.stage ?? account.stage
    const moved = stageId !== account.stage
    const stage = desk.world.pipelines[account.role].find((item) => item.id === stageId)?.title ?? stageId
    showToast({
      title: size !== null ? `Approved ${size} a day for ${account.name}` : `Cap approved for ${account.name}`,
      lines: moved ? [`${account.name} moved to ${stage} in the pipeline.`] : ['You can undo it in Decided until the first lead comes.'],
      action: moved ? { label: 'Open pipeline', run: () => { void router.push(`/pipeline?type=${account.role === 'buyer' ? 'affiliate' : 'partner'}`) } } : undefined,
    })
  }

  async function decline(request: CapRequest, reason: string): Promise<void> {
    const { cap, account } = request
    if (!await attempt(() => desk.decideCap(cap.id, 'rejected', reason), 'The cap is not rejected')) return
    deciding.value = null
    showToast({ title: `Cap of ${account.name} rejected`, lines: ['You can undo it in Decided.'] })
  }

  return { deciding, approve, decline }
}
