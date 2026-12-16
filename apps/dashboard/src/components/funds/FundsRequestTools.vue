<template>
  <div class="funds-tools">
    <UiSearch v-model="search" placeholder="Search requests…" />
    <UiActionMenu :items="statusItems" :menu-min-width="200" @select="status = $event">
      <template #activator="{ menuProps }">
        <UiIconButton v-bind="menuProps" icon="mdi-filter-variant" label="Filter by status" variant="outline" :active="status !== 'all'" />
      </template>
    </UiActionMenu>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import UiActionMenu, { type UiActionMenuItem } from '@/components/ui/UiActionMenu.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import UiSearch from '@/components/ui/UiSearch.vue'

const props = defineProps<{
  deposits: boolean
}>()

const search = defineModel<string>('search', { required: true })
const status = defineModel<string>('status', { required: true })

const statusItems = computed((): UiActionMenuItem[] => [
  { id: 'all', title: 'All statuses' },
  { id: 'pending', title: props.deposits ? 'In review or held' : 'Held' },
  { id: 'completed', title: props.deposits ? 'Credited or paid' : 'Paid' },
  { id: 'rejected', title: 'Rejected' },
  { id: 'cancelled', title: 'Cancelled' },
].map((item) => ({ ...item, icon: item.id === status.value ? 'mdi-check' : 'mdi-blank' })))
</script>

<style scoped>
.funds-tools {
  align-items: center;
  display: flex;
  gap: 8px;
}

@media (max-width: 760px) {
  .funds-tools {
    width: 100%;
  }

  .funds-tools .ui-search {
    flex: 1;
  }
}
</style>
