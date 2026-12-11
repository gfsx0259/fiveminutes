<template>
  <span class="wallet-address">
    <CopyableText class="wallet-address__text" :text="address" toast-label="Address copied">{{ shortAddress(address) }}</CopyableText>
    <v-icon icon="mdi-content-copy" size="13" class="wallet-address__icon" aria-hidden="true" />
  </span>
</template>

<script setup lang="ts">
import CopyableText from '@/components/CopyableText.vue'
import { shortAddress } from '@/components/admin/wallets/walletModel'

defineProps<{
  address: string
}>()
</script>

<style scoped>
.wallet-address {
  align-items: center;
  color: var(--lm-foreground);
  display: inline-flex;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12.5px;
  gap: 6px;
  white-space: nowrap;
}

.wallet-address__icon {
  color: var(--lm-muted);
}
</style>
