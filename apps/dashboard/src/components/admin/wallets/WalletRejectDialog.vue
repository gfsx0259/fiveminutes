<template>
  <ReasonDialog
    :open="rejecting !== null"
    title="Reject this wallet?"
    icon="mdi-wallet-outline"
    :hint="rejecting ? `${rejecting.account.name} · ${shortAddress(rejecting.address)}` : ''"
    :points="['The company will not be able to withdraw to this address.', 'They can add another wallet at any time.']"
    submit-label="Reject wallet"
    submit-icon="mdi-close"
    placeholder="For example: address belongs to another company"
    @close="rejecting = null"
    @submit="reject"
  />
</template>

<script setup lang="ts">
import ReasonDialog from '@/components/admin/accounts/ReasonDialog.vue'
import { useWalletActions } from '@/components/admin/wallets/useWalletActions'
import { shortAddress } from '@/components/admin/wallets/walletModel'

const { rejecting, reject } = useWalletActions()
</script>
