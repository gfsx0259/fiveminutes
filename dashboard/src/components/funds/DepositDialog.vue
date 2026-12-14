<template>
  <FormDialog
    :model-value="modelValue"
    title="Add funds"
    hint="Top up your balance to place orders and buy leads. The funds are credited once the payment is confirmed."
    icon="mdi-wallet-outline"
    :error="error"
    submit-label="Send request"
    submit-icon="mdi-send-outline"
    :loading="busy"
    :max-width="560"
    @update:model-value="emit('update:modelValue', $event)"
    @submit="submit"
  >
    <div v-if="methods.length === 0" class="ui-notice">
      Top-ups are not open yet. Ask your manager for payment details.
    </div>
    <template v-else>
      <p class="funds-step"><b>1</b> Send the money</p>
      <UiField label="Pay with">
        <FundsMethodSelect v-model="method" :methods="methods" />
      </UiField>
      <div v-if="picked" class="funds-pay-to">
        <div class="funds-pay-to__text">
          <span>Send {{ picked.label }} to:</span>
          <strong>{{ picked.depositDetails }}</strong>
        </div>
        <CopyableText
          :text="picked.depositDetails ?? ''"
          class="funds-pay-to__copy"
          :toast-label="isCrypto(picked.id) ? 'Address copied' : 'Bank details copied'"
        >
          <v-icon icon="mdi-content-copy" size="20" />
        </CopyableText>
      </div>
      <p v-if="picked" class="funds-warning">
        <v-icon icon="mdi-alert-circle-outline" size="16" />
        {{ networkNote }}
      </p>
      <p class="funds-step"><b>2</b> Tell us about the payment</p>
      <UiField :label="`Amount (${methodCurrency(method)})`">
        <UiInput v-model="amount" type="number" min="1" step="0.01" placeholder="e.g. 1000" />
      </UiField>
      <UiField :label="referenceLabel(method)">
        <UiInput v-model="reference" :placeholder="referencePlaceholder(method)" />
      </UiField>
      <UiField v-if="isCrypto(method)" label="Your wallet address (optional)">
        <UiInput v-model="sender" placeholder="The address you sent from, it speeds up the next top-ups" />
      </UiField>
      <UiField label="Comment (optional)">
        <UiInput v-model="comment" :placeholder="`e.g. Top-up, ${monthLabel()}`" />
      </UiField>
    </template>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import CopyableText from '@/components/CopyableText.vue'
import FormDialog from '@/components/FormDialog.vue'
import FundsMethodSelect from '@/components/funds/FundsMethodSelect.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import { showToast } from '@/composables/useToast'
import { centsOf, isCrypto, methodCurrency, money, monthLabel, referenceLabel, referencePlaceholder, type FundsMethod } from '@/funds'
import { useFundsStore } from '@/stores/funds'

const props = withDefaults(defineProps<{
  modelValue: boolean
  methods: FundsMethod[]
  preset?: { method: string, amountCents: number } | null
}>(), {
  preset: null,
})

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const funds = useFundsStore()
const method = ref('')
const amount = ref('')
const reference = ref('')
const sender = ref('')
const comment = ref('')
const busy = ref(false)
const error = ref('')

const picked = computed(() => props.methods.find((item) => item.id === method.value) ?? null)

const networkNote = computed(() => {
  if (method.value === 'usdt_trc20') return 'Send only USDT on the TRON network (TRC20). Money sent over another network may be lost.'
  if (method.value === 'usdt_erc20') return 'Send only USDT on the Ethereum network (ERC20). Money sent over another network may be lost.'
  return 'Pay from your company account and keep the payment purpose shown above, so we can match the transfer.'
})

watch(() => props.modelValue, (open) => {
  if (!open) return
  method.value = props.methods.find((item) => item.id === props.preset?.method)?.id ?? props.methods[0]?.id ?? ''
  amount.value = props.preset ? String(props.preset.amountCents / 100) : ''
  reference.value = ''
  sender.value = ''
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
    error.value = `Enter the ${referenceLabel(method.value).toLowerCase()}`
    return
  }
  busy.value = true
  error.value = ''
  try {
    await funds.deposit({ amount_cents: cents, method: method.value, reference: reference.value.trim(), sender: isCrypto(method.value) ? sender.value.trim() : '', comment: comment.value.trim() })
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
.funds-step {
  align-items: center;
  color: var(--lm-foreground);
  display: flex;
  font-size: 13px;
  font-weight: 700;
  gap: 8px;
  margin: 4px 0 -6px;
}

.funds-step b {
  align-items: center;
  background: var(--lm-primary);
  border-radius: 50%;
  color: #fff;
  display: inline-flex;
  font-size: 11px;
  height: 20px;
  justify-content: center;
  width: 20px;
}

.funds-warning {
  align-items: flex-start;
  background: var(--yellow-soft);
  border-radius: 10px;
  color: var(--yellow-strong);
  display: flex;
  font-size: 12.5px;
  gap: 8px;
  line-height: 1.4;
  margin: -6px 0 0;
  padding: 8px 12px;
}

.funds-pay-to {
  align-items: center;
  background: #f3f1ff;
  border-radius: 12px;
  display: flex;
  gap: 12px;
  padding: 14px 16px;
}

.funds-pay-to__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.funds-pay-to__text span {
  color: #4a3fa8;
  font-size: 13px;
  font-weight: 500;
}

.funds-pay-to__text strong {
  color: var(--lm-primary-deep);
  font-size: 15px;
  font-weight: 700;
  line-height: 1.4;
  overflow-wrap: anywhere;
  white-space: pre-line;
}

.funds-pay-to__copy {
  align-items: center;
  border-radius: 10px;
  color: var(--lm-primary);
  display: inline-flex;
  flex: 0 0 40px;
  height: 40px;
  justify-content: center;
}

.funds-pay-to__copy:hover {
  background: #e6e1ff;
}
</style>
