<template>
  <i class="funds-method-icon" :data-crypto="crypto" :style="{ '--size': `${size}px` }" aria-hidden="true">
    <template v-if="crypto">₮</template>
    <v-icon v-else icon="mdi-bank-outline" :size="Math.round(size * 0.62)" />
  </i>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { isCrypto } from '@/funds'

const props = withDefaults(defineProps<{
  method: string
  size?: number
}>(), {
  size: 24,
})

const crypto = computed(() => isCrypto(props.method))
</script>

<style scoped>
.funds-method-icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 50%;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: 0 0 var(--size);
  font-size: calc(var(--size) * 0.6);
  font-style: normal;
  font-weight: 700;
  height: var(--size);
  justify-content: center;
  line-height: 1;
  width: var(--size);
}

.funds-method-icon[data-crypto='true'] {
  background: #26a17b;
  color: #fff;
}
</style>
