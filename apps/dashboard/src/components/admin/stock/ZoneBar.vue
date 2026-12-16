<template>
  <span class="zone-bar" :class="{ 'zone-bar--big': big }" role="img" tabindex="0" :aria-label="label">
    <span class="zone-bar__track">
      <i
        v-for="slice in shown"
        :key="slice.segment.id"
        :style="{ width: `${(slice.count / total) * 100}%`, background: slice.segment.color }"
      />
    </span>
    <v-tooltip activator="parent" location="top" max-width="320" :disabled="total === 0">
      <span class="zone-bar__tip">
        <span v-for="slice in shown" :key="slice.segment.id" class="zone-bar__line">
          <i :style="{ background: slice.segment.color }" />
          {{ lineOf(slice) }}
        </span>
      </span>
    </v-tooltip>
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { dollars } from '@/money'
import { countText, LEAVING, type SegmentSlice } from './stockView'

const props = withDefaults(defineProps<{
  slices: SegmentSlice[]
  prices?: boolean
  big?: boolean
}>(), {
  prices: false,
  big: false,
})

const shown = computed(() => props.slices.filter((slice) => slice.count > 0))
const total = computed(() => shown.value.reduce((sum, slice) => sum + slice.count, 0))
const label = computed(() => (total.value === 0 ? 'No leads' : shown.value.map(lineOf).join('. ')))

function lineOf(slice: SegmentSlice): string {
  const what = `${countText(slice.count, 'lead', 'leads')} ${slice.segment.id === LEAVING ? 'leaving soon' : slice.segment.title}`
  if (!slice.segment.onShelf) return `${what}, day orders only`
  if (!props.prices) return what
  return `${what} at ${dollars(slice.priceCents / 100)}`
}
</script>

<style scoped>
.zone-bar {
  cursor: help;
  display: flex;
  min-width: 0;
  outline: none;
  width: 100%;
}

.zone-bar__track {
  background: var(--lm-lavender);
  border-radius: 999px;
  display: flex;
  gap: 1px;
  height: 8px;
  overflow: hidden;
  width: 100%;
}

.zone-bar--big .zone-bar__track {
  gap: 2px;
  height: 14px;
}

.zone-bar__track i {
  display: block;
  height: 100%;
  min-width: 3px;
}

.zone-bar:focus-visible .zone-bar__track {
  box-shadow: 0 0 0 3px #9486ff66;
}

.zone-bar__tip {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.zone-bar__line {
  align-items: center;
  display: flex;
  gap: 8px;
}

.zone-bar__line i {
  border-radius: 50%;
  flex: 0 0 8px;
  height: 8px;
}
</style>
