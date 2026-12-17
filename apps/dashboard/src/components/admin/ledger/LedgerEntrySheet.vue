<template>
  <v-dialog :model-value="row !== null" max-width="560" scrollable @update:model-value="!$event && emit('close')">
    <v-card v-if="row" class="entry-sheet" rounded="xl">
      <header class="entry-sheet__head">
        <span class="entry-sheet__badge" :style="{ '--tone': view.color }"><v-icon :icon="view.icon" size="24" /></span>
        <div class="entry-sheet__heading">
          <span>{{ view.label }} · {{ stamp(row.at) }}</span>
          <strong :class="{ 'entry-sheet__in': row.amountCents > 0 }">{{ signedDollars(row.amountCents) }}</strong>
        </div>
        <span v-if="row.fresh" class="entry-sheet__new">New</span>
        <button type="button" class="entry-sheet__close" aria-label="Close" @click="emit('close')">
          <v-icon icon="mdi-close" size="20" />
        </button>
      </header>

      <section v-if="account" class="entry-sheet__account">
        <div class="entry-sheet__who">
          <AccountLink :id="account.id" class="entry-sheet__name" />
          <small>{{ roleTitle(account.role) }} · {{ account.email }}</small>
        </div>
        <StatusChip :status="account.status" :label="statusTitle" :tone="statusTone" />
        <dl class="entry-sheet__balances">
          <div>
            <dt>After this entry</dt>
            <dd>{{ centsText(row.balanceAfterCents) }}</dd>
          </div>
          <div>
            <dt>Balance now</dt>
            <dd><strong>{{ centsText(account.balanceCents) }}</strong></dd>
          </div>
        </dl>
      </section>

      <dl class="entry-sheet__facts">
        <div>
          <dt>Type</dt>
          <dd>{{ view.label }} <span class="entry-sheet__muted">· {{ view.note }}</span></dd>
        </div>
        <div v-if="row.catalogCents">
          <dt>Lead catalog price</dt>
          <dd>{{ centsText(row.catalogCents) }} <span v-if="row.leads" class="entry-sheet__muted">· {{ row.leads.toLocaleString('en-US') }} {{ row.leads === 1 ? 'lead' : 'leads' }}</span></dd>
        </div>
        <div v-else-if="row.leads">
          <dt>Leads</dt>
          <dd>{{ row.leads.toLocaleString('en-US') }} <span class="entry-sheet__muted">· {{ centsText(Math.round(Math.abs(row.amountCents) / row.leads)) }} per lead on average</span></dd>
        </div>
        <div v-if="row.catalogCents">
          <dt>Partner price</dt>
          <dd class="entry-sheet__fee">{{ centsText(effectiveCents) }} <span v-if="discountShare" class="entry-sheet__muted">(individual discount {{ discountShare }})</span></dd>
        </div>
        <div v-if="row.feeCents">
          <dt>Platform fee</dt>
          <dd class="entry-sheet__fee">{{ centsText(row.feeCents) }} <span class="entry-sheet__muted">({{ feeShare }})</span></dd>
        </div>
        <div v-if="row.wallet">
          <dt>{{ row.type === 'deposit' ? 'Paid from wallet' : 'Paid to wallet' }}</dt>
          <dd>
            <span class="entry-sheet__wallet">
              <LedgerWallet :row="row" />
              <span v-if="flagged" class="entry-sheet__warn">Not verified: this payout went to a wallet nobody approved.</span>
            </span>
          </dd>
        </div>
        <div v-if="manager">
          <dt>Account manager</dt>
          <dd><RouterLink :to="{ path: '/companies', query: { manager: manager.email } }" class="entry-sheet__manager">{{ manager.name }}</RouterLink></dd>
        </div>
        <div v-if="row.type === 'adjustment' && row.note">
          <dt>Reason</dt>
          <dd>“{{ row.note }}”</dd>
        </div>
        <div v-if="row.reference && row.reference !== row.note && !row.leads && !row.wallet">
          <dt>Reference</dt>
          <dd><CopyableText :text="row.reference" truncate max-width="100%" toast-label="Reference copied" /></dd>
        </div>
        <div v-if="row.type !== 'adjustment' && row.note">
          <dt>Note</dt>
          <dd>{{ row.note }}</dd>
        </div>
        <div>
          <dt>Done by</dt>
          <dd>
            <span class="entry-sheet__by">
              <v-icon :icon="row.by === 'System' ? 'mdi-robot-outline' : 'mdi-shield-account-outline'" size="15" />
              {{ row.by === 'System' ? 'System, automatically' : row.by }}
            </span>
          </dd>
        </div>
        <div>
          <dt>Entry ID</dt>
          <dd><CopyableText :text="row.id" truncate max-width="100%" toast-label="Entry ID copied" /></dd>
        </div>
      </dl>

      <nav class="entry-sheet__links" aria-label="Related">
        <button type="button" @click="emit('only', row.accountId)">
          <v-icon icon="mdi-format-list-bulleted" size="16" />All transactions of this account
        </button>
        <RouterLink v-if="row.wallet" :to="walletLink(row.wallet.id)"><v-icon icon="mdi-wallet-outline" size="16" />Wallet card</RouterLink>
        <RouterLink v-if="money" to="/balances"><v-icon icon="mdi-scale-balance" size="16" />Money requests</RouterLink>
        <RouterLink :to="{ path: '/activity', query: { account: row.accountId, category: 'money' } }"><v-icon icon="mdi-history" size="16" />Money activity</RouterLink>
      </nav>

      <footer class="entry-sheet__foot">
        <UiButton variant="outline" icon="mdi-plus-minus-variant" class="entry-sheet__adjust" @click="emit('adjust', row.accountId)">Adjust balance</UiButton>
        <UiButton @click="emit('close')">Close</UiButton>
      </footer>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import AccountLink from '@/components/admin/AccountLink.vue'
