<template>
  <v-menu v-model="open" :close-on-content-click="false" location="bottom end" offset="6">
    <template #activator="{ props: menuProps }">
      <span class="ui-filter-menu__activator">
        <UiIconButton v-bind="menuProps" icon="mdi-filter-variant" :label="label" variant="outline" :active="count > 0" />
        <span v-if="count" class="ui-filter-menu__badge">{{ count }}</span>
      </span>
    </template>
    <div class="ui-filter-menu" role="dialog" :aria-label="label">
      <header class="ui-filter-menu__head">
        <strong>{{ label }}</strong>
        <button v-if="count" type="button" class="ui-filter-menu__reset" @click="emit('reset')">Reset all</button>
      </header>
      <div class="ui-filter-menu__body">
        <slot />
      </div>
      <footer class="ui-filter-menu__foot">
        <UiButton @click="open = false">Done</UiButton>
      </footer>
    </div>
  </v-menu>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'

withDefaults(defineProps<{
  count: number
  label?: string
}>(), {
  label: 'Filters',
})

const emit = defineEmits<{
  reset: []
}>()

const open = ref(false)
</script>

<style scoped>
.ui-filter-menu__activator {
  display: inline-flex;
  position: relative;
}

.ui-filter-menu__badge {
  align-items: center;
  background: var(--lm-primary);
  border: 2px solid #fff;
  border-radius: 999px;
  color: #fff;
  display: inline-flex;
  font-size: 10px;
  font-weight: 700;
  height: 18px;
  justify-content: center;
  min-width: 18px;
  padding: 0 4px;
  pointer-events: none;
  position: absolute;
  right: -6px;
  top: -6px;
}

.ui-filter-menu {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: 0 14px 34px #2720642b, var(--lm-shadow);
  display: flex;
  flex-direction: column;
  max-width: calc(100vw - 32px);
  width: 340px;
}

.ui-filter-menu__head {
  align-items: center;
  display: flex;
  justify-content: space-between;
  padding: 14px 16px 6px;
}

.ui-filter-menu__head strong {
  font-size: 15px;
}

.ui-filter-menu__reset {
  background: none;
  border: 0;
  color: #c2405f;
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
}

.ui-filter-menu__body {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 8px 16px 12px;
}

.ui-filter-menu__foot {
  border-top: 1px solid var(--lm-lavender);
  display: flex;
  justify-content: flex-end;
  padding: 10px 16px;
}
</style>
