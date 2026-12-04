<template>
  <ComingSoon
    v-if="admin"
    title="Dashboard"
    text="Marketplace overview: volume, quality and money at a glance."
    icon="mdi-view-dashboard-outline"
    empty-title="Dashboard coming soon"
    empty-text="The admin dashboard is not ready yet."
  />
  <BuyerDashboard v-else-if="buyer" />
  <Dashboard v-else />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import BuyerDashboard from '@/pages/BuyerDashboard.vue'
import ComingSoon from '@/pages/ComingSoon.vue'
import Dashboard from '@/pages/Dashboard.vue'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const role = computed(() => session.payload?.user?.role)
const admin = computed(() => role.value === 'admin')
const buyer = computed(() => role.value === 'buyer')
</script>
