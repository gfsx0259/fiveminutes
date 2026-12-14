<template>
  <div v-if="!desk.ready" class="desk-gate" aria-busy="true">
    <UiBanner v-if="broken" tone="danger" icon="mdi-cloud-alert-outline" title="The admin data did not load" text="Check the connection and try again. Nothing was changed.">
      <UiButton icon="mdi-refresh" :disabled="desk.loading" @click="desk.load()">Try again</UiButton>
    </UiBanner>
    <template v-else>
      <UiSkeleton width="min(420px, 100%)" height="52px" radius="12px" />
      <div class="desk-gate__figures">
        <UiSkeleton v-for="index in 4" :key="index" height="104px" radius="16px" />
      </div>
      <UiSkeleton height="420px" radius="18px" />
    </template>
  </div>
  <template v-else>
    <UiBanner v-if="desk.failed.length" class="desk-gate__partial" tone="warning" icon="mdi-cloud-alert-outline" :title="`Not up to date: ${desk.failed.join(', ')}`" text="These figures did not load and may be empty or old.">
      <UiButton variant="outline" icon="mdi-refresh" :disabled="desk.loading" @click="desk.load()">Try again</UiButton>
    </UiBanner>
    <slot />
  </template>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import UiBanner from '@/components/ui/UiBanner.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiSkeleton from '@/components/ui/UiSkeleton.vue'
import { useDeskStore } from '@/stores/desk'

const desk = useDeskStore()
const broken = computed(() => desk.failed.includes('companies'))
</script>

<style scoped>
.desk-gate {
  display: grid;
  gap: 18px;
}

.desk-gate__figures {
  display: grid;
  gap: 14px;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
}

.desk-gate__partial {
  margin-bottom: 16px;
}
</style>
