<template>
  <span class="funds-details">
    <strong>{{ request.methodLabel }}</strong>
    <small v-if="request.kind === 'deposit' && request.reference">
      {{ isCrypto(request.method) ? 'Tx' : 'Ref' }} <CopyableText :text="request.reference" max-width="min(220px, 100%)" truncate toast-label="Reference" />
    </small>
    <small v-if="request.kind === 'withdrawal' && request.destination">
      To <CopyableText :text="request.destination" max-width="min(220px, 100%)" truncate toast-label="Payout details" />
    </small>
    <small v-if="walletNote(request)" class="funds-details__wallet" :data-state="request.walletState">{{ walletNote(request) }}</small>
    <small v-if="request.payoutReference">
      Paid <CopyableText :text="request.payoutReference" max-width="min(200px, 100%)" truncate toast-label="Payout reference" />
    </small>
    <small v-if="amountNote(request)">{{ amountNote(request) }}</small>
    <small v-if="request.comment" class="funds-details__quote">“{{ request.comment }}”</small>
    <small v-if="request.note" class="funds-details__note" :class="{ 'funds-details__note--bad': request.status === 'rejected' }">
      {{ request.status === 'rejected' ? 'Reason' : 'Note' }}: {{ request.note }}
    </small>
  </span>
</template>

<script setup lang="ts">
import CopyableText from '@/components/CopyableText.vue'
import { amountNote, isCrypto, walletNote, type FundsRequest } from '@/funds'

defineProps<{
  request: FundsRequest
}>()
</script>

<style scoped>
.funds-details {
  display: flex;
  flex-direction: column;
  gap: 2px;
  max-width: 360px;
  min-width: 0;
  overflow: hidden;
  padding: 6px 0;
  white-space: normal;
}

.funds-details small > * {
  min-width: 0;
}

.funds-details strong {
  font-weight: 600;
}

.funds-details small {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  gap: 4px;
  min-width: 0;
}

.funds-details__quote {
  font-style: italic;
}

.funds-details__wallet {
  color: var(--yellow-strong);
  font-weight: 600;
}

.funds-details__wallet[data-state='rejected'],
.funds-details__note--bad {
  color: #c2410c;
}
</style>
