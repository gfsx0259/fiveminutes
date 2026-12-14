<template>
  <UiButton
    v-if="!hideRefresh"
    variant="outline"
    icon="mdi-refresh"
    :loading="refreshLoading"
    @click="emit('refresh')"
  >
    Refresh
  </UiButton>
  <UiActionMenu :items="menuItems" @select="onMenuSelect">
    <template #activator="{ menuProps }">
      <UiButton v-bind="menuProps" variant="outline" icon="mdi-dots-horizontal">
        More
      </UiButton>
    </template>
  </UiActionMenu>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import UiActionMenu, { type UiActionMenuItem } from '@/components/ui/UiActionMenu.vue'
import UiButton from '@/components/ui/UiButton.vue'

const props = withDefaults(defineProps<{
  refreshLoading?: boolean
  exportDisabled?: boolean
  hideRefresh?: boolean
  /** Extra More-menu rows before Export (e.g. column toggles). */
  extraItems?: UiActionMenuItem[]
}>(), {
  hideRefresh: false,
  extraItems: () => [],
})

const emit = defineEmits<{
  refresh: []
  export: []
  select: [id: string]
}>()

const menuItems = computed(() => [
  ...props.extraItems,
  {
    id: 'export',
    title: 'Export',
    icon: 'mdi-download',
    disabled: props.exportDisabled,
  },
])

function onMenuSelect(id: string): void {
  if (id === 'export') {
    emit('export')
    return
  }
  emit('select', id)
}
</script>