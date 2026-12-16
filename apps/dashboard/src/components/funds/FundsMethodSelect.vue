<template>
  <UiSelect v-model="model" :items="methods" item-title="label" item-value="id">
    <template #value="{ items }">
      <span v-if="items[0]" class="funds-method">
        <FundsMethodIcon :method="String(items[0].value)" />
        {{ items[0].title }}
      </span>
    </template>
    <template #option="{ item }">
      <span class="funds-method">
        <FundsMethodIcon :method="String(item.value)" :size="22" />
        {{ item.title }}
      </span>
    </template>
  </UiSelect>
</template>

<script setup lang="ts">
import FundsMethodIcon from '@/components/funds/FundsMethodIcon.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import type { FundsMethod } from '@/funds'

defineProps<{
  methods: FundsMethod[]
}>()

const model = defineModel<string>({ required: true })
</script>

<style scoped>
.funds-method {
  align-items: center;
  color: var(--lm-foreground);
  display: inline-flex;
  font-weight: 600;
  gap: 10px;
}
</style>
