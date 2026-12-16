<template>
  <span class="account-status" :class="{ 'account-status--stack': stack }">
    <StatusChip v-if="!compact || row.status !== 'active' || badges.length === 0" :status="row.status" :tone="STATUS_VIEW[row.status].tone" :label="STATUS_VIEW[row.status].label" />
    <StatusChip v-for="badge in badges" :key="badge.key" :status="badge.key" :tone="badge.tone" :label="badge.label" :dot="compact" />
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import StatusChip from '@/components/StatusChip.vue'
import { badgesOf, STATUS_VIEW, type AccountRow } from '@/components/admin/accounts/accountFacts'

const props = withDefaults(defineProps<{
  row: AccountRow
  stack?: boolean
  compact?: boolean
}>(), {
  stack: false,
  compact: false,
})

const badges = computed(() => badgesOf(props.row))
</script>

<style scoped>
.account-status {
  align-items: center;
  display: inline-flex;
  flex-wrap: wrap;
  gap: 4px;
  max-width: 100%;
}

.account-status--stack {
  align-items: flex-start;
  flex-direction: column;
}
</style>
