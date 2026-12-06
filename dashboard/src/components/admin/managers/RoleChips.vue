<template>
  <div class="role-chips" role="group" aria-label="Roles">
    <button
      v-for="role in ROLES"
      :key="role.value"
      type="button"
      class="role-chips__chip"
      :class="{ 'role-chips__chip--on': modelValue.includes(role.value) }"
      :aria-pressed="modelValue.includes(role.value)"
      :title="role.text"
      @click="toggle(role.value)"
    >
      <v-icon :icon="role.icon" size="15" />{{ role.title }}
    </button>
  </div>
</template>

<script setup lang="ts">
import type { ManagerRole } from '@/adminDemo'
import { ROLES } from '@/components/admin/managers/managersModel'

defineProps<{
  modelValue: ManagerRole[]
}>()

const emit = defineEmits<{
  toggle: [role: ManagerRole]
}>()

function toggle(role: ManagerRole): void {
  emit('toggle', role)
}
</script>

<style scoped>
.role-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.role-chips__chip {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 12.5px;
  font-weight: 600;
  gap: 5px;
  height: 30px;
  padding: 0 11px;
}

.role-chips__chip:hover {
  border-color: var(--lm-primary);
}

.role-chips__chip--on {
  background: var(--lm-lavender);
  border-color: var(--lm-primary);
  color: var(--lm-primary-deep);
}
</style>
