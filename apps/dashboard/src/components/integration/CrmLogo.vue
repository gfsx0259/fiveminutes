<template>
  <span class="crm-logo" :class="{ 'crm-logo--plain': !src }" :style="{ height: `${size}px`, width: `${size}px`, padding: src ? `${Math.round(size * 0.16)}px` : '0' }" aria-hidden="true">
    <img v-if="src" :src="src" alt="" draggable="false">
    <v-icon v-else icon="mdi-lan-connect" :size="Math.round(size * 0.56)" />
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'

/** Logos live in `assets/crm`, one file per adapter slug (`trackbox.svg`, `irev.png`, …). */
const FILES = import.meta.glob<string>('@/assets/crm/*.{svg,png}', { eager: true, query: '?url', import: 'default' })

const LOGOS = new Map(
  Object.entries(FILES).map(([path, url]) => [path.split('/').pop()!.replace(/\.[^.]+$/, ''), url]),
)

const props = withDefaults(defineProps<{ slug: string, size?: number }>(), { size: 36 })

/** A CRM without a logo shows the generic connection icon. */
const src = computed(() => LOGOS.get(props.slug) ?? null)
</script>

<style scoped>
.crm-logo {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 10px;
  box-sizing: border-box;
  display: inline-flex;
  flex-shrink: 0;
  justify-content: center;
  overflow: hidden;
}

.crm-logo--plain {
  background: var(--lm-lavender);
  border-color: transparent;
  color: var(--lm-primary);
}

.crm-logo img {
  display: block;
  height: 100%;
  object-fit: contain;
  width: 100%;
}
</style>
