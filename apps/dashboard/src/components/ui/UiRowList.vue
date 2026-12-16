<template>
  <div class="ui-row-list">
    <template v-if="loading">
      <div v-for="index in 5" :key="index" class="ui-row-list__row ui-row-list__row--static">
        <UiSkeleton width="34px" height="34px" radius="10px" />
        <span class="ui-row-list__skeleton"><UiSkeleton width="70%" /><UiSkeleton width="45%" height="11px" /></span>
      </div>
    </template>
    <slot v-else-if="items.length === 0" name="empty" />
    <template v-else>
      <component
        :is="clickable ? 'button' : 'div'"
        v-for="item in items"
        :key="String((item as Record<string, unknown>)[itemKey])"
        :type="clickable ? 'button' : undefined"
        class="ui-row-list__row"
        :class="{ 'ui-row-list__row--static': !clickable }"
        @click="clickable && emit('pick', item)"
      >
        <slot name="row" :item="item" />
      </component>
    </template>
  </div>
</template>

<script setup lang="ts" generic="T extends object">
import UiSkeleton from '@/components/ui/UiSkeleton.vue'

withDefaults(defineProps<{
  items: T[]
  itemKey: string
  loading?: boolean
  clickable?: boolean
}>(), {
  loading: false,
  clickable: false,
})

const emit = defineEmits<{
  pick: [item: T]
}>()
</script>

<style scoped>
.ui-row-list {
  display: flex;
  flex-direction: column;
}

.ui-row-list__row {
  align-items: center;
  background: none;
  border: 0;
  border-bottom: 1px solid var(--lm-lavender);
  color: inherit;
  cursor: pointer;
  display: flex;
  font: inherit;
  gap: 12px;
  padding: 12px 2px;
  text-align: left;
  width: 100%;
}

.ui-row-list__row:last-child {
  border-bottom: 0;
}

.ui-row-list__row--static {
  cursor: default;
}

.ui-row-list__skeleton {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6px;
}
</style>
