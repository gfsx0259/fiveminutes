<template>
  <div class="lead-search">
    <div class="lead-search__title">
      <v-icon icon="mdi-text-search" size="18" />
      Universal search
    </div>
    <div class="lead-search__row" :class="{ 'lead-search__row--ops': operatorItems.length > 1 }">
      <UiLabeledField label="Search by" class="lead-search__field">
        <UiSelect v-model="field" :items="fieldItems" />
      </UiLabeledField>
      <UiLabeledField v-if="operatorItems.length > 1" label="Match" class="lead-search__operator">
        <UiSelect v-model="operator" :items="operatorItems" />
      </UiLabeledField>
      <UiLabeledField label="Value" class="lead-search__value">
        <UiSelect
          v-if="hasChoices"
          v-model="picked"
          :items="choices"
          multiple
          searchable
          search-placeholder="Search"
          placeholder="Choose one or more"
          clearable
        >
          <template v-if="field === 'traffic_source'" #value="{ items }">
            <span v-if="items.length === 0" class="lead-search__placeholder">Choose one or more</span>
            <span v-else class="lead-search__picks">
              <span v-for="item in items" :key="String(item.value)" class="lead-search__pick">
                <v-icon :icon="trafficIcon(String(item.value))" :color="trafficColor(String(item.value))" size="14" />
                {{ item.title }}
              </span>
            </span>
          </template>
          <template v-if="field === 'traffic_source'" #option="{ item }">
            <v-icon :icon="trafficIcon(String(item.value))" :color="trafficColor(String(item.value))" size="16" />
            <span>{{ item.title }}</span>
          </template>
        </UiSelect>
        <UiInput
          v-else
          v-model="draft"
          :placeholder="placeholder"
          @keydown.enter.prevent="add"
        />
      </UiLabeledField>
      <UiButton class="lead-search__add" icon="mdi-plus" :disabled="pending === ''" @click="add">
        Add
      </UiButton>
    </div>
    <div v-if="modelValue.length > 0" class="lead-search__chips">
      <button
        v-for="(rule, index) in modelValue"
        :key="`${rule.field}:${rule.operator}:${rule.value}`"
        type="button"
        class="lead-search__chip"
        :title="describe(rule)"
        @click="remove(index)"
      >
        <span>{{ describe(rule) }}</span>
        <v-icon icon="mdi-close" size="14" />
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import {
  LEAD_SEARCH_FIELDS,
  LEAD_SEARCH_OPERATORS,
  leadSearchField,
  splitSearchValues,
  type LeadSearchChoice,
  type LeadSearchOperator,
  type LeadSearchRule,
} from '@/leadSearch'
import { trafficColor, trafficIcon, trafficLabel, trafficSources } from '@/marketOptions'

const props = defineProps<{
  modelValue: LeadSearchRule[]
  partnerChoices?: LeadSearchChoice[]
  affiliateChoices?: LeadSearchChoice[]
  /** Hide partner/affiliate fields for non-admin. */
  admin?: boolean
  /** Fields already covered by a dedicated filter on the page. */
  hideFields?: string[]
}>()

const emit = defineEmits<{
  'update:modelValue': [value: LeadSearchRule[]]
}>()

const fieldItems = computed(() => LEAD_SEARCH_FIELDS
  .filter((item) => props.admin || (item.source !== 'partners' && item.source !== 'affiliates'))
  .filter((item) => !(props.hideFields ?? []).includes(item.value))
  .map((item) => ({ title: item.title, value: item.value })))

const field = ref(fieldItems.value[0]?.value ?? 'email')

watch(fieldItems, (items) => {
  if (!items.some((item) => item.value === field.value)) {
    field.value = items[0]?.value ?? 'email'
  }
})
const operator = ref<LeadSearchOperator>(leadSearchField(field.value)?.operators[0] ?? 'contains')
const draft = ref('')
const picked = ref<string[]>([])

