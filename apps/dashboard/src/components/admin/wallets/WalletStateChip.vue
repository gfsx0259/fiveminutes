<template>
  <span class="wallet-state" :data-state="state">
    <i aria-hidden="true" />{{ STATE_TITLE[state] }}
  </span>
</template>

<script setup lang="ts">
import { STATE_TITLE, type WalletState } from '@/components/admin/wallets/walletModel'

defineProps<{
  state: WalletState
}>()
</script>

<style scoped>
.wallet-state {
  align-items: center;
  border-radius: 999px;
  display: inline-flex;
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
  height: 24px;
  padding: 0 10px;
  white-space: nowrap;
}

.wallet-state i {
  background: currentcolor;
  border-radius: 50%;
  height: 6px;
  width: 6px;
}

.wallet-state[data-state='verified'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.wallet-state[data-state='pending'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.wallet-state[data-state='rejected'] {
  background: #fde8ed;
  color: #b3263f;
}
</style>
