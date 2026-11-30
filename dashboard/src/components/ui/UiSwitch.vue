<template>
  <label class="ui-switch" :class="{ 'ui-switch--disabled': disabled }">
    <input
      type="checkbox"
      role="switch"
      :checked="modelValue"
      :disabled="disabled"
      :aria-label="ariaLabel"
      @change="emit('update:modelValue', ($event.target as HTMLInputElement).checked)"
    >
    <span />
  </label>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  modelValue?: boolean
  disabled?: boolean
  ariaLabel?: string
}>(), {
  modelValue: false,
  disabled: false,
  ariaLabel: undefined,
})

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()
</script>

<style scoped>
.ui-switch {
  cursor: pointer;
  display: inline-block;
  flex: none;
  height: 22px;
  position: relative;
  vertical-align: middle;
  width: 40px;
}

.ui-switch--disabled {
  cursor: default;
  opacity: 0.5;
}

.ui-switch input {
  height: 0;
  opacity: 0;
  position: absolute;
  width: 0;
}

.ui-switch span {
  background: #c9ccdf;
  border-radius: 999px;
  inset: 0;
  position: absolute;
  transition: background 0.15s;
}

.ui-switch span::after {
  background: #fff;
  border-radius: 50%;
  content: '';
  height: 16px;
  left: 3px;
  position: absolute;
  top: 3px;
  transition: transform 0.15s;
  width: 16px;
}

.ui-switch input:checked + span {
  background: var(--lm-primary);
}

.ui-switch input:checked + span::after {
  transform: translateX(18px);
}

.ui-switch input:focus-visible + span {
  box-shadow: 0 0 0 3px #6847e833;
}
</style>
