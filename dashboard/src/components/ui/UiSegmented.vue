<template>
  <div class="ui-segmented" :class="`ui-segmented--${variant}`" role="group">
    <button
      v-for="item in items"
      :key="item.value"
      type="button"
      class="ui-segmented__item"
      :class="{ 'ui-segmented__item--on': model === item.value }"
      :aria-pressed="model === item.value"
      @click="model = item.value"
    >
      {{ item.title }}
    </button>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  items: { title: string, value: string }[]
  variant?: 'pills' | 'tabs'
}>(), {
  variant: 'pills',
})

const model = defineModel<string>({ required: true })
</script>

<style scoped>
.ui-segmented {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 11px;
  box-shadow: var(--lm-shadow);
  display: inline-flex;
  gap: 2px;
  max-width: 100%;
  overflow-x: auto;
  padding: 3px;
  scrollbar-width: none;
}

.ui-segmented::-webkit-scrollbar {
  display: none;
}

.ui-segmented__item {
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-muted);
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  height: 32px;
  padding: 0 12px;
  white-space: nowrap;
}

.ui-segmented__item:hover {
  color: var(--lm-primary-deep);
}

.ui-segmented__item--on {
  background: var(--lm-lavender);
  color: var(--lm-primary-deep);
}

.ui-segmented--tabs {
  background: none;
  border: 0;
  box-shadow: none;
  gap: 6px;
  padding: 0 0 6px;
}

.ui-segmented--tabs .ui-segmented__item {
  border-radius: 10px;
  font-size: 14px;
  height: 38px;
  padding: 0 18px;
  position: relative;
}

.ui-segmented--tabs .ui-segmented__item--on::after {
  background: var(--lm-primary);
  border-radius: 2px;
  bottom: -6px;
  content: '';
  height: 2px;
  left: 50%;
  position: absolute;
  transform: translateX(-50%);
  width: 22px;
}
</style>
