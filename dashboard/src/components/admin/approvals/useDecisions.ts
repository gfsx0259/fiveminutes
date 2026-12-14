import { attempt } from '@/components/admin/attempt'
import type { CheckPair, DecidedItem } from '@/components/admin/approvals/approvalsModel'
import { showToast } from '@/composables/useToast'
import { useDeskStore } from '@/stores/desk'

export function useDecisions() {
  const desk = useDeskStore()

  async function markChecked(pair: CheckPair, note: string): Promise<boolean> {
    const saved = await attempt(() => desk.markChecked(pair.key, note))
    if (saved) showToast({ title: `${pair.left.name} and ${pair.right.name} checked`, lines: ['You can undo it in Decided.'] })
    return saved
  }

  async function undo(item: DecidedItem): Promise<void> {
    const undone = await attempt(() => {
      if (item.kind === 'cap') return desk.undoCap(item.id)
      if (item.kind === 'wallet') return desk.decideWallet(item.id, 'pending')
      return desk.reopenCheck(item.id)
    }, 'Not undone')
    if (undone) showToast({ title: 'Decision undone', lines: ['It is waiting for a decision again.'] })
  }

  return { markChecked, undo }
}
