<template>
  <v-combobox
    v-model="model"
    class="ui-tags-input"
    v-bind="$attrs"
    multiple
    chips
    closable-chips
    hide-details
    variant="outlined"
    density="compact"
    :placeholder="placeholder"
    :chip-props="{ color: 'primary', variant: 'flat', size: 'small' }"
    :delimiters="[',']"
  />
</template>

<script setup lang="ts">
defineOptions({ inheritAttrs: false })

withDefaults(defineProps<{
  placeholder?: string
}>(), {
  placeholder: '',
})

const model = defineModel<string[]>({ default: () => [] })
</script>

<style scoped>
/* The field matches UiInput; each value is a solid purple tag with white text, like the primary button. */
.ui-tags-input :deep(.v-field) {
  --v-field-border-opacity: 1;
  border-radius: 9px;
  font-size: 13px;
}

.ui-tags-input :deep(.v-field__outline) {
  color: #cdd0e6;
}

.ui-tags-input :deep(.v-field--focused .v-field__outline) {
  color: #9486ff;
}

.ui-tags-input :deep(.v-field__input) {
  gap: 6px;
  min-height: var(--lm-control-height);
  padding: 4px 8px;
}

.ui-tags-input :deep(.v-chip) {
  background: linear-gradient(120deg, #6650ee, #5339e5) !important;
  border-radius: 8px;
  color: #fff !important;
  font-size: 12px;
  font-weight: 500;
  height: 26px;
  margin: 0;
}

.ui-tags-input :deep(.v-chip .v-chip__close) {
  color: #fff;
  opacity: 0.8;
}

.ui-tags-input :deep(.v-chip .v-chip__close:hover) {
  opacity: 1;
}
</style>
