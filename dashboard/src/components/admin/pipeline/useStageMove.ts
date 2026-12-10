import { computed, ref } from 'vue'
import type { AccountRole } from '@/adminDemo'
import { STOPPED_STAGE } from '@/components/admin/pipeline/pipelineModel'
import { showToast } from '@/composables/useToast'
import { useAdminDemoStore } from '@/stores/adminDemo'

export interface StageSubject {
  id: string
  name: string
  role: AccountRole
  stage: string
}

export function useStageMove(after?: (subject: StageSubject, stageId: string) => void) {
  const demo = useAdminDemoStore()
  const stopping = ref<StageSubject | null>(null)

  function titleOf(role: AccountRole, stageId: string): string {
    return demo.world.pipelines[role].find((stage) => stage.id === stageId)?.title ?? stageId
  }

  function undo(subject: StageSubject, from: string, since: number | null): void {
    if (!demo.moveStage(subject.id, from, 'Move undone')) return
    const account = demo.account(subject.id)
    if (account && since !== null) {
      account.stageSince = since
      account.stageHistory.splice(-2)
    }
    showToast(`${subject.name} is back in ${titleOf(subject.role, from)}`)
  }

  function apply(subject: StageSubject, stageId: string, note: string): boolean {
    const account = demo.account(subject.id)
    const from = account?.stage ?? subject.stage
    const since = account?.stageSince ?? null
    if (!demo.moveStage(subject.id, stageId, note)) return false
    showToast({
      title: `${subject.name} moved to ${titleOf(subject.role, stageId)}`,
      action: { label: 'Undo', run: () => undo(subject, from, since) },
    })
    after?.(subject, stageId)
    return true
  }

  function request(subject: StageSubject, stageId: string): void {
    if (stageId === subject.stage) return
    if (stageId === STOPPED_STAGE) {
      stopping.value = subject
      return
    }
    apply(subject, stageId, '')
  }

  function confirmStop(reason: string): void {
    const subject = stopping.value
    stopping.value = null
    if (subject) apply(subject, STOPPED_STAGE, reason)
  }

  const stopTitle = computed(() => (stopping.value ? titleOf(stopping.value.role, STOPPED_STAGE) : ''))

  return { stopping, stopTitle, request, confirmStop }
}
