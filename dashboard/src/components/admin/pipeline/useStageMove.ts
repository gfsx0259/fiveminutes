import { computed, ref } from 'vue'
import type { AccountRole } from '@/desk'
import { attempt } from '@/components/admin/attempt'
import { STOPPED_STAGE } from '@/components/admin/pipeline/pipelineModel'
import { showToast } from '@/composables/useToast'
import { useDeskStore } from '@/stores/desk'

export interface StageSubject {
  id: string
  name: string
  role: AccountRole
  stage: string
}

export function useStageMove(after?: (subject: StageSubject, stageId: string) => void) {
  const desk = useDeskStore()
  const stopping = ref<StageSubject | null>(null)

  function titleOf(role: AccountRole, stageId: string): string {
    return desk.world.pipelines[role].find((stage) => stage.id === stageId)?.title ?? stageId
  }

  async function undo(subject: StageSubject, from: string): Promise<void> {
    if (!await attempt(() => desk.moveStage(subject.id, from, 'Move undone'), 'Not undone')) return
    showToast(`${subject.name} is back in ${titleOf(subject.role, from)}`)
  }

  async function apply(subject: StageSubject, stageId: string, note: string): Promise<boolean> {
    const from = desk.account(subject.id)?.stage ?? subject.stage
    if (!await attempt(() => desk.moveStage(subject.id, stageId, note), `${subject.name} is not moved`)) return false
    showToast({
      title: `${subject.name} moved to ${titleOf(subject.role, stageId)}`,
      action: { label: 'Undo', run: () => { void undo(subject, from) } },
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
    void apply(subject, stageId, '')
  }

  async function confirmStop(reason: string): Promise<void> {
    const subject = stopping.value
    if (subject && await apply(subject, STOPPED_STAGE, reason)) stopping.value = null
  }

  const stopTitle = computed(() => (stopping.value ? titleOf(stopping.value.role, STOPPED_STAGE) : ''))

  return { stopping, stopTitle, request, confirmStop }
}
