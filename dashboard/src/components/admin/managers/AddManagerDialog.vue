<template>
  <FormDialog
    :model-value="open"
    title="Add a manager"
    hint="They get access to the work of the roles you choose."
    icon="mdi-account-plus-outline"
    submit-label="Add manager"
    submit-icon="mdi-plus"
    :max-width="520"
    :loading="saving"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <UiField label="Name" :error="shown.name">
      <UiInput v-model="name" placeholder="Full name" />
    </UiField>
    <UiField label="Work email" :error="shown.email">
      <UiInput v-model="email" type="email" placeholder="name@marshall.io" />
    </UiField>
    <UiField label="Roles" :error="shown.roles">
      <RoleChips :model-value="roles" @toggle="toggle" />
    </UiField>
    <ul class="add-manager__roles">
      <li v-for="role in ROLES" :key="role.value"><b>{{ role.title }}</b> {{ role.text }}</li>
    </ul>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { ManagerRole } from '@/desk'
import { saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'
import RoleChips from '@/components/admin/managers/RoleChips.vue'
import { ROLES } from '@/components/admin/managers/roleModel'
import { validEmail } from '@/components/admin/managers/managersModel'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'

const props = defineProps<{
  open: boolean
  taken: string[]
}>()

const emit = defineEmits<{
  close: []
  submit: [name: string, email: string, roles: ManagerRole[]]
}>()

const name = ref('')
const email = ref('')
const roles = ref<ManagerRole[]>([])
const tried = ref(false)

const problems = computed(() => ({
  name: name.value.trim().length < 2 ? 'Enter the name' : '',
  email: !validEmail(email.value.trim()) ? 'Enter a valid email' : props.taken.includes(email.value.trim().toLowerCase()) ? 'This email is already on the team' : '',
  roles: roles.value.length === 0 ? 'Choose at least one role' : '',
}))
const shown = computed(() => (tried.value ? problems.value : { name: '', email: '', roles: '' }))

watch(() => props.open, (value) => {
  if (value) {
    name.value = ''
    email.value = ''
    roles.value = []
    tried.value = false
  }
})

function toggle(role: ManagerRole): void {
  roles.value = roles.value.includes(role) ? roles.value.filter((item) => item !== role) : [...roles.value, role]
}

function submit(): void {
  tried.value = true
  if (problems.value.name || problems.value.email || problems.value.roles) return
  emit('submit', name.value.trim(), email.value.trim().toLowerCase(), roles.value)
}
</script>

<style scoped>
.add-manager__roles {
  background: #fafaff;
  border-radius: 12px;
  color: var(--lm-muted);
  display: flex;
  flex-direction: column;
  font-size: 12.5px;
  gap: 6px;
  line-height: 1.4;
  list-style: none;
  margin: 0;
  padding: 12px 14px;
}

.add-manager__roles b {
  color: var(--lm-foreground);
}
</style>
