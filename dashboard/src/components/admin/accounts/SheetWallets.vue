<template>
  <p class="sheet-wallets__rule">
    <v-icon icon="mdi-shield-check-outline" size="18" />
    <span>A new payout wallet waits for a manager. Withdrawals to a verified wallet need no further approval.</span>
    <UiButton variant="ghost" icon="mdi-arrow-right" :to="`/wallets?account=${account.id}`">All wallets</UiButton>
  </p>

  <section v-for="group in groups" :key="group.direction" class="sheet-wallets__card">
    <header>
      <h3>{{ group.title }}</h3>
      <p>{{ group.text }}</p>
    </header>
    <ul v-if="group.items.length">
      <li v-for="wallet in group.items" :key="wallet.id">
        <span class="sheet-wallets__icon"><v-icon :icon="group.icon" size="18" /></span>
        <span class="sheet-wallets__what">
          <CopyableText class="sheet-wallets__address" :text="wallet.address" toast-label="Wallet address">{{ shortAddress(wallet.address) }}</CopyableText>
          <small>{{ wallet.network }} · added {{ stamp(wallet.addedAt) }}</small>
          <small v-if="wallet.state !== 'pending'">{{ wallet.state === 'verified' ? 'Verified' : 'Rejected' }} by {{ personName(demo.world, wallet.verifiedBy ?? '') }}</small>
        </span>
        <StatusChip :status="wallet.state" :tone="STATE_VIEW[wallet.state].tone" :label="STATE_VIEW[wallet.state].label" />
        <span v-if="wallet.state === 'pending' && wallet.direction === 'out'" class="sheet-wallets__actions">
          <UiButton icon="mdi-check" @click="decide(wallet, 'verified')">Approve</UiButton>
          <UiButton variant="outline" icon="mdi-close" @click="decide(wallet, 'rejected')">Reject</UiButton>
        </span>
      </li>
    </ul>
    <UiEmpty v-else :icon="group.icon" :title="group.emptyTitle" :text="group.emptyText" compact plain />
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { DemoAccount, DemoWallet } from '@/adminDemo'
import { accountTarget, personName } from '@/components/admin/accounts/accountFacts'
import CopyableText from '@/components/CopyableText.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { stamp } from '@/dates'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'

const STATE_VIEW: Record<DemoWallet['state'], { label: string, tone: string }> = {
  verified: { label: 'Verified', tone: 'success' },
  pending: { label: 'Waiting for approval', tone: 'warning' },
  rejected: { label: 'Rejected', tone: 'error' },
}

const props = defineProps<{
  account: DemoAccount
}>()

const demo = useAdminDemoStore()
const session = useSessionStore()

const groups = computed(() => {
  const partner = props.account.role === 'partner'
  return [
    {
      direction: 'in',
      title: 'Top-up wallets',
      text: partner ? 'Where this company sends money to fill its balance.' : 'Wallets this company paid in from.',
      icon: 'mdi-arrow-bottom-left',
      emptyTitle: 'No top-up wallets',
      emptyText: 'They appear after the first top-up.',
      items: props.account.wallets.filter((wallet) => wallet.direction === 'in'),
    },
    {
      direction: 'out',
      title: 'Payout wallets',
      text: 'Where withdrawals are sent. Each new wallet is approved once.',
      icon: 'mdi-arrow-top-right',
      emptyTitle: 'No payout wallets',
      emptyText: partner ? 'Partners usually only top up.' : 'The affiliate adds one in their cabinet before the first withdrawal.',
      items: props.account.wallets.filter((wallet) => wallet.direction === 'out'),
    },
  ]
})

function shortAddress(address: string): string {
  return address.length > 22 ? `${address.slice(0, 10)}…${address.slice(-8)}` : address
}

async function decide(wallet: DemoWallet, state: 'verified' | 'rejected'): Promise<void> {
  const approve = state === 'verified'
  const yes = await confirmAction({
    title: approve ? 'Approve this payout wallet?' : 'Reject this payout wallet?',
    text: approve
      ? `Withdrawals of ${props.account.name} to ${shortAddress(wallet.address)} need no further approval from now on.`
      : `${props.account.name} cannot withdraw to ${shortAddress(wallet.address)}. They can add another wallet.`,
    confirmLabel: approve ? 'Approve wallet' : 'Reject wallet',
    danger: !approve,
  })
  if (!yes) return
  const actor = session.payload?.user?.email ?? 'admin'
  wallet.state = state
  wallet.verifiedBy = actor
  demo.log('security', `${approve ? 'Approved' : 'Rejected'} the payout wallet ${shortAddress(wallet.address)}`, accountTarget(props.account), [{ field: 'Wallet', from: 'Waiting for approval', to: STATE_VIEW[state].label }])
  showToast(approve ? 'Wallet approved' : 'Wallet rejected')
}
</script>

<style scoped>
.sheet-wallets__rule {
  align-items: center;
  background: #f8f7ff;
  border-radius: 12px;
  color: var(--lm-foreground);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 8px 10px;
  line-height: 1.45;
  margin: 0;
  padding: 10px 14px;
}

.sheet-wallets__rule .v-icon {
  color: var(--lm-primary);
  flex: 0 0 auto;
}

.sheet-wallets__rule span {
  flex: 1 1 220px;
  min-width: 0;
}

.sheet-wallets__card {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 14px 16px;
}

.sheet-wallets__card h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.sheet-wallets__card header p {
  color: var(--lm-muted);
  font-size: 12.5px;
  margin: 2px 0 0;
}

.sheet-wallets__card ul {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 0;
  padding: 0;
}

.sheet-wallets__card li {
  align-items: center;
  border-top: 1px solid var(--lm-lavender);
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  padding: 10px 0;
}

.sheet-wallets__icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 10px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: 0 0 34px;
  height: 34px;
  justify-content: center;
}

.sheet-wallets__what {
  display: flex;
  flex: 1 1 140px;
  flex-direction: column;
  gap: 1px;
  min-width: 0;
}

.sheet-wallets__address {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 13px;
  font-weight: 600;
}

.sheet-wallets__what small {
  color: var(--lm-muted);
  font-size: 12px;
}

.sheet-wallets__actions {
  display: flex;
  flex: 1 1 100%;
  gap: 8px;
  justify-content: flex-end;
}
</style>
