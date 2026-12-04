<template>
  <div>
    <div class="page-head">
      <div>
        <h1>{{ title }}</h1>
        <p>{{ text }}</p>
      </div>
    </div>
    <UiEmpty
      :icon="icon"
      :title="emptyTitle"
      :text="emptyText"
    />
  </div>
</template>

<script setup lang="ts">
import UiEmpty from '@/components/ui/UiEmpty.vue'

withDefaults(defineProps<{
  title: string
  text: string
  icon?: string
  emptyTitle?: string
  emptyText?: string
}>(), {
  icon: 'mdi-progress-wrench',
  emptyTitle: 'Coming soon',
  emptyText: 'This page is not ready yet.',
})
</script>
