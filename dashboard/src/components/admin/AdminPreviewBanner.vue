<template>
  <UiBanner
    class="admin-preview"
    tone="info"
    icon="mdi-flask-outline"
    title="Preview with sample data"
    text="Accounts and numbers here are made up to show how this tab works. Your changes stay until the page is reloaded."
  />
</template>

<script setup lang="ts">
import UiBanner from '@/components/ui/UiBanner.vue'
</script>

<style scoped>
.admin-preview {
  margin-bottom: 16px;
}
</style>
