import { ref } from 'vue'
import { confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'
import { accountTarget, flaggedWallets, shortAddress, STATE_TITLE, type WalletRow } from '@/components/admin/wallets/walletModel'

const rejecting = ref<WalletRow | null>(null)

export function useWalletActions() {
  const demo = useAdminDemoStore()
  const session = useSessionStore()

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
    row.wallet.state = 'verified'
    row.wallet.verifiedBy = session.payload?.user?.email ?? 'admin'
    demo.log('money', `Approved payout wallet ${shortAddress(row.address)} of ${row.account.name}`, accountTarget(row.account), [
      { field: 'Wallet', from: STATE_TITLE.pending, to: STATE_TITLE.verified },
    ])
    showToast(`Wallet of ${row.account.name} approved`)
  }

  function startReject(row: WalletRow): void {
    rejecting.value = row
  }

  function reject(reason: string): void {
    const row = rejecting.value
    rejecting.value = null
    if (!row) return
    row.wallet.state = 'rejected'
    row.wallet.verifiedBy = null
    demo.log('money', `Rejected payout wallet ${shortAddress(row.address)} of ${row.account.name}: ${reason}`, accountTarget(row.account), [
      { field: 'Wallet', from: STATE_TITLE.pending, to: STATE_TITLE.rejected },
    ])
    showToast(`Wallet of ${row.account.name} rejected`)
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
