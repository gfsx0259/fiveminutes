<template>
  <label class="crm-field">
    <span class="crm-label">
      <span class="crm-label__text">
        {{ labelOf(field.key) }}
      </span>
      <!-- Above the panel overlay (2400), which would otherwise hide the tip. -->
      <v-tooltip location="top" max-width="300" content-class="crm-hint-tip" :z-index="2600">
        <template #activator="{ props: tipProps }">
          <span
            class="crm-info"
            v-bind="tipProps"
            tabindex="0"
            role="button"
            :aria-label="`About ${labelOf(field.key)}`"
            @click.prevent
          >
            <v-icon icon="mdi-information-outline" size="15" />
          </span>
        </template>
        <span>{{ hintOf(field) }}</span>
      </v-tooltip>
      <span v-if="saved" class="crm-saved">Saved. Type to replace</span>
    </span>
    <span class="crm-control" :class="{ 'crm-control--secret': field.secret }">
      <UiInput
        :model-value="value"
        :placeholder="placeholder"
        :type="field.secret && !revealed ? 'password' : 'text'"
        :aria-label="labelOf(field.key)"
        :aria-required="mustFill"
        autocomplete="off"
        @update:model-value="(next: string) => emit('update', next)"
      />
      <button
        v-if="field.secret"
        type="button"
        class="crm-reveal"
        :aria-label="revealed ? `Hide ${labelOf(field.key)}` : `Show ${labelOf(field.key)}`"
        :aria-pressed="revealed"
        @click.prevent="emit('reveal')"
      >
        <v-icon :icon="revealed ? 'mdi-eye-off' : 'mdi-eye'" size="19" />
      </button>
    </span>
  </label>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import UiInput from '@/components/ui/UiInput.vue'
import { hintOf } from '@/crmFieldHints'
import { MASK, labelOf, type CrmField } from '@/crmConnections'

const props = defineProps<{
  field: CrmField
  value: string
  revealed: boolean
}>()

const emit = defineEmits<{
  update: [value: string]
  reveal: []
}>()

/** A required field with no default: the connection is not saved without a value. */
const mustFill = computed(() => props.field.required && props.field.default === null)
/** A secret already stored comes back as a mask; the partner types only to replace it. */
const saved = computed(() => props.field.secret && props.value.startsWith(MASK))

const placeholder = computed(() => {
  const { default: fallback } = props.field
  if (fallback !== null && fallback !== '') return fallback.includes('{{') ? 'Filled from the lead' : `Default: ${fallback}`
  return mustFill.value ? 'Required' : 'Optional'
})
</script>

<style scoped>
.crm-field {
  display: grid;
  gap: 5px;
}

.crm-label {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
}

.crm-label__text {
  align-items: center;
  display: inline-flex;
  gap: 4px;
}

.crm-info {
  align-items: center;
  border-radius: 50%;
  color: #8f8cc2;
  cursor: help;
  display: inline-flex;
}

.crm-info:hover,
.crm-info:focus-visible {
  color: var(--lm-primary-deep);
}

.crm-info:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 1px;
}

.crm-saved {
  font-weight: 500;
  margin-left: auto;
}

.crm-control {
  display: block;
  position: relative;
}

.crm-control--secret :deep(.ui-input) {
  padding-right: 40px;
}

.crm-reveal {
  align-items: center;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: #2a1e62;
  cursor: pointer;
  display: flex;
  height: 34px;
  justify-content: center;
  padding: 0;
  position: absolute;
  right: 2px;
  top: 50%;
  transform: translateY(-50%);
  width: 34px;
}

.crm-reveal:hover {
  background: #f7f4ff;
}

.crm-reveal:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 1px;
}
</style>
