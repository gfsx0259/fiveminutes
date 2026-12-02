<template>
  <span class="ui-skeleton" :style="{ width, height, borderRadius: radius }" aria-hidden="true" />
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  width?: string
  height?: string
  radius?: string
}>(), {
  width: '100%',
  height: '14px',
  radius: '8px',
})
</script>

<style scoped>
.ui-skeleton {
  animation: ui-skeleton-shine 1.4s ease-in-out infinite;
  background: linear-gradient(90deg, #efedfb 0%, #f7f6ff 45%, #efedfb 90%);
  background-size: 200% 100%;
  display: block;
  max-width: 100%;
}

@keyframes ui-skeleton-shine {
  from {
    background-position: 100% 0;
  }

  to {
    background-position: -100% 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .ui-skeleton {
    animation: none;
  }
}
</style>
