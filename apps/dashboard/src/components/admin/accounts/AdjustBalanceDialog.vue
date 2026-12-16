<template>
  <FormDialog
    :model-value="account !== null"
    title="Adjust balance"
    :hint="account ? `${account.name} · ${account.email}` : ''"
    icon="mdi-scale-balance"
    :submit-label="submitLabel"
    :submit-icon="direction === 'add' ? 'mdi-plus' : 'mdi-minus'"
    :max-width="520"
    :loading="saving"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <div class="adjust__direction">
      <UiSegmented v-model="direction" :items="directions" />
      <span>{{ directionHint }}</span>
    </div>
    <UiField label="Amount" :error="tried ? amountError : ''">
      <span class="adjust__amount">
        <span class="adjust__currency" aria-hidden="true">$</span>
        <UiInput v-model="amount" inputmode="decimal" placeholder="0.00" autofocus />
      </span>
    </UiField>
    <div class="adjust__preview" :data-state="preview.state">
      <span>Balance</span>
      <strong>{{ dollars(balanceCents / 100) }}</strong>
      <v-icon icon="mdi-arrow-right" size="16" />
      <strong class="adjust__after">{{ preview.after }}</strong>
    </div>
    <UiField label="Reason" :error="tried ? reasonError : ''">
      <UiTextarea v-model="reason" :rows="2" :placeholder="reasonPlaceholder" />
    </UiField>
    <UiField label="Reference (optional)">
      <UiInput v-model="reference" placeholder="Ticket, invoice or transaction hash" />
    </UiField>
    <p class="adjust__note">The reason and the reference show in the account’s transactions and in Activity.</p>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { DeskAccount } from '@/desk'
import { attempt, saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { showToast } from '@/composables/useToast'
import { dollars } from '@/money'
import { useDeskStore } from '@/stores/desk'

const props = defineProps<{
  account: DeskAccount | null
}>()

const emit = defineEmits<{
  close: []
}>()

const desk = useDeskStore()
const direction = ref('add')
const amount = ref('')
const reason = ref('')
const reference = ref('')
const tried = ref(false)

const directions = [
  { title: 'Add money', value: 'add' },
  { title: 'Subtract money', value: 'subtract' },
]

const balanceCents = computed(() => props.account?.balanceCents ?? 0)
const partner = computed(() => props.account?.role === 'partner')

const directionHint = computed(() => {
  if (direction.value === 'add') return partner.value ? 'A refund for bad leads or a payment received outside the platform.' : 'A bonus or a payout for leads the platform missed.'
  return partner.value ? 'A chargeback or a top-up credited twice.' : 'Leads found to be fraud after they were paid.'
})

const reasonPlaceholder = computed(() => (direction.value === 'add' ? 'Refund for 5 duplicate leads from 3 Dec' : 'Top-up of 2 Dec was credited twice'))

const cents = computed((): number | null => {
  const text = amount.value.replace(/[\s,$]/g, '')
  if (!/^\d+(\.\d{0,2})?$/.test(text)) return null
  const value = Math.round(Number(text) * 100)
  return value > 0 ? value : null
})

const signed = computed(() => (cents.value === null ? 0 : direction.value === 'add' ? cents.value : -cents.value))

const amountError = computed(() => {
  if (amount.value.trim() === '') return 'Enter the amount'
  if (cents.value === null) return 'Enter an amount like 250 or 99.50'
  if (balanceCents.value + signed.value < 0) return `The balance cannot go below zero: at most ${dollars(balanceCents.value / 100)} can be subtracted`
  return ''
})

const reasonError = computed(() => (reason.value.trim().length < 5 ? 'Write at least 5 characters so the team knows why' : ''))

const preview = computed(() => {
  if (cents.value === null) return { after: '—', state: 'idle' }
  const after = balanceCents.value + signed.value
  return { after: dollars(after / 100), state: after < 0 ? 'bad' : direction.value }
})

const submitLabel = computed(() => {
  if (cents.value === null) return direction.value === 'add' ? 'Add' : 'Subtract'
  return `${direction.value === 'add' ? 'Add' : 'Subtract'} ${dollars(cents.value / 100)}`
})

watch(() => props.account?.id, (id) => {
  if (!id) return
  direction.value = 'add'
  amount.value = ''
  reason.value = ''
  reference.value = ''
  tried.value = false
})

async function submit(): Promise<void> {
  tried.value = true
  const account = props.account
  if (!account || amountError.value || reasonError.value) return
  const before = account.balanceCents
  if (!await attempt(() => desk.adjustBalance(account.id, signed.value, reason.value.trim(), reference.value.trim()), 'The balance is not changed')) return
  const after = desk.account(account.id)?.balanceCents ?? before
  showToast({ title: `Balance of ${account.name} adjusted`, lines: [`${dollars(before / 100)} → ${dollars(after / 100)}`] })
  emit('close')
}
</script>

<style scoped>
.adjust__direction {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.adjust__direction > span {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.4;
}

.adjust__direction :deep(.ui-segmented) {
  align-self: flex-start;
}

.adjust__amount {
  display: block;
  position: relative;
}

.adjust__currency {
  color: var(--lm-muted);
  font-size: 14px;
  font-weight: 600;
  left: 14px;
  pointer-events: none;
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
}

.adjust__amount :deep(.ui-input) {
  font-size: 16px !important;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  padding-inline-start: 28px !important;
}

.adjust__preview {
  align-items: center;
  background: #f8f7ff;
  border-radius: 12px;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 8px;
  padding: 12px 14px;
}

.adjust__preview strong {
  color: var(--lm-foreground);
  font-size: 15px;
  font-variant-numeric: tabular-nums;
}

.adjust__preview[data-state='add'] .adjust__after {
  color: var(--success-strong);
}

.adjust__preview[data-state='subtract'] .adjust__after {
  color: var(--yellow-strong);
}

.adjust__preview[data-state='bad'] .adjust__after {
  color: #b82732;
}

.adjust__note {
  color: var(--lm-muted);
  font-size: 12px;
  margin: -8px 0 0;
}
</style>
