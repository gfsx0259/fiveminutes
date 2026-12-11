<template>
  <v-dialog
    :model-value="row !== null"
    class="wallet-sheet-dialog"
    content-class="wallet-sheet-overlay"
    :fullscreen="mobile"
    transition="slide-x-reverse-transition"
    @update:model-value="!$event && emit('close')"
  >
    <section v-if="row" class="wallet-sheet" :aria-label="`Wallet ${shortAddress(row.address)}`">
      <header class="wallet-sheet__head">
        <span class="wallet-sheet__badge"><v-icon icon="mdi-wallet-outline" size="24" /></span>
        <div class="wallet-sheet__title">
          <span>{{ row.network }} · {{ DIRECTION_TITLE[row.direction] }}</span>
          <WalletAddress :address="row.address" class="wallet-sheet__address" />
        </div>
        <button type="button" class="wallet-sheet__close" aria-label="Close" @click="emit('close')">
          <v-icon icon="mdi-close" size="20" />
        </button>
      </header>

      <div class="wallet-sheet__body">
        <div class="wallet-sheet__state">
          <WalletStateChip :state="row.state" />
          <b v-if="row.flagged" class="wallet-sheet__flag"><v-icon icon="mdi-flag" size="14" />Marked as suspicious</b>
        </div>

        <section v-if="pending" class="wallet-sheet__decision">
          <h3>Waiting for a manager</h3>
          <p>Until it is approved the company cannot withdraw to this address.</p>
          <ResponsibleLine kind="wallets" />
          <div class="wallet-sheet__buttons">
            <UiButton variant="outline" icon="mdi-close" @click="emit('reject', row)">Reject</UiButton>
            <UiButton icon="mdi-check" @click="emit('approve', row)">Approve</UiButton>
          </div>
        </section>

        <dl class="wallet-sheet__facts">
          <div>
            <dt>Owner</dt>
            <dd><AccountLink :id="row.account.id" /></dd>
          </div>
          <div>
            <dt>Added</dt>
            <dd>{{ stamp(row.addedAt) }}</dd>
          </div>
        </dl>

        <section class="wallet-sheet__block">
          <h3>Other companies on this address</h3>
          <ul v-if="row.sharedWith.length" class="wallet-sheet__shared">
            <li v-for="other in row.sharedWith" :key="other.id">
              <AccountLink :id="other.id" />
              <b v-if="other.status === 'blocked'">Blocked</b>
              <RouterLink :to="`/approvals?tab=checks`">Checks</RouterLink>
            </li>
          </ul>
          <p v-else class="wallet-sheet__none"><v-icon icon="mdi-check-circle-outline" size="16" />No other company uses this address.</p>
        </section>

        <section class="wallet-sheet__block">
          <h3>State history</h3>
          <ol class="wallet-sheet__history">
            <li v-for="event in history" :key="event.title" :data-tone="event.tone">
              <i aria-hidden="true" />
              <div>
                <strong>{{ event.title }}</strong>
                <small>{{ historyMeta(event) }}</small>
              </div>
            </li>
          </ol>
        </section>

        <section class="wallet-sheet__block">
          <h3>Transactions through this wallet</h3>
          <div v-if="row.usage.count" class="wallet-sheet__usage">
            <div><b>{{ row.usage.count }}</b><small>transactions</small></div>
            <div><b>{{ dollars(row.usage.totalCents / 100) }}</b><small>in total</small></div>
            <div><b>{{ stamp(row.usage.last?.at ?? 0) }}</b><small>last one</small></div>
          </div>
          <ul v-if="recent.length" class="wallet-sheet__entries">
            <li v-for="entry in recent" :key="entry.id">
              <span><strong>{{ ledgerTypeView(entry.type).label }}</strong><small>{{ stamp(entry.at) }}</small></span>
              <b :data-negative="entry.amountCents < 0">{{ dollars(entry.amountCents / 100) }}</b>
            </li>
          </ul>
          <p v-else class="wallet-sheet__none">No money has moved through this wallet yet.</p>
          <UiButton v-if="row.usage.count" variant="outline" icon="mdi-swap-horizontal" :to="`/ledger?wallet=${row.id}`" class="wallet-sheet__ledger">All transactions of this wallet</UiButton>
        </section>
      </div>

      <footer class="wallet-sheet__foot">
        <UiButton variant="ghost" :icon="row.flagged ? 'mdi-flag-off-outline' : 'mdi-flag-outline'" @click="emit('suspicious', row)">{{ row.flagged ? 'Clear suspicious mark' : 'Mark as suspicious' }}</UiButton>
        <UiButton @click="emit('close')">Close</UiButton>
      </footer>
    </section>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import AccountLink from '@/components/admin/AccountLink.vue'
