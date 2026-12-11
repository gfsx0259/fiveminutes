<template>
  <FormDialog
    :model-value="modelValue"
    title="Adjust a balance"
    hint="Add or subtract money by hand. The account sees it in its transactions, and Activity keeps your reason."
    icon="mdi-plus-minus-variant"
    :submit-label="submitLabel"
    :submit-icon="direction === 'add' ? 'mdi-plus' : 'mdi-minus'"
    :max-width="560"
    :loading="saving"
    @update:model-value="emit('update:modelValue', $event)"
    @submit="submit"
  >
    <UiField label="Account" :error="tried && !account ? 'Choose the account' : ''">
      <AccountPicker v-model="account" placeholder="Search partners and affiliates" show-balance />
    </UiField>

    <div class="adjust__row">
      <UiField label="Change">
        <UiSegmented v-model="direction" :items="directions" class="adjust__direction" />
      </UiField>
      <UiField label="Amount, $" :error="amountError">
        <UiInput v-model="amount" type="number" min="0.01" step="0.01" placeholder="e.g. 250" />
      </UiField>
    </div>

    <div v-if="target" class="adjust__preview" :data-state="previewState">
      <span class="adjust__preview-label">Balance of {{ target.name }}</span>
      <span class="adjust__preview-line">
        <span class="adjust__before">{{ centsText(target.balanceCents) }}</span>
        <v-icon icon="mdi-arrow-right" size="16" />
        <strong class="adjust__after">{{ cents === null ? '…' : centsText(afterCents) }}</strong>
        <span v-if="cents !== null" class="adjust__delta">{{ signedDollars(signedCents) }}</span>
      </span>
      <span v-if="belowZero" class="adjust__warn">
        The balance cannot go below zero. At most {{ centsText(target.balanceCents) }} can be subtracted.
        <button v-if="target.balanceCents > 0" type="button" class="adjust__fill" @click="amount = (target.balanceCents / 100).toFixed(2)">Use {{ centsText(target.balanceCents) }}</button>
      </span>
      <span v-else-if="target.heldCents > 0" class="adjust__note">{{ centsText(target.heldCents) }} more is held for a withdrawal and is not part of the balance.</span>
    </div>

    <UiField label="Reason, the account sees it" :error="tried && !reasonOk ? 'Write the reason, at least 5 characters' : ''">
      <UiTextarea v-model="reason" :rows="2" placeholder="e.g. Refund for 5 duplicate leads" />
    </UiField>
    <div class="adjust__suggest" aria-label="Common reasons">
      <button v-for="item in suggestions" :key="item" type="button" @click="reason = item">{{ item }}</button>
    </div>

    <UiField label="Reference (optional)">
      <UiInput v-model="reference" placeholder="Ticket, lead IDs or payment hash" />
    </UiField>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { DeskLedgerEntry } from '@/desk'
import { attempt, saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import AccountPicker from '@/components/admin/ledger/AccountPicker.vue'
import { centsText, signedDollars } from '@/components/admin/ledger/ledgerModel'
import { useDeskStore } from '@/stores/desk'

const MAX_CENTS = 100_000_000

const props = withDefaults(defineProps<{
  modelValue: boolean
  accountId?: string | null
}>(), {
  accountId: null,
})

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  done: [entry: DeskLedgerEntry]
}>()

const desk = useDeskStore()

const directions = [
  { title: 'Add', value: 'add' },
  { title: 'Subtract', value: 'subtract' },
]

const account = ref<string | null>(null)
const direction = ref<'add' | 'subtract'>('add')
const amount = ref('')
const reason = ref('')
const reference = ref('')
const tried = ref(false)

const target = computed(() => desk.account(account.value))

const cents = computed(() => {
  const value = Number(amount.value.replace(/[\s,$]/g, ''))
  if (amount.value.trim() === '' || !Number.isFinite(value)) return null
  const rounded = Math.round(value * 100)
  return rounded > 0 && rounded <= MAX_CENTS ? rounded : null
})

const signedCents = computed(() => (direction.value === 'add' ? 1 : -1) * (cents.value ?? 0))
const afterCents = computed(() => (target.value?.balanceCents ?? 0) + signedCents.value)
const belowZero = computed(() => cents.value !== null && afterCents.value < 0)
const reasonOk = computed(() => reason.value.trim().length >= 5)

const amountError = computed(() => {
  if (!tried.value) return ''
  if (cents.value === null) return 'Enter an amount from $0.01 to $1,000,000'
  return ''
})

const previewState = computed(() => {
  if (belowZero.value) return 'bad'
  if (cents.value === null) return 'idle'
  return direction.value
})

const submitLabel = computed(() => {
  if (cents.value === null) return direction.value === 'add' ? 'Add' : 'Subtract'
  return `${direction.value === 'add' ? 'Add' : 'Subtract'} ${centsText(cents.value)}`
})

const suggestions = computed(() => direction.value === 'add'
  ? ['Refund for duplicate leads', 'Refund for invalid leads', 'Correction of a wrong charge']
  : ['Correction of a wrong top-up', 'Chargeback from the payment provider', 'Correction of a wrong payout'])

watch(() => props.modelValue, (open) => {
  if (!open) return
  account.value = props.accountId
  direction.value = 'add'
  amount.value = ''
  reason.value = ''
  reference.value = ''
  tried.value = false
}, { immediate: true })

async function submit(): Promise<void> {
  tried.value = true
  if (!target.value || cents.value === null || belowZero.value || !reasonOk.value) return
  const id = target.value.id
  let entry: DeskLedgerEntry | null = null
  const done = await attempt(async () => {
    entry = await desk.adjustBalance(id, signedCents.value, reason.value.trim(), reference.value.trim())
  }, 'The balance is not changed')
  if (!done) return
  if (entry) emit('done', entry)
  emit('update:modelValue', false)
}
</script>

<style scoped>
.adjust__row {
  display: grid;
  gap: 14px;
  grid-template-columns: auto minmax(0, 1fr);
}

.adjust__direction {
  height: var(--lm-control-height);
}

.adjust__direction :deep(.ui-segmented__item) {
  height: 100%;
  padding: 0 16px;
}

.adjust__preview {
  background: #f8f7ff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px 14px;
}

.adjust__preview[data-state='add'] {
  background: var(--success-soft);
  border-color: color-mix(in srgb, var(--success-strong) 25%, transparent);
}

.adjust__preview[data-state='bad'] {
  background: #fff1f3;
  border-color: #f3c1cc;
}

.adjust__preview-label {
  color: var(--lm-muted);
  font-size: 12.5px;
}

.adjust__preview-line {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-variant-numeric: tabular-nums;
  gap: 8px;
}

.adjust__before {
  color: var(--lm-muted);
  font-size: 15px;
}

.adjust__after {
  font-size: 20px;
  letter-spacing: -0.3px;
}

.adjust__preview[data-state='bad'] .adjust__after {
  color: #b82732;
}

.adjust__delta {
  background: #fff;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
  padding: 2px 8px;
}

.adjust__preview[data-state='add'] .adjust__delta {
  color: var(--success-strong);
}

.adjust__warn {
  color: #b82732;
  font-size: 12.5px;
  line-height: 1.45;
}

.adjust__note {
  color: var(--lm-muted);
  font-size: 12.5px;
}

.adjust__fill {
  background: none;
  border: 0;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-weight: 700;
  padding: 0;
  text-decoration: underline;
}

.adjust__suggest {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: -10px;
}

.adjust__suggest button {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  padding: 3px 10px;
}

.adjust__suggest button:hover {
  background: var(--lm-lavender);
}

@media (max-width: 520px) {
  .adjust__row {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
