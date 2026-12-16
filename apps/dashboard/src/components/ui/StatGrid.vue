<template>
  <div class="stat-grid-wrap">
    <div
      class="stat-grid"
      :class="{ 'stat-grid--hero': hero, 'stat-grid--odd': count % 2 === 1 && min === 0, 'stat-grid--fluid': min > 0 }"
      :style="{ '--count': count, '--rest': Math.max(1, count - 1), '--min': `${min}px` }"
    >
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  count: number
  hero?: boolean
  min?: number
}>(), {
  hero: false,
  min: 0,
})
</script>

<style scoped>
.stat-grid-wrap {
  container-type: inline-size;
  min-width: 0;
}

.stat-grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(var(--count), minmax(0, 1fr));
}

.stat-grid--hero {
  grid-template-columns: minmax(0, 1.4fr) repeat(var(--rest), minmax(0, 1fr));
}

.stat-grid.stat-grid--fluid {
  gap: 10px;
  grid-template-columns: repeat(auto-fit, minmax(var(--min), 1fr));
}

@container (max-width: 1040px) {
  .stat-grid:not(.stat-grid--fluid),
  .stat-grid--hero {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .stat-grid--odd > :deep(:first-child) {
    grid-column: 1 / -1;
  }
}

@container (max-width: 560px) {
  .stat-grid:not(.stat-grid--fluid),
  .stat-grid--hero {
    gap: 12px;
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
