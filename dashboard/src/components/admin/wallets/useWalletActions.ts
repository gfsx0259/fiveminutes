import { ref } from 'vue'
import { confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'
import { journal, journalKey } from '@/components/admin/approvals/decisionLog'
import { accountTarget, flaggedWallets, shortAddress, type WalletRow } from '@/components/admin/wallets/walletModel'

const rejecting = ref<WalletRow | null>(null)

export function useWalletActions() {
  const demo = useAdminDemoStore()
  const session = useSessionStore()

  function record(row: WalletRow, note: string): void {
    journal.set(journalKey('wallet', row.id), { kind: 'wallet', id: row.id, at: Date.now(), by: session.payload?.user?.email ?? 'admin', prevStage: null, prevCapPerDay: null, note })
  }

  async function approve(row: WalletRow): Promise<void> {
    const shared = row.sharedWith.map((item) => item.name).join(', ')
    const ok = await confirmAction({
      title: 'Approve this payout wallet?',
      text: shared
        ? `${row.account.name} will be able to withdraw to ${shortAddress(row.address)} without further approval. The same address is used by ${shared}: make sure it is checked.`
        : `${row.account.name} will be able to withdraw to ${shortAddress(row.address)} without further approval.`,
      confirmLabel: 'Approve wallet',
    })
    if (!ok) return
    demo.decideWallet(row.account.id, row.id, 'verified')
    if (row.wallet.state !== 'verified') return
    record(row, '')
    showToast({ title: `Wallet of ${row.account.name} approved`, lines: ['You can undo it in Decided.'] })
  }

  function startReject(row: WalletRow): void {
    rejecting.value = row
  }

  function reject(reason: string): void {
    const row = rejecting.value
    rejecting.value = null
    if (!row) return
    demo.decideWallet(row.account.id, row.id, 'rejected', reason)
    if (row.wallet.state !== 'rejected') return
    record(row, reason)
    showToast({ title: `Wallet of ${row.account.name} rejected`, lines: ['You can undo it in Decided.'] })
  }

  async function toggleSuspicious(row: WalletRow): Promise<void> {
    const marked = flaggedWallets.has(row.id)
    const ok = await confirmAction({
      title: marked ? 'Remove the suspicious mark?' : 'Mark this wallet as suspicious?',
      text: marked
        ? `${shortAddress(row.address)} will look like any other wallet again.`
        : `${shortAddress(row.address)} stays usable, but other managers will see the mark. Nothing is blocked automatically.`,
      confirmLabel: marked ? 'Remove mark' : 'Mark as suspicious',
      danger: !marked,
    })
    if (!ok) return
    if (marked) flaggedWallets.delete(row.id)
    else flaggedWallets.add(row.id)
    demo.log('security', `${marked ? 'Removed the suspicious mark from' : 'Marked as suspicious'} wallet ${shortAddress(row.address)} of ${row.account.name}`, accountTarget(row.account))
    showToast(marked ? 'Mark removed' : 'Wallet marked as suspicious')
  }

  return { rejecting, approve, startReject, reject, toggleSuspicious }
}
