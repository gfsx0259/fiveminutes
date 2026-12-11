import { showToast } from '@/composables/useToast'
import { journal, journalKey } from '@/components/admin/approvals/decisionLog'
import type { CheckPair, DecidedItem } from '@/components/admin/approvals/approvalsModel'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'
import { accountTarget } from '@/components/admin/wallets/walletModel'

export function useDecisions() {
  const demo = useAdminDemoStore()
  const session = useSessionStore()

  function markChecked(pair: CheckPair, note: string): void {
    demo.markChecked(pair.key, note)
    if (!demo.world.checks.some((item) => item.key === pair.key)) return
    journal.set(journalKey('check', pair.key), { kind: 'check', id: pair.key, at: Date.now(), by: session.payload?.user?.email ?? 'admin', prevStage: null, prevCapPerDay: null, note })
    showToast({ title: `${pair.left.name} and ${pair.right.name} checked`, lines: ['You can undo it in Decided.'] })
  }

  function undo(item: DecidedItem): void {
    const entry = journal.get(item.key)
    const account = demo.account(item.accountId)
    if (!entry || !account) return
    if (item.kind === 'cap') {
      const cap = account.caps.find((candidate) => candidate.id === item.id)
      if (!cap || cap.status === 'pending') return
      cap.status = 'pending'
      cap.decidedBy = null
      cap.decisionNote = ''
      if (entry.prevCapPerDay !== null) cap.capPerDay = entry.prevCapPerDay
      demo.log('marketplace', `Undid the decision on a cap request: ${item.title}`, accountTarget(account))
      if (entry.prevStage && account.stage !== entry.prevStage) demo.moveStage(account.id, entry.prevStage, 'Cap decision undone')
    } else if (item.kind === 'wallet') {
      const wallet = account.wallets.find((candidate) => candidate.id === item.id)
      if (!wallet || wallet.state === 'pending') return
      wallet.state = 'pending'
      wallet.verifiedBy = null
      demo.log('money', `Undid the decision on a payout wallet of ${account.name}`, accountTarget(account), [{ field: 'Wallet', from: item.approved ? 'Verified' : 'Rejected', to: 'Waiting for approval' }])
    } else {
      const index = demo.world.checks.findIndex((candidate) => candidate.key === item.id)
      if (index < 0) return
      demo.world.checks.splice(index, 1)
      demo.log('security', `Undid the check of ${account.name} and ${demo.account(item.otherId)?.name ?? 'another company'}`, accountTarget(account))
    }
    journal.delete(item.key)
    showToast({ title: 'Decision undone', lines: ['It is waiting for a decision again.'] })
  }

  return { markChecked, undo }
}
