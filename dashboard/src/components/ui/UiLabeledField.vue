<template>
  <div class="ui-labeled-field">
    <span class="ui-labeled-field__label">
      {{ label }}<em v-if="required" class="ui-labeled-field__req" aria-hidden="true">*</em>
    </span>
    <slot />
  </div>
</template>

<script setup lang="ts">
defineProps<{
  label: string
  required?: boolean
}>()
</script>

<style scoped>
.ui-labeled-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.ui-labeled-field__label {
  color: #5c6078;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
}

.ui-labeled-field__req {
  color: #d6393f;
  font-style: normal;
  font-weight: 700;
  margin-left: 2px;
}

.ui-labeled-field :deep(.ui-select) {
  width: 100%;
}
</style>