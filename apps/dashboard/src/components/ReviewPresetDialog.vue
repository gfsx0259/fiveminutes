<template>
  <FormDialog
    :model-value="modelValue"
    title="Create preset"
    hint="Vertical, country and traffic come from the lead. Pick a payment model — every Review lead in this vertical gets this preset."
    submit-label="Create preset"
    submit-icon="mdi-playlist-plus"
    icon="mdi-playlist-plus"
    :error="error"
    :loading="busy"
    @update:model-value="emit('update:modelValue', $event)"
    @submit="create"
  >
    <UiField label="Vertical">
      <div class="review-preset__chip">
        <v-icon :icon="verticalIcon(vertical)" :color="verticalColor(vertical)" size="16" />
        <span>{{ verticalLabel(vertical) }}</span>
      </div>
    </UiField>
    <UiField label="Country">
      <div class="review-preset__chip">
        <CountryFlag :code="country" :size="16" />
        <span>{{ countryName(country) }}</span>
      </div>
    </UiField>
    <UiField label="Traffic source">
      <div class="review-preset__chip">
        <v-icon :icon="trafficIcon(trafficSource)" :color="trafficColor(trafficSource)" size="16" />
        <span>{{ trafficLabel(trafficSource) }}</span>
      </div>
    </UiField>
    <UiField label="Payment model">
      <UiSelect v-model="paymentModel" :items="paymentModels" placeholder="CPL" />
    </UiField>
    <div class="ui-form__row">
      <UiField label="CR, %">
        <UiInput v-model="cr" type="number" placeholder="20" />
      </UiField>
      <UiField label="Base price, USD">
        <UiInput v-model="basePrice" type="number" placeholder="40" />
      </UiField>
    </div>
  </FormDialog>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import CountryFlag from '@/components/CountryFlag.vue'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import { countryName } from '@/countries'
import {
  paymentModels,
  trafficColor,
  trafficIcon,
  trafficLabel,
  verticalColor,
  verticalIcon,
  verticalLabel,
} from '@/marketOptions'
import { useMarketStore } from '@/stores/market'
import type { CabinetLead } from '@/stores/leads'

const props = defineProps<{
  modelValue: boolean
  lead: CabinetLead | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  created: [payload: { id?: string, stamped?: number }]
}>()

const market = useMarketStore()
const busy = ref(false)
const error = ref('')
const country = ref('')
const trafficSource = ref('')
const vertical = ref('')
const age = ref('')
const gender = ref('all')
const paymentModel = ref<string | null>('cpl')
const cr = ref('20')
const basePrice = ref('40')

watch(
  () => [props.modelValue, props.lead] as const,
  ([open, lead]) => {
    if (!open || !lead) {
      return
    }
    error.value = ''
    country.value = lead.country
    trafficSource.value = lead.trafficSource
    vertical.value = lead.vertical
    age.value = (lead.age || '').trim()
    gender.value = lead.gender === 'm' || lead.gender === 'f' ? lead.gender : 'all'
    paymentModel.value = 'cpl'
    cr.value = '20'
    basePrice.value = '40'
  },
)

async function create(): Promise<void> {
  if (!paymentModel.value) {
    error.value = 'Pick a payment model'
    return
  }
  if (!country.value || !trafficSource.value || !vertical.value) {
    error.value = 'Lead is missing country, traffic source or vertical'
    return
  }
  busy.value = true
  error.value = ''
  try {
    const result = await market.createPresetFromReview({
      country: country.value,
      traffic_source: trafficSource.value,
      age: age.value,
      gender: gender.value,
      vertical: vertical.value,
      payment_model: paymentModel.value,
      cr: Number(cr.value),
      price: Number(basePrice.value),
    })
    emit('update:modelValue', false)
    emit('created', result)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Preset was not created'
  } finally {
    busy.value = false
  }
}
</script>

<style scoped>
.review-preset__chip {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 10px;
  color: var(--lm-foreground);
  display: inline-flex;
  font-size: 14px;
  font-weight: 600;
  gap: 8px;
  height: var(--lm-control-height);
  min-width: 0;
  padding: 0 14px;
  width: 100%;
}
</style>
