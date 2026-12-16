<template>
  <textarea
    v-bind="$attrs"
    class="ui-textarea"
    :value="modelValue ?? ''"
    :rows="rows"
    :disabled="disabled"
    :placeholder="placeholder"
    @input="emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
  />
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  modelValue?: string | null
  rows?: number
  placeholder?: string
  disabled?: boolean
}>(), {
  modelValue: '',
  rows: 2,
  placeholder: '',
  disabled: false,
})

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()
</script>

<style scoped>
.ui-textarea {
  background: #fff;
  border: 1px solid #cdd0e6;
  border-radius: 9px;
  box-sizing: border-box;
  color: var(--lm-foreground);
  font: inherit;
  font-size: 13px;
  line-height: 1.45;
  min-width: 0;
  padding: 8px 12px;
  resize: vertical;
  width: 100%;
}

.ui-textarea::placeholder {
  color: var(--lm-muted);
  opacity: 0.8;
}

.ui-textarea:focus,
.ui-textarea:focus-visible {
  border-color: #9486ff;
  box-shadow: 0 0 0 3px rgb(148 134 255 / 38%);
  outline: none;
}

.ui-textarea:disabled {
  cursor: not-allowed;
  opacity: 0.52;
}
</style>