const operatorItems = computed(() => (leadSearchField(field.value)?.operators ?? ['contains']).map((value) => ({
  title: LEAD_SEARCH_OPERATORS[value],
  value,
})))

function choicesOf(name: string): LeadSearchChoice[] {
  const definition = leadSearchField(name)
  if (definition?.source === 'partners') return props.partnerChoices ?? []
  if (definition?.source === 'affiliates') return props.affiliateChoices ?? []
  if (name === 'traffic_source') {
    return trafficSources.map((item) => ({ title: trafficLabel(String(item.value)), value: String(item.value) }))
  }
  return definition?.source ? [] : []
}

const hasChoices = computed(() => {
  const definition = leadSearchField(field.value)
  return definition?.source !== undefined || field.value === 'traffic_source'
})
const choices = computed(() => choicesOf(field.value))
const pending = computed(() => (hasChoices.value ? picked.value.join(',') : draft.value.trim()))

const placeholder = computed(() => ({
  in: 'one or more values, comma or space',
  not_in: 'one or more values, comma or space',
  contains: 'part of the value',
  prefix: 'beginning of the value',
}[operator.value]))

watch(field, () => {
  operator.value = leadSearchField(field.value)?.operators[0] ?? 'contains'
  picked.value = []
  draft.value = ''
})

watch(fieldItems, (items) => {
  if (!items.some((item) => item.value === field.value)) {
    field.value = items[0]?.value ?? 'email'
  }
})

function describe(rule: LeadSearchRule): string {
  const title = leadSearchField(rule.field)?.title ?? rule.field
  const labels = new Map(choicesOf(rule.field).map((choice) => [choice.value, choice.title]))
  const value = rule.operator === 'in' || rule.operator === 'not_in'
    ? splitSearchValues(rule.value).map((item) => labels.get(item) ?? item).join(', ')
    : rule.value
  const text = rule.operator === 'in'
    ? `${title}: ${value}`
    : `${title} ${LEAD_SEARCH_OPERATORS[rule.operator]} ${value}`
  return text.length > 80 ? `${text.slice(0, 77)}…` : text
}

function add(): void {
  const value = pending.value
  if (value === '') return
  const rest = props.modelValue.filter((rule) => rule.field !== field.value || rule.operator !== operator.value)
  emit('update:modelValue', [...rest, { field: field.value, operator: operator.value, value }])
  draft.value = ''
  picked.value = []
}

function remove(index: number): void {
  emit('update:modelValue', props.modelValue.filter((_, position) => position !== index))
}
</script>

<style scoped>
.lead-search {
  background: #fafaff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
  padding: 12px;
}

.lead-search__title {
  align-items: center;
  color: var(--lm-primary-deep, #3512bc);
  display: flex;
  font-size: 13px;
  font-weight: 700;
  gap: 6px;
}

.lead-search__row {
  align-items: end;
  display: grid;
  gap: 12px;
  grid-template-columns: 180px minmax(0, 1fr) auto;
  min-width: 0;
}

.lead-search__row--ops {
  grid-template-columns: 180px 140px minmax(0, 1fr) auto;
}

.lead-search__add {
  height: var(--lm-control-height);
}

.lead-search__placeholder {
  color: var(--lm-muted);
}

.lead-search__picks {
  align-items: center;
  display: inline-flex;
  flex-wrap: wrap;
  gap: 6px;
  min-width: 0;
}

.lead-search__pick {
  align-items: center;
  display: inline-flex;
  gap: 6px;
  min-width: 0;
}

.lead-search__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.lead-search__chip {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-primary-deep, #3512bc);
  cursor: pointer;
  display: inline-flex;
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
  max-width: 100%;
  padding: 4px 8px 4px 10px;
}

.lead-search__chip span {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.lead-search__chip:hover {
  border-color: #c2405f;
  color: #c2405f;
}

@media (max-width: 767px) {
  .lead-search__row,
  .lead-search__row--ops {
    grid-template-columns: minmax(0, 1fr);
  }

  .lead-search__add {
    width: 100%;
  }
}
</style>
