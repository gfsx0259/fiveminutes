<template>
  <div v-if="items.length" class="ui-filter-chips" aria-label="Active filters">
    <span v-for="item in items" :key="item.key" class="ui-filter-chips__chip">
      {{ item.label }}
      <button type="button" :aria-label="`Remove ${item.label}`" @click="emit('remove', item.key)">
        <v-icon icon="mdi-close" size="14" />
      </button>
    </span>
    <button v-if="items.length > 1" type="button" class="ui-filter-chips__clear" @click="emit('clear')">Clear all</button>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  items: { key: string, label: string }[]
}>()

const emit = defineEmits<{
  remove: [key: string]
  clear: []
}>()
</script>

<style scoped>
.ui-filter-chips {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 12px;
}

.ui-filter-chips__chip {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-size: 12.5px;
  font-weight: 600;
  gap: 2px;
  padding: 4px 4px 4px 12px;
}

.ui-filter-chips__chip button {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 50%;
  color: inherit;
  cursor: pointer;
  display: inline-flex;
  height: 22px;
  justify-content: center;
  width: 22px;
}

.ui-filter-chips__chip button:hover {
  background: #ddd7ff;
}

.ui-filter-chips__clear {
  background: none;
  border: 0;
  color: var(--lm-muted);
  cursor: pointer;
  font: inherit;
  font-size: 12.5px;
  font-weight: 600;
  margin-left: 4px;
}

.ui-filter-chips__clear:hover {
  color: var(--lm-primary-deep);
}
</style>
