<template>
  <span />
</template>

<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()

const role = session.payload?.user?.role
const firstOpen = (paths: string[]): string => paths.find((path) => session.canOpen(path)) ?? '/leads'
const home = role === 'partner'
  ? firstOpen(['/dashboard', '/stock', '/orders'])
  : role === 'buyer'
    ? firstOpen(['/dashboard', '/demands', '/integration', '/leads'])
    : firstOpen(['/dashboard', '/orders', '/leads'])
void useRouter().replace(home)
</script>
