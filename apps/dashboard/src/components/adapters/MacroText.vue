<template>
  <span class="macro-text"><template v-for="(token, index) in parts" :key="index"><span v-if="token.kind === 'text'">{{ token.text }}</span><span v-else class="mac" :class="`mac--${token.kind}`">{{ token.text }}</span></template></span>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { tokens } from '@/crmAdapters'

const props = defineProps<{ text: string }>()
const parts = computed(() => tokens(props.text))
</script>

<style scoped>
.mac {
  border-radius: 5px;
  font-weight: 600;
  padding: 0 4px;
}

.mac--lead {
  background: #e9f1ff;
  color: #2563c7;
}

.mac--static {
  background: #f1ecff;
  color: #5b45e8;
}

.mac--poll {
  background: #fff3df;
  color: #b06a00;
}
</style>
