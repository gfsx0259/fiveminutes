<template>
  <AdminDashboard v-if="admin" />
  <BuyerDashboard v-else-if="buyer" />
  <Dashboard v-else />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import AdminDashboard from '@/pages/AdminDashboard.vue'
import BuyerDashboard from '@/pages/BuyerDashboard.vue'
import Dashboard from '@/pages/Dashboard.vue'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const role = computed(() => session.payload?.user?.role)
const admin = computed(() => role.value === 'admin')
const buyer = computed(() => role.value === 'buyer')
</script>
