<template>
  <span class="status-icon" :class="`status-icon--${tone}`" role="img" :aria-label="label" :title="label">
    <v-icon :icon="ICONS[tone]" :size="size" />
  </span>
</template>

<script setup lang="ts">
/** The outcome of a send: done, failed, or still waiting for another try. Same look as the checks in the postback preview. */
withDefaults(defineProps<{ tone: 'ok' | 'bad' | 'wait', label?: string, size?: number }>(), { label: '', size: 18 })

const ICONS = {
  ok: 'mdi-check-circle-outline',
  bad: 'mdi-alert-circle-outline',
  wait: 'mdi-clock-outline',
}
</script>

<style scoped>
.status-icon {
  align-items: center;
  display: inline-flex;
  flex-shrink: 0;
}

.status-icon--ok { color: var(--success-strong); }
.status-icon--bad { color: #e5484d; }
.status-icon--wait { color: #d98a00; }
</style>
