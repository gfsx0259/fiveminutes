<template>
  <span class="funds-kind" :data-kind="kind">
    <v-icon :icon="kindIcon(kind)" size="15" />
    {{ kindLabel(kind) }}
  </span>
</template>

<script setup lang="ts">
import { kindIcon, kindLabel, type FundsKind } from '@/funds'

defineProps<{
  kind: FundsKind
}>()
</script>

<style scoped>
.funds-kind {
  align-items: center;
  display: inline-flex;
  font-weight: 600;
  gap: 6px;
  white-space: nowrap;
}

.funds-kind[data-kind='deposit'] .v-icon {
  color: #1f9d6b;
}

.funds-kind[data-kind='withdrawal'] .v-icon {
  color: #e0607e;
}
</style>
