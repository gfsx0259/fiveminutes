<template>
  <label class="ui-search">
    <v-icon icon="mdi-magnify" size="18" />
    <input v-model="model" type="search" :placeholder="placeholder" :aria-label="placeholder">
  </label>
</template>

<script setup lang="ts">
defineProps<{
  placeholder: string
}>()

const model = defineModel<string>({ required: true })
</script>

<style scoped>
.ui-search {
  align-items: center;
  background: #fff;
  border: 1px solid #cdd0e6;
  border-radius: 10px;
  box-sizing: border-box;
  color: var(--lm-muted);
  cursor: text;
  display: flex;
  gap: 8px;
  height: var(--lm-control-height);
  min-width: 0;
  padding: 0 12px;
}

.ui-search:focus-within {
  border-color: #9486ff;
  box-shadow: 0 0 0 3px rgb(148 134 255 / 38%);
}

.ui-search input {
  background: transparent;
  border: 0;
  color: var(--lm-foreground);
  flex: 1;
  font: inherit;
  font-size: 13px;
  min-width: 200px;
  outline: none;
}

.ui-search input::placeholder {
  color: var(--lm-muted);
  opacity: 0.8;
}

@media (max-width: 760px) {
  .ui-search input {
    min-width: 0;
  }
}
</style>
