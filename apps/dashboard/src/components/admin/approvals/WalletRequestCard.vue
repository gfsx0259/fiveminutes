<template>
  <article class="wallet-card" :data-shared="row.sharedWith.length > 0">
    <div class="wallet-card__body">
      <div class="wallet-card__top">
        <AccountLink :id="row.account.id" class="wallet-card__name" />
        <span class="wallet-card__added"><v-icon icon="mdi-clock-outline" size="14" />Added {{ agoWords(now - row.addedAt) }}</span>
      </div>
      <div class="wallet-card__address">
        <span class="wallet-card__network">{{ row.network }}</span>
        <WalletAddress :address="row.address" />
      </div>
      <p v-if="row.sharedWith.length" class="wallet-card__overlap">
        <v-icon icon="mdi-alert-circle-outline" size="16" />
        <span>
          This address is also used by
          <template v-for="(other, index) in row.sharedWith" :key="other.id">
            <AccountLink :id="other.id" /><span v-if="other.status === 'blocked'" class="wallet-card__blocked"> (blocked)</span><template v-if="index < row.sharedWith.length - 1">, </template>
          </template>
        </span>
      </p>
      <p v-else class="wallet-card__clean"><v-icon icon="mdi-check-circle-outline" size="16" />No other company uses this address</p>
      <ResponsibleLine kind="wallets" />
    </div>
    <div class="wallet-card__actions">
      <UiButton variant="ghost" icon="mdi-text-box-search-outline" @click="emit('open', row)">Details</UiButton>
      <UiButton variant="outline" icon="mdi-close" @click="emit('reject', row)">Reject</UiButton>
      <UiButton icon="mdi-check" @click="emit('approve', row)">Approve</UiButton>
    </div>
  </article>
</template>

<script setup lang="ts">
import AccountLink from '@/components/admin/AccountLink.vue'
import ResponsibleLine from '@/components/admin/approvals/ResponsibleLine.vue'
import WalletAddress from '@/components/admin/wallets/WalletAddress.vue'
import { agoWords, type WalletRow } from '@/components/admin/wallets/walletModel'
import UiButton from '@/components/ui/UiButton.vue'

defineProps<{
  row: WalletRow
  now: number
}>()

const emit = defineEmits<{
  approve: [row: WalletRow]
  reject: [row: WalletRow]
  open: [row: WalletRow]
}>()
</script>

<style scoped>
.wallet-card {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-left: 4px solid var(--success-strong);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  display: flex;
  flex-wrap: wrap;
  gap: 14px 24px;
  justify-content: space-between;
  padding: 16px 20px;
}

.wallet-card[data-shared='true'] {
  border-left-color: #e3a21a;
}

.wallet-card__body {
  display: flex;
  flex: 1 1 360px;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.wallet-card__top {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 4px 12px;
}

.wallet-card__name {
  font-size: 16px;
  font-weight: 700;
}

.wallet-card__added {
  align-items: center;
  color: var(--lm-muted);
  display: inline-flex;
  font-size: 12px;
  gap: 4px;
}

.wallet-card__address {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.wallet-card__network {
  background: var(--lavender-soft);
  border-radius: 6px;
  color: var(--lavender-strong);
  font-size: 12px;
  font-weight: 700;
  padding: 2px 8px;
}

.wallet-card__overlap,
.wallet-card__clean {
  align-items: flex-start;
  display: flex;
  font-size: 13px;
  gap: 8px;
  line-height: 1.4;
  margin: 0;
}

.wallet-card__overlap {
  color: var(--yellow-strong);
}

.wallet-card__overlap .v-icon {
  flex: none;
  margin-top: 1px;
}

.wallet-card__blocked {
  color: #b3263f;
  font-weight: 600;
}

.wallet-card__clean {
  align-items: center;
  color: var(--success-strong);
}

.wallet-card__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

@media (max-width: 600px) {
  .wallet-card {
    padding: 14px;
  }

  .wallet-card__actions {
    width: 100%;
  }

  .wallet-card__actions > * {
    flex: 1 1 auto;
  }
}
</style>
