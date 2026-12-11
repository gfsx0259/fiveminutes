import { ref } from 'vue'
import { attempt } from '@/components/admin/attempt'
import { shortAddress, type WalletRow } from '@/components/admin/wallets/walletModel'
import { confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { useDeskStore } from '@/stores/desk'

const rejecting = ref<WalletRow | null>(null)

export function useWalletActions() {
  const desk = useDeskStore()

  async function approve(row: WalletRow): Promise<void> {
    const shared = row.sharedWith.map((item) => item.name).join(', ')
    const ok = await confirmAction({
      title: 'Approve this payout wallet?',
      text: shared
        ? `${row.account.name} will be able to withdraw to ${shortAddress(row.address)} without further approval. The same address is used by ${shared}: make sure it is checked.`
        : `${row.account.name} will be able to withdraw to ${shortAddress(row.address)} without further approval.`,
      confirmLabel: 'Approve wallet',
    })
    if (!ok || !await attempt(() => desk.decideWallet(row.id, 'verified'), 'The wallet is not approved')) return
    showToast({ title: `Wallet of ${row.account.name} approved`, lines: ['You can undo it in Decided.'] })
  }

  function startReject(row: WalletRow): void {
    rejecting.value = row
  }

  async function reject(reason: string): Promise<void> {
    const row = rejecting.value
    if (!row || !await attempt(() => desk.decideWallet(row.id, 'rejected', reason), 'The wallet is not rejected')) return
    rejecting.value = null
    showToast({ title: `Wallet of ${row.account.name} rejected`, lines: ['You can undo it in Decided.'] })
  }

  async function toggleSuspicious(row: WalletRow): Promise<void> {
    const marked = row.flagged
    const ok = await confirmAction({
      title: marked ? 'Remove the suspicious mark?' : 'Mark this wallet as suspicious?',
      text: marked
        ? `${shortAddress(row.address)} will look like any other wallet again.`
        : `${shortAddress(row.address)} stays usable, but other managers will see the mark. Nothing is blocked automatically.`,
      confirmLabel: marked ? 'Remove mark' : 'Mark as suspicious',
      danger: !marked,
    })
    if (!ok || !await attempt(() => desk.setSuspicious(row.id, !marked))) return
    showToast(marked ? 'Mark removed' : 'Wallet marked as suspicious')
  }

  return { rejecting, approve, startReject, reject, toggleSuspicious }
}