import ResponsibleLine from '@/components/admin/approvals/ResponsibleLine.vue'
import { ledgerTypeView } from '@/components/admin/ledger/ledgerModel'
import WalletAddress from '@/components/admin/wallets/WalletAddress.vue'
import WalletStateChip from '@/components/admin/wallets/WalletStateChip.vue'
import { DIRECTION_TITLE, shortAddress, walletHistory, type WalletEvent, type WalletRow } from '@/components/admin/wallets/walletModel'
import UiButton from '@/components/ui/UiButton.vue'
import { stamp } from '@/dates'
import { dollars } from '@/money'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useViewport } from '@/viewport'

const props = defineProps<{
  row: WalletRow | null
}>()

const emit = defineEmits<{
  close: []
  approve: [row: WalletRow]
  reject: [row: WalletRow]
  suspicious: [row: WalletRow]
}>()

const demo = useAdminDemoStore()
const { mobile } = useViewport()

const pending = computed(() => props.row?.state === 'pending' && props.row.direction === 'out')
const history = computed(() => (props.row ? walletHistory(demo.world, props.row) : []))
const recent = computed(() => (props.row ? demo.world.ledger.filter((entry) => entry.walletId === props.row?.id).sort((left, right) => right.at - left.at).slice(0, 5) : []))

function nameOf(email: string): string {
  return demo.world.managers.find((manager) => manager.email === email)?.name ?? email
}

function historyMeta(event: WalletEvent): string {
  const when = event.at === null ? '' : stamp(event.at)
  const who = event.by ? `by ${nameOf(event.by)}` : ''
  return [when, who].filter(Boolean).join(' · ') || 'Time was not recorded'
}
</script>

<style scoped>
.wallet-sheet {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 18px;
  box-shadow: 0 20px 70px #10153533;
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  height: 100%;
  min-height: 0;
  overflow: hidden;
  width: 100%;
}

.wallet-sheet__head {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  flex: none;
  gap: 14px;
  padding: 20px 22px;
}

.wallet-sheet__badge {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 14px;
  color: var(--lm-primary);
  display: inline-flex;
  flex: none;
  height: 48px;
  justify-content: center;
  width: 48px;
}

