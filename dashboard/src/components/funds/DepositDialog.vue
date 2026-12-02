<template>
  <FormDialog
    :model-value="modelValue"
    title="Add funds"
    hint="Send the payment first, then tell us the amount and the transaction hash. The money is credited once a manager finds the payment."
    :error="error"
    submit-label="Send request"
    submit-icon="mdi-send"
    :loading="busy"
    :max-width="560"
    @update:model-value="emit('update:modelValue', $event)"
    @submit="submit"
  >
    <div v-if="methods.length === 0" class="ui-notice">
      Top-ups are not open yet. Ask your manager for payment details.
    </div>
    <template v-else>
      <UiField label="Pay with">
        <UiSegmented v-model="method" :items="methods.map((item) => ({ title: item.label, value: item.id }))" />
      </UiField>
      <div v-if="picked" class="funds-pay-to">
        <small>Send {{ picked.label }} to</small>
        <CopyableText :text="picked.depositDetails ?? ''" max-width="100%" toast-label="Payment details" />
      </div>
      <UiField label="Amount sent, $">
        <UiInput v-model="amount" type="number" min="1" step="0.01" placeholder="1000" />
      </UiField>
      <UiField :label="picked?.id === 'wire' ? 'Payment reference' : 'Transaction hash'">
        <UiInput v-model="reference" :placeholder="picked?.id === 'wire' ? 'Bank reference of the transfer' : '0x… or the TRON tx id'" />
      </UiField>
      <UiField label="Comment">
        <UiInput v-model="comment" placeholder="Optional" />
      </UiField>
    </template>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import CopyableText from '@/components/CopyableText.vue'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import { showToast } from '@/composables/useToast'
import { centsOf, money, type FundsMethod } from '@/funds'
import { useFundsStore } from '@/stores/funds'

const props = defineProps<{
  modelValue: boolean
  methods: FundsMethod[]
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const funds = useFundsStore()
const method = ref('')
const amount = ref('')
const reference = ref('')
const comment = ref('')
const busy = ref(false)
const error = ref('')

const picked = computed(() => props.methods.find((item) => item.id === method.value) ?? null)

watch(() => props.modelValue, (open) => {
  if (!open) return
  method.value = props.methods[0]?.id ?? ''
  amount.value = ''
  reference.value = ''
  comment.value = ''
  error.value = ''
}, { immediate: true })

async function submit(): Promise<void> {
  if (!picked.value) {
    emit('update:modelValue', false)
    return
  }
  const cents = centsOf(amount.value)
  if (cents === null) {
    error.value = 'Enter the amount you sent, from $1 to $1,000,000'
    return
  }
  if (reference.value.trim() === '') {
    error.value = picked.value.id === 'wire' ? 'Enter the payment reference' : 'Enter the transaction hash'
    return
  }
  busy.value = true
  error.value = ''
  try {
    await funds.deposit({ amount_cents: cents, method: method.value, reference: reference.value.trim(), comment: comment.value.trim() })
    showToast(`Top-up of ${money(cents)} sent for review`)
    emit('update:modelValue', false)
  } catch (failure) {
    error.value = failure instanceof Error ? failure.message : 'The request was not sent'
  } finally {
    busy.value = false
  }
}
</script>

<style scoped>
.funds-pay-to {
  background: color-mix(in srgb, var(--lm-primary) 6%, #fff);
  border: 1px dashed color-mix(in srgb, var(--lm-primary) 35%, var(--lm-border));
  border-radius: var(--lm-radius);
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 10px 12px;
  word-break: break-all;
}

.funds-pay-to small {
  color: var(--lm-muted);
  font-size: 12px;
}
</style>
