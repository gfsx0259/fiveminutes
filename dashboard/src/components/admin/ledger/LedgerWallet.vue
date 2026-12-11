<template>
  <RouterLink v-if="row.wallet" :to="walletLink(row.wallet.id)" class="ledger-wallet" :class="{ 'ledger-wallet--flag': flagged }" :title="title" @click.stop>
    <v-icon :icon="flagged ? 'mdi-alert-outline' : 'mdi-wallet-outline'" size="13" />
    <span class="ledger-wallet__address">{{ shortAddress(row.wallet.address) }}</span>
    <span v-if="!compact" class="ledger-wallet__network">{{ row.wallet.network }}</span>
    <span v-if="row.wallet.state !== 'verified'" class="ledger-wallet__state">{{ STATE_TITLE[row.wallet.state] }}</span>
  </RouterLink>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { unverifiedPayout, walletLink, type LedgerRow } from '@/components/admin/ledger/ledgerModel'
import { STATE_TITLE, shortAddress } from '@/components/admin/wallets/walletModel'

const props = defineProps<{
  row: LedgerRow
  compact?: boolean
}>()

const flagged = computed(() => unverifiedPayout(props.row))

const title = computed(() => {
  const wallet = props.row.wallet
  if (!wallet) return ''
  const base = `${wallet.address} · ${wallet.network}`
  return flagged.value ? `${base}. Paid out to a wallet that is not verified` : base
})
</script>

<style scoped>
.ledger-wallet {
  align-items: center;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-size: 12px;
  gap: 4px;
  max-width: 100%;
  min-width: 0;
  text-decoration: none;
  white-space: nowrap;
}

.ledger-wallet:hover .ledger-wallet__address {
  text-decoration: underline;
}

.ledger-wallet__address {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
}

.ledger-wallet__network {
  color: var(--lm-muted);
}

.ledger-wallet__state {
  background: var(--yellow-soft);
  border-radius: 999px;
  color: var(--yellow-strong);
  font-size: 11px;
  font-weight: 700;
  padding: 0 7px;
}

.ledger-wallet--flag {
  color: #b3263f;
}

.ledger-wallet--flag .ledger-wallet__state {
  background: #fde8ed;
  color: #b3263f;
}
</style>
