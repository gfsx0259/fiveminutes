<template>
  <FormDialog
    :model-value="modelValue"
    title="Withdraw"
    hint="The amount is held from your balance right away and sent once a manager checks the request. If it is rejected or you cancel it, the money comes back."
    icon="mdi-bank-transfer-out"
    :error="error"
    submit-label="Request withdrawal"
    submit-icon="mdi-arrow-top-right"
    :loading="busy"
    :max-width="560"
    @update:model-value="emit('update:modelValue', $event)"
    @submit="submit"
  >
    <UiField label="Receive with">
      <FundsMethodSelect v-model="method" :methods="methods" />
    </UiField>
    <UiField :label="`Amount (${methodCurrency(method)}) · ${money(availableCents)} available`">
      <div class="funds-amount">
        <UiInput v-model="amount" type="number" min="1" step="0.01" placeholder="e.g. 500" />
        <button type="button" class="funds-amount__max" :disabled="availableCents < 100" @click="amount = (availableCents / 100).toFixed(2)">Max</button>
      </div>
      <small v-if="reservedCents > 0" class="funds-amount__reserved">{{ money(reservedCents) }} of the balance is kept for leads already sold to you and not charged yet.</small>
    </UiField>
    <UiField :label="destinationLabel(method)">
      <UiTextarea
        v-model="destination"
        :placeholder="method === 'wire' ? 'Beneficiary, IBAN, SWIFT, bank' : 'Your wallet address in this network'"
      />
    </UiField>
    <UiField label="Comment (optional)">
      <UiInput v-model="comment" :placeholder="`e.g. Payout, ${monthLabel()}`" />
    </UiField>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import FormDialog from '@/components/FormDialog.vue'
import FundsMethodSelect from '@/components/funds/FundsMethodSelect.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { showToast } from '@/composables/useToast'
import { centsOf, destinationLabel, methodCurrency, money, monthLabel, type FundsMethod } from '@/funds'
import { useFundsStore } from '@/stores/funds'

const props = defineProps<{
  modelValue: boolean
  methods: FundsMethod[]
  balanceCents: number
  reservedCents: number
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const funds = useFundsStore()
const availableCents = computed(() => Math.max(0, props.balanceCents - props.reservedCents))
const method = ref('')
const amount = ref('')
const destination = ref('')
const comment = ref('')
const busy = ref(false)
const error = ref('')

watch(() => props.modelValue, (open) => {
  if (!open) return
  method.value = props.methods[0]?.id ?? ''
  amount.value = ''
  destination.value = ''
  comment.value = ''
  error.value = ''
}, { immediate: true })

async function submit(): Promise<void> {
  const cents = centsOf(amount.value)
  if (cents === null) {
    error.value = 'Enter the amount, from $1 to $1,000,000'
    return
  }
  if (cents > availableCents.value) {
    error.value = `You can withdraw up to ${money(availableCents.value)}`
    return
  }
  if (destination.value.trim() === '') {
    error.value = `Enter the ${destinationLabel(method.value).toLowerCase()}`
    return
  }
  busy.value = true
  error.value = ''
  try {
    await funds.withdraw({ amount_cents: cents, method: method.value, destination: destination.value.trim(), comment: comment.value.trim() })
    showToast(`${money(cents)} held for the withdrawal`)
    emit('update:modelValue', false)
  } catch (failure) {
    error.value = failure instanceof Error ? failure.message : 'The request was not sent'
  } finally {
    busy.value = false
  }
}
</script>

<style scoped>
.funds-amount {
  align-items: center;
  display: flex;
  gap: 8px;
}

.funds-amount :deep(.ui-input) {
  flex: 1;
}

.funds-amount__reserved {
  color: var(--lm-muted);
  font-size: 12.5px;
}

.funds-amount__max {
  background: #fff;
  border: 1px solid #cdd0e6;
  border-radius: 10px;
  color: var(--lm-primary);
  font-size: 13px;
  font-weight: 600;
  height: var(--lm-control-height);
  padding: 0 16px;
}

.funds-amount__max:not(:disabled):hover {
  background: var(--lm-lavender);
}

.funds-amount__max:disabled {
  color: var(--lm-muted);
  cursor: default;
}
</style>
