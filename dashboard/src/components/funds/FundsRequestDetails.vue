<template>
  <span class="funds-details">
    <strong>{{ request.methodLabel }}</strong>
    <small v-if="request.kind === 'deposit' && request.reference">
      Tx <CopyableText :text="request.reference" max-width="220px" truncate toast-label="Reference" />
    </small>
    <small v-if="request.kind === 'withdrawal' && request.destination">
      To <CopyableText :text="request.destination" max-width="220px" truncate toast-label="Payout details" />
    </small>
    <small v-if="request.payoutReference">
      Paid <CopyableText :text="request.payoutReference" max-width="200px" truncate toast-label="Payout reference" />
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
import { amountNote, type FundsRequest } from '@/funds'

defineProps<{
  request: FundsRequest
}>()
</script>

<style scoped>
.funds-details {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  padding: 6px 0;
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

.funds-details__note--bad {
  color: #c2410c;
}
</style>
