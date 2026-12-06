<template>
  <div class="category-bar" role="tablist" aria-label="Categories">
    <button
      v-for="item in items"
      :key="item.value || 'all'"
      type="button"
      role="tab"
      class="category-bar__item"
      :data-category="item.value || 'all'"
      :aria-selected="model === item.value"
      :class="{ 'category-bar__item--on': model === item.value, 'category-bar__item--none': item.count === 0 && model !== item.value }"
      @click="model = item.value"
    >
      <span class="category-bar__icon"><v-icon :icon="item.icon" size="16" /></span>
      <span>{{ item.label }}</span>
      <span class="category-bar__count">{{ item.count.toLocaleString('en-US') }}</span>
    </button>
  </div>
</template>

<script setup lang="ts">
import type { ActivityCategory } from '@/adminDemo'

defineProps<{
  items: { value: ActivityCategory | '', label: string, icon: string, count: number }[]
}>()

const model = defineModel<ActivityCategory | ''>({ required: true })
</script>

<style scoped>
.category-bar {
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin: -2px -4px 0;
  padding: 0 4px 10px;
}

.category-bar__item {
  --tile-bg: var(--lm-lavender);
  --tile-fg: var(--lm-primary);
  align-items: center;
  background: none;
  border: 1px solid transparent;
  border-radius: 11px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  flex: 0 0 auto;
  font: inherit;
  font-size: 13.5px;
  font-weight: 600;
  gap: 8px;
  height: 40px;
  padding: 0 12px 0 6px;
  white-space: nowrap;
}

.category-bar__item:hover {
  background: #f8f7ff;
  color: var(--lm-foreground);
}

.category-bar__item--on,
.category-bar__item--on:hover {
  background: #f6f4ff;
  border-color: var(--lm-primary);
  color: var(--lm-foreground);
}

.category-bar__item--none {
  opacity: 0.6;
}

.category-bar__icon {
  align-items: center;
  background: var(--tile-bg);
  border-radius: 8px;
  color: var(--tile-fg);
  display: inline-flex;
  height: 28px;
  justify-content: center;
  width: 28px;
}

.category-bar__count {
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  font-size: 11.5px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  line-height: 18px;
  min-width: 22px;
  padding: 0 6px;
  text-align: center;
}

.category-bar__item--on .category-bar__count {
  background: var(--lm-primary);
  color: #fff;
}

.category-bar__item[data-category='all'] {
  --tile-bg: #eef0f6;
  --tile-fg: var(--lm-navy);
}

.category-bar__item[data-category='money'] {
  --tile-bg: var(--success-soft);
  --tile-fg: var(--success-strong);
}

.category-bar__item[data-category='marketplace'] {
  --tile-bg: #e8efff;
  --tile-fg: #345caa;
}

.category-bar__item[data-category='settings'] {
  --tile-bg: #eef0f6;
  --tile-fg: var(--lm-muted);
}

.category-bar__item[data-category='security'] {
  --tile-bg: #ffe7eb;
  --tile-fg: #c42f50;
}

.category-bar__item[data-category='integrations'] {
  --tile-bg: var(--yellow-soft);
  --tile-fg: var(--yellow-strong);
}

@media (max-width: 600px) {
  .category-bar {
    gap: 6px;
    margin: 0;
    padding: 0 0 10px;
  }

  .category-bar__item {
    border-color: var(--lm-border);
    font-size: 13px;
    gap: 5px;
    height: 34px;
    padding: 0 8px;
  }

  .category-bar__icon {
    background: none;
    height: 18px;
    width: 18px;
  }
}
</style>
