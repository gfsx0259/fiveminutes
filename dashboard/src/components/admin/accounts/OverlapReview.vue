<template>
  <section v-if="items.length" class="overlap-review overlap-review--warn" role="alert">
    <h3><v-icon icon="mdi-alert-outline" size="18" />{{ items.length }} {{ items.length === 1 ? 'match' : 'matches' }} with existing companies</h3>
    <OverlapsPanel :items="items" :linked="false" />
    <p>{{ warning }}</p>
  </section>
  <section v-else class="overlap-review">
    <OverlapsPanel :items="[]" />
    <p>Telegram and email domain are not used by any other company.</p>
  </section>
</template>

<script setup lang="ts">
import type { DemoOverlap } from '@/adminDemo'
import OverlapsPanel from '@/components/admin/accounts/OverlapsPanel.vue'

defineProps<{
  items: DemoOverlap[]
  warning: string
}>()
</script>

<style scoped>
.overlap-review {
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
  padding: 12px 14px;
}

.overlap-review--warn {
  border-color: #f1d3a0;
}

.overlap-review h3 {
  align-items: center;
  color: var(--yellow-strong);
  display: flex;
  font-size: 14px;
  gap: 6px;
  margin: 0;
}

.overlap-review p {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: 0;
}
</style>
