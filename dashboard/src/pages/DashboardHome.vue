<template>
  <BuyerDashboard v-if="buyer" />
  <Dashboard v-else />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import BuyerDashboard from '@/pages/BuyerDashboard.vue'
import Dashboard from '@/pages/Dashboard.vue'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const buyer = computed(() => session.payload?.user?.role === 'buyer')
</script>
