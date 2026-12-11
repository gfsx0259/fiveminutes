<template>
  <FormDialog
    :model-value="request !== null"
    :title="title"
    :hint="hint"
    :icon="icon"
    :error="error"
    :submit-label="submitLabel"
    :submit-icon="action === 'reject' ? 'mdi-close' : 'mdi-check'"
    :loading="busy"
    :max-width="560"
    @update:model-value="(open: boolean) => { if (!open) emit('close') }"
    @submit="submit"
  >
    <div v-if="request" class="funds-resolve__summary">
      <div><small>Account</small><strong>{{ company }}</strong></div>
      <div><small>{{ request.kind === 'deposit' ? 'Sent' : 'Asked' }}</small><strong>{{ money(request.amountCents) }}</strong></div>
      <div class="funds-resolve__wide"><FundsRequestDetails :request="request" /></div>
    </div>
    <UiField v-if="action === 'approve'" label="Credit, $">
      <UiInput v-model="amount" type="number" min="1" step="0.01" />
    </UiField>
    <UiField v-if="action === 'paid'" label="Payout transaction hash or reference">
      <UiInput v-model="reference" placeholder="0x… or bank reference" />
    </UiField>
    <UiField :label="action === 'reject' ? 'Reason, the account sees it' : 'Note'">
      <UiInput v-model="note" :placeholder="action === 'reject' ? 'Payment not found' : 'Optional'" />
    </UiField>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import FormDialog from '@/components/FormDialog.vue'
import FundsRequestDetails from '@/components/funds/FundsRequestDetails.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import { showToast } from '@/composables/useToast'
import { centsOf, money, type FundsRequest } from '@/funds'
import { useDeskStore } from '@/stores/desk'
import { useFundsDeskStore } from '@/stores/fundsDesk'

export type FundsDecision = 'approve' | 'paid' | 'reject'

const props = defineProps<{
  request: FundsRequest | null
  action: FundsDecision
}>()

const emit = defineEmits<{
  close: []
}>()

const desk = useFundsDeskStore()
const companies = useDeskStore()
const amount = ref('')
const reference = ref('')
const note = ref('')
const busy = ref(false)
const error = ref('')

const company = computed(() => companies.account(props.request?.account?.id)?.name ?? props.request?.account?.email ?? '—')

const title = computed(() => {
  if (props.action === 'approve') return 'Credit the top-up'
  if (props.action === 'paid') return 'Mark the withdrawal paid'
  return props.request?.kind === 'deposit' ? 'Reject the top-up' : 'Reject the withdrawal'
})

const hint = computed(() => {
  if (props.action === 'approve') return 'Check that the payment arrived. Credit what actually came in, the account sees both amounts.'
  if (props.action === 'paid') return 'Send the money first, then save the payout reference. The held amount leaves the account for good.'
  return props.request?.kind === 'withdrawal' ? 'The held amount goes back to the account balance.' : 'Nothing is credited.'
})

const icon = computed(() => {
  if (props.action === 'approve') return 'mdi-wallet-plus-outline'
  if (props.action === 'paid') return 'mdi-cash-check'
  return 'mdi-close-octagon-outline'
})

const submitLabel = computed(() => (props.action === 'approve' ? 'Credit' : props.action === 'paid' ? 'Mark paid' : 'Reject'))

watch(() => props.request, (request) => {
  amount.value = request ? (request.amountCents / 100).toFixed(2) : ''
  reference.value = ''
  note.value = ''
  error.value = ''
}, { immediate: true })

async function submit(): Promise<void> {
  if (!props.request) return
  const body: { amount_cents?: number, reference?: string, note?: string } = { note: note.value.trim() }
  if (props.action === 'approve') {
    const cents = centsOf(amount.value)
    if (cents === null) {
      error.value = 'Enter the amount to credit, from $1 to $1,000,000'
      return
    }
    body.amount_cents = cents
  }
  if (props.action === 'paid') {
    if (reference.value.trim() === '') {
      error.value = 'Enter the payout transaction hash or reference'
      return
    }
    body.reference = reference.value.trim()
  }
  if (props.action === 'reject' && body.note === '') {
    error.value = 'Tell the account why'
    return
  }
  busy.value = true
  error.value = ''
  try {
    await desk.resolve(props.request.id, props.action, body)
    showToast(props.action === 'approve' ? 'Top-up credited' : props.action === 'paid' ? 'Withdrawal marked paid' : 'Request rejected')
    emit('close')
  } catch (failure) {
    error.value = failure instanceof Error ? failure.message : 'Nothing changed'
  } finally {
    busy.value = false
  }
}
</script>

<style scoped>
.funds-resolve__summary {
  background: var(--lm-bg);
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  display: grid;
  gap: 8px 16px;
  grid-template-columns: 1fr auto;
  padding: 10px 12px;
}

.funds-resolve__summary small {
  color: var(--lm-muted);
  display: block;
  font-size: 12px;
}

.funds-resolve__summary strong {
  font-variant-numeric: tabular-nums;
  word-break: break-all;
}

.funds-resolve__wide {
  grid-column: 1 / -1;
}
</style>
