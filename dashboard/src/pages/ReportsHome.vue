<template>
  <ComingSoon
    v-if="admin"
    title="Reports"
    text="Admin reports across partners, buyers and the marketplace."
    icon="mdi-chart-timeline-variant"
    empty-title="Reports coming soon"
    empty-text="Admin reports are not ready yet."
  />
  <Reports v-else />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import ComingSoon from '@/pages/ComingSoon.vue'
import Reports from '@/pages/Reports.vue'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const admin = computed(() => session.payload?.user?.role === 'admin')
</script>
