<template>
  <FormDialog
    :model-value="open"
    title="Add company"
    hint="It starts in KYC. When the talk is done, create the owner account from its card."
    icon="mdi-domain-plus"
    submit-label="Add to KYC"
    submit-icon="mdi-plus"
    :max-width="520"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <UiField label="Company name" :error="tried ? nameError : ''">
      <UiInput v-model="name" placeholder="Northwind Capital" autofocus />
    </UiField>
    <UiLabeledField label="Type">
      <UiSegmented v-model="type" :items="TYPES" />
    </UiLabeledField>
    <UiField label="Contact email" :error="tried ? emailError : ''">
      <UiInput v-model="email" type="email" placeholder="owner@company.com" />
    </UiField>
    <UiField label="Telegram (optional)">
      <UiInput v-model="telegram" placeholder="@company_ops" />
    </UiField>
    <UiLabeledField label="Manager">
      <UiSelect v-model="manager" :items="managerItems" placeholder="Choose a manager" />
    </UiLabeledField>
    <UiField label="Note (optional)">
      <UiTextarea v-model="note" :rows="2" placeholder="What they want, who brought them" />
    </UiField>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { ROLE_PLURAL, type AccountRole, type DemoWorld } from '@/adminDemo'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'

const TYPES = [
  { title: ROLE_PLURAL.partner, value: 'partner' },
  { title: ROLE_PLURAL.buyer, value: 'buyer' },
]

const props = defineProps<{
  open: boolean
  role: AccountRole
  world: DemoWorld
  me: string
}>()

const emit = defineEmits<{
  close: []
  add: [input: { role: AccountRole, name: string, contact: string, telegram: string, manager: string, note: string }]
}>()

const name = ref('')
const type = ref<string>('partner')
const email = ref('')
const telegram = ref('')
const manager = ref('')
const note = ref('')
const tried = ref(false)

const managerItems = computed(() => props.world.managers.map((item) => ({ title: item.name, value: item.email })))

const nameError = computed(() => {
  const value = name.value.trim().toLowerCase()
  if (value.length < 2) return 'Enter the company name'
  const taken = props.world.accounts.some((account) => account.name.toLowerCase() === value) || props.world.prospects.some((item) => item.name.toLowerCase() === value)
  return taken ? 'A company with this name already exists' : ''
})

const emailError = computed(() => (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()) ? '' : 'Enter a valid email'))

watch(() => props.open, (value) => {
  if (!value) return
  name.value = ''
  type.value = props.role
  email.value = ''
  telegram.value = ''
  manager.value = props.me
  note.value = ''
  tried.value = false
})

function submit(): void {
  tried.value = true
  if (nameError.value || emailError.value) return
  const handle = telegram.value.trim()
  emit('add', {
    role: type.value === 'buyer' ? 'buyer' : 'partner',
    name: name.value.trim(),
    contact: email.value.trim().toLowerCase(),
    telegram: handle && !handle.startsWith('@') ? `@${handle}` : handle,
    manager: manager.value,
    note: note.value.trim(),
  })
}
</script>