.wallet-sheet__title {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.wallet-sheet__title span {
  color: var(--lm-muted);
  font-size: 13px;
}

.wallet-sheet__address {
  font-size: 15px;
}

.wallet-sheet__close {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  flex: none;
  height: 36px;
  justify-content: center;
  width: 36px;
}

.wallet-sheet__close:hover {
  background: var(--lm-lavender);
}

.wallet-sheet__body {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 18px;
  min-height: 0;
  overflow-y: auto;
  padding: 18px 22px;
}

.wallet-sheet__state {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.wallet-sheet__flag {
  align-items: center;
  background: #fde8ed;
  border-radius: 999px;
  color: #b3263f;
  display: inline-flex;
  font-size: 12px;
  gap: 4px;
  height: 24px;
  padding: 0 10px;
}

.wallet-sheet__decision {
  background: var(--yellow-soft);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 14px 16px;
}

.wallet-sheet__decision h3 {
  color: var(--yellow-strong);
  font-size: 14px;
  margin: 0;
}

.wallet-sheet__decision p {
  font-size: 13px;
  margin: 0;
}

.wallet-sheet__buttons {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
}

.wallet-sheet__facts {
  display: grid;
  gap: 10px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  margin: 0;
}

.wallet-sheet__facts div {
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  padding: 9px 12px;
}

.wallet-sheet__facts dt {
  color: var(--lm-muted);
  font-size: 12px;
}

.wallet-sheet__facts dd {
  font-size: 14px;
  font-weight: 600;
  margin: 0;
  min-width: 0;
}

.wallet-sheet__block h3 {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.02em;
  margin: 0 0 8px;
  text-transform: uppercase;
}

.wallet-sheet__none {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 13px;
  gap: 6px;
  margin: 0;
}

.wallet-sheet__shared,
.wallet-sheet__entries,
.wallet-sheet__history {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.wallet-sheet__shared li {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-size: 14px;
  gap: 8px;
}

.wallet-sheet__shared b {
  background: #fde8ed;
  border-radius: 999px;
  color: #b3263f;
  font-size: 11px;
  padding: 2px 8px;
}

.wallet-sheet__shared a {
  color: var(--lm-primary);
  font-size: 12.5px;
  margin-left: auto;
  text-decoration: none;
}

.wallet-sheet__history li {
  align-items: flex-start;
  display: flex;
  gap: 10px;
}

.wallet-sheet__history i {
  background: var(--lm-muted);
  border-radius: 50%;
  flex: none;
  height: 10px;
  margin-top: 5px;
  width: 10px;
}

.wallet-sheet__history [data-tone='good'] i {
  background: var(--success-strong);
}

.wallet-sheet__history [data-tone='bad'] i {
  background: #d6324f;
}

.wallet-sheet__history [data-tone='wait'] i {
  background: #e3a21a;
}

.wallet-sheet__history div,
.wallet-sheet__entries span {
  display: flex;
  flex-direction: column;
  gap: 1px;
}

.wallet-sheet__history small,
.wallet-sheet__entries small,
.wallet-sheet__usage small {
  color: var(--lm-muted);
  font-size: 12px;
}

.wallet-sheet__usage {
  display: grid;
  gap: 8px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  margin-bottom: 10px;
}

.wallet-sheet__usage div {
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  padding: 9px 12px;
}

.wallet-sheet__usage b {
  font-size: 15px;
  font-variant-numeric: tabular-nums;
}

.wallet-sheet__entries li {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  justify-content: space-between;
  padding-bottom: 8px;
}

.wallet-sheet__entries b {
  color: var(--success-strong);
  font-variant-numeric: tabular-nums;
}

.wallet-sheet__entries b[data-negative='true'] {
  color: var(--lm-foreground);
}

.wallet-sheet__ledger {
  margin-top: 10px;
}

.wallet-sheet__foot {
  align-items: center;
  border-top: 1px solid var(--lm-lavender);
  display: flex;
  flex: none;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: space-between;
  padding: 14px 22px;
}

@media (max-width: 600px) {
  .wallet-sheet__head,
  .wallet-sheet__body,
  .wallet-sheet__foot {
    padding-left: 16px;
    padding-right: 16px;
  }

  .wallet-sheet__usage {
    grid-template-columns: minmax(0, 1fr);
  }

  .wallet-sheet__buttons > * {
    flex: 1 1 0;
  }
}
</style>

<style>
.v-dialog.wallet-sheet-dialog {
  align-items: stretch;
  justify-content: flex-end;
}

.v-dialog.wallet-sheet-dialog > .v-overlay__content.wallet-sheet-overlay {
  height: calc(100dvh - 24px);
  margin: 12px;
  max-height: calc(100dvh - 24px);
  max-width: calc(100vw - 24px);
  width: 520px;
}

.v-dialog.wallet-sheet-dialog.v-dialog--fullscreen > .v-overlay__content.wallet-sheet-overlay {
  height: 100dvh;
  margin: 0;
  max-height: 100dvh;
  max-width: 100vw;
  width: 100vw;
}

.v-dialog.wallet-sheet-dialog.v-dialog--fullscreen .wallet-sheet {
  border: 0;
  border-radius: 0;
}
</style>
