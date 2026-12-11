<template>
  <FormDialog
    :model-value="modelValue"
    title="Edit order"
    :hint="hint"
    submit-label="Save"
    submit-icon="mdi-content-save-outline"
    :error="error"
    :loading="busy"
    :max-width="520"
    @update:model-value="emit('update:modelValue', $event)"
    @submit="save"
  >
    <UiField label="Quantity" icon="mdi-counter" :error="fieldErrors.volume">
      <UiInput v-model="volume" type="number" :placeholder="String(order.volume)" />
    </UiField>
    <p class="order-edit__note">{{ volumeNote }}</p>
    <div class="order-edit__hours">
      <label class="order-edit__cell">
        <span>Opens</span>
        <UiTimeField v-model="opensAt" label="Opens" />
      </label>
      <label class="order-edit__cell">
        <span>Closes</span>
        <UiTimeField v-model="closesAt" label="Closes" :minute-step="15" :extra-minutes="[59]" />
      </label>
    </div>
    <p v-if="fieldErrors.hours" class="order-edit__error" role="alert">{{ fieldErrors.hours }}</p>
    <p class="order-edit__note">The call window is in the order's time zone: {{ order.timezone || 'UTC' }}.</p>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiTimeField from '@/components/ui/UiTimeField.vue'
import { showToast } from '@/composables/useToast'
import { orderDisplayId } from '@/orderDisplay'
import { useMarketStore, type OrderRow } from '@/stores/market'

const props = defineProps<{
  modelValue: boolean
  order: OrderRow
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  saved: []
}>()

const market = useMarketStore()
const busy = ref(false)
const error = ref('')
const fieldErrors = ref<Record<string, string>>({})
const volume = ref('')
const opensAt = ref('')
const closesAt = ref('')

const hint = computed(() => `${orderDisplayId(props.order.id)}. ${props.order.supplied} of ${props.order.volume} leads delivered so far.`)
const volumeNote = computed(() => `Not below the ${props.order.supplied} leads already delivered. A higher quantity must fit your balance and team budget.`)

async function save(): Promise<void> {
  const quantity = Number(volume.value)
  const errors: Record<string, string> = {}
  if (!Number.isInteger(quantity) || quantity < 1) {
    errors.volume = 'Enter a whole number of leads'
  } else if (quantity < props.order.supplied) {
    errors.volume = `Not below the ${props.order.supplied} leads already delivered`
  }
  if (opensAt.value >= closesAt.value) {
    errors.hours = 'The call center must close after it opens'
  }
  fieldErrors.value = errors
  if (Object.keys(errors).length > 0) {
    return
  }
  const change: { volume?: number, opensAt?: string, closesAt?: string } = {}
  if (quantity !== props.order.volume) change.volume = quantity
  if (opensAt.value !== props.order.opensAt) change.opensAt = opensAt.value
  if (closesAt.value !== props.order.closesAt) change.closesAt = closesAt.value
  if (Object.keys(change).length === 0) {
    emit('update:modelValue', false)
    return
  }
  busy.value = true
  error.value = ''
  try {
    await market.editOrder(props.order.id, change)
    showToast('Order updated')
    emit('saved')
    emit('update:modelValue', false)
  } catch (failure) {
    error.value = failure instanceof Error ? failure.message : 'The order was not changed'
  } finally {
    busy.value = false
  }
}

watch(
  () => props.modelValue,
  (open) => {
    if (open) {
      error.value = ''
      fieldErrors.value = {}
      volume.value = String(props.order.volume)
      opensAt.value = props.order.opensAt
      closesAt.value = props.order.closesAt
    }
  },
  { immediate: true },
)
</script>

<style scoped>
.order-edit__note {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: -6px 0 14px;
}

.order-edit__hours {
  display: grid;
  gap: 12px;
  grid-template-columns: 1fr 1fr;
  margin-bottom: 14px;
}

.order-edit__cell {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.order-edit__cell > span {
  font-size: 13px;
  font-weight: 600;
}

.order-edit__error {
  color: #c42f50;
  font-size: 12.5px;
  margin: -6px 0 10px;
}

@media (max-width: 420px) {
  .order-edit__hours {
    grid-template-columns: 1fr;
  }
}
</style>