import LedgerWallet from '@/components/admin/ledger/LedgerWallet.vue'
import CopyableText from '@/components/CopyableText.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import { centsText, ledgerTypeView, roleTitle, signedDollars, unverifiedPayout, walletLink, type LedgerRow } from '@/components/admin/ledger/ledgerModel'
import { stamp } from '@/dates'
import { useDeskStore } from '@/stores/desk'
import { useSessionStore } from '@/stores/session'

const props = defineProps<{
  row: LedgerRow | null
}>()

const emit = defineEmits<{
  close: []
  adjust: [accountId: string]
  only: [accountId: string]
}>()

const desk = useDeskStore()
const session = useSessionStore()

const view = computed(() => ledgerTypeView(props.row?.type ?? 'charge'))
const account = computed(() => desk.account(props.row?.accountId))
const flagged = computed(() => (props.row ? unverifiedPayout(props.row) : false))
const manager = computed(() => {
  const email = account.value?.manager
  return email ? desk.world.managers.find((item) => item.email === email) ?? null : null
})
const money = computed(() => props.row?.type === 'deposit' || props.row?.type === 'withdrawal' || props.row?.type === 'withdrawal_return')

const statusTitle = computed(() => {
  const status = account.value?.status ?? 'active'
  return status.charAt(0).toUpperCase() + status.slice(1)
})

const statusTone = computed(() => {
  const status = account.value?.status
  if (status === 'active') return 'success'
  if (status === 'paused') return 'warning'
  if (status === 'blocked') return 'error'
  return 'lavender'
})

const effectiveCents = computed(() => {
  const row = props.row
  if (!row?.catalogCents) return 0
  return Math.max(0, row.catalogCents - row.discountCents)
})

const discountShare = computed(() => {
  const row = props.row
  if (!row?.discountCents || !row.catalogCents) return ''
  const share = (row.discountCents / row.catalogCents) * 100
  return `${share.toFixed(1)}%`
})

const feeShare = computed(() => {
  const row = props.row
  if (!row?.feeCents) return ''
  const base = row.type === 'charge' ? Math.abs(row.amountCents) : Math.abs(row.amountCents) + row.feeCents
  const share = base ? (row.feeCents / base) * 100 : 0
  const orgFee = session.payload?.user?.organization?.markupPercent ?? 10
  const ownFee = account.value?.role === 'buyer' ? account.value.markupPercent : null
  const individual = ownFee != null ? Math.abs(share - ownFee) < 0.2 : Math.abs(share - orgFee) >= 0.2
  const kind = individual ? 'individual fee' : 'global fee'
  const of = row.type === 'charge' ? 'of the charge' : 'of the lead value, kept before paying the affiliate'
  return `${kind}, ${share.toFixed(1)}% ${of}`
})
</script>

