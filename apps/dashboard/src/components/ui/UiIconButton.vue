<template>
  <button
    type="button"
    class="ui-icon-btn"
    :class="[`ui-icon-btn--${variant}`, { 'ui-icon-btn--on': active }]"
    :aria-label="label"
    :title="label"
  >
    <v-icon :icon="icon" :size="variant === 'outline' ? 20 : 18" />
  </button>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  icon: string
  label: string
  variant?: 'ghost' | 'outline'
  active?: boolean
}>(), {
  variant: 'ghost',
  active: false,
})
</script>

<style scoped>
.ui-icon-btn {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  flex: 0 0 auto;
  height: 32px;
  justify-content: center;
  padding: 0;
  width: 32px;
}

.ui-icon-btn--outline {
  background: #fff;
  border: 1px solid #cdd0e6;
  border-radius: 10px;
  color: #343b69;
  height: var(--lm-control-height);
  width: var(--lm-control-height);
}

.ui-icon-btn:hover,
.ui-icon-btn--on {
  background: var(--lm-lavender);
  color: var(--lm-primary-deep);
}

.ui-icon-btn--outline.ui-icon-btn--on {
  border-color: #9486ff;
}
</style>
