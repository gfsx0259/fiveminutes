<template>
  <div class="ui-empty" :class="{ 'ui-empty--compact': compact, 'ui-empty--plain': plain }">
    <v-icon :icon="icon" :size="compact ? 30 : 40" class="ui-empty__icon" />
    <strong class="ui-empty__title">{{ title }}</strong>
    <p v-if="text" class="ui-empty__text">{{ text }}</p>
    <div v-if="$slots.default" class="ui-empty__actions">
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  icon: string
  title: string
  text?: string
  compact?: boolean
  plain?: boolean
}>(), {
  text: '',
  compact: false,
  plain: false,
})
</script>

<style scoped>
.ui-empty {
  align-items: center;
  background-color: #fbfbff;
  background-image: radial-gradient(#d9d6f5 1.2px, transparent 1.2px);
  background-size: 22px 22px;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  justify-content: center;
  padding: 36px 24px;
  text-align: center;
}

.ui-empty--plain {
  background: none;
}

.ui-empty--compact {
  gap: 4px;
  padding: 22px 16px;
}

.ui-empty__icon {
  color: var(--lm-primary);
  margin-bottom: 4px;
}

.ui-empty__title {
  color: var(--lm-foreground);
  font-size: 16px;
  font-weight: 700;
  letter-spacing: -0.3px;
}

.ui-empty--compact .ui-empty__title {
  font-size: 14px;
}

.ui-empty__text {
  color: var(--lm-muted);
  font-size: 13px;
  line-height: 1.45;
  margin: 0;
  max-width: 420px;
}

.ui-empty__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: center;
  margin-top: 10px;
}
</style>