<style scoped>
.entry-sheet {
  padding: 22px 22px 20px !important;
}

.entry-sheet__head {
  align-items: center;
  display: flex;
  gap: 14px;
}

.entry-sheet__badge {
  align-items: center;
  background: color-mix(in srgb, var(--tone) 13%, #fff);
  border-radius: 14px;
  color: var(--tone);
  display: inline-flex;
  flex: 0 0 50px;
  height: 50px;
  justify-content: center;
}

.entry-sheet__heading {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.entry-sheet__heading span {
  color: var(--lm-muted);
  font-size: 13px;
}

.entry-sheet__heading strong {
  font-size: 24px;
  font-variant-numeric: tabular-nums;
  letter-spacing: -0.5px;
}

.entry-sheet__heading .entry-sheet__in {
  color: var(--success-strong);
}

.entry-sheet__new {
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  font-size: 11px;
  font-weight: 700;
  padding: 2px 8px;
}

.entry-sheet__close {
  align-items: center;
  align-self: flex-start;
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  height: 36px;
  justify-content: center;
  width: 36px;
}

.entry-sheet__close:hover {
  background: var(--lm-lavender);
  color: var(--lm-primary);
}

.entry-sheet__account {
  align-items: center;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  display: grid;
  gap: 10px 12px;
  grid-template-columns: minmax(0, 1fr) auto;
  margin: 20px 0 12px;
  padding: 12px 14px;
}

.entry-sheet__who {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.entry-sheet__name {
  font-size: 15px;
  font-weight: 700;
}

.entry-sheet__who small {
  color: var(--lm-muted);
  font-size: 12.5px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.entry-sheet__balances {
  border-top: 1px solid var(--lm-lavender);
  display: grid;
  gap: 12px;
  grid-column: 1 / -1;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  margin: 0;
  padding-top: 10px;
}

.entry-sheet__balances dt {
  color: var(--lm-muted);
  font-size: 12px;
}

.entry-sheet__balances dd {
  font-size: 15px;
  font-variant-numeric: tabular-nums;
  margin: 0;
}

.entry-sheet__facts {
  background: #f8f7ff;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
  padding: 14px 16px;
}

.entry-sheet__facts > div {
  display: grid;
  gap: 12px;
  grid-template-columns: 120px minmax(0, 1fr);
}

.entry-sheet__facts dt {
  color: var(--lm-muted);
  font-size: 13px;
}

.entry-sheet__facts dd {
  font-size: 13px;
  font-weight: 600;
  margin: 0;
  min-width: 0;
  overflow-wrap: anywhere;
}

.entry-sheet__muted {
  color: var(--lm-muted);
  font-weight: 400;
}

.entry-sheet__fee {
  font-variant-numeric: tabular-nums;
}

.entry-sheet__wallet {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.entry-sheet__warn {
  color: #b3263f;
  font-size: 12.5px;
  font-weight: 500;
}

.entry-sheet__manager {
  color: var(--lm-primary-deep);
  text-decoration: none;
}

.entry-sheet__manager:hover {
  text-decoration: underline;
}

.entry-sheet__by {
  align-items: center;
  display: inline-flex;
  gap: 6px;
}

.entry-sheet__links {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 16px;
  margin-top: 14px;
}

.entry-sheet__links a,
.entry-sheet__links button {
  align-items: center;
  background: none;
  border: 0;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 6px;
  padding: 0;
  text-decoration: none;
}

.entry-sheet__links a:hover,
.entry-sheet__links button:hover {
  text-decoration: underline;
}

.entry-sheet__foot {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
  margin-top: 18px;
}

.entry-sheet__adjust {
  margin-right: auto;
}

@media (max-width: 560px) {
  .entry-sheet {
    padding: 18px 16px 16px !important;
  }

  .entry-sheet__facts > div {
    gap: 2px;
    grid-template-columns: minmax(0, 1fr);
  }

  .entry-sheet__heading strong {
    font-size: 21px;
  }
}
</style>
