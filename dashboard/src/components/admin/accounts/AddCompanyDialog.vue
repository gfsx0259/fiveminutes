<template>
  <FormDialog
    :model-value="open"
    title="Add company"
    :hint="step === 'form' ? 'The team adds every company. We create the owner account, the owner invites their own staff.' : 'Check the matches before you confirm. They are signals, nothing is blocked.'"
    icon="mdi-domain-plus"
    :submit-label="step === 'form' ? 'Check and continue' : 'Add company'"
    :submit-icon="step === 'form' ? 'mdi-arrow-right' : 'mdi-check'"
    :max-width="540"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <template v-if="step === 'form'">
      <UiField label="Type">
        <UiSegmented v-model="kind" :items="kindItems" />
      </UiField>
      <UiField label="Company name" :error="tried ? nameError : ''">
        <UiInput v-model="name" :placeholder="kind === 'partner' ? 'Northwind Capital' : 'Pixel Harbor Media'" autofocus />
      </UiField>
      <UiField label="Owner email" :error="tried ? emailError : ''">
        <UiInput v-model="email" type="email" placeholder="owner@company.com" />
      </UiField>
      <UiField label="Telegram (optional)">
        <UiInput v-model="telegram" placeholder="@company_owner" />
      </UiField>
      <UiField label="Manager">
        <UiSelect v-model="manager" :items="managerItems" placeholder="Unassigned" empty-label="Unassigned" clearable />
      </UiField>
      <UiField label="Internal note (optional)">
        <UiTextarea v-model="note" :rows="2" placeholder="Who brought them, what was agreed" />
      </UiField>
    </template>

    <template v-else>
      <div class="add-company__summary">
        <AccountAvatar :name="name.trim()" :role="kind" />
        <span class="add-company__who">
          <strong>{{ name.trim() }}</strong>
          <small>{{ ROLE_TITLE[kind] }} · {{ email.trim().toLowerCase() }}<template v-if="normalizedTelegram"> · {{ normalizedTelegram }}</template></small>
        </span>
        <button type="button" class="add-company__back" @click="step = 'form'">Edit</button>
      </div>
      <section v-if="found.length" class="add-company__warn" role="alert">
        <h3><v-icon icon="mdi-alert-outline" size="18" />{{ found.length }} {{ found.length === 1 ? 'match' : 'matches' }} with existing companies</h3>
        <OverlapsPanel :items="found" :linked="false" />
        <p>You can still add the company. Ask them about it during KYC, and check the wallets when they appear.</p>
      </section>
      <section v-else class="add-company__ok">
        <OverlapsPanel :items="[]" />
        <p>Telegram and email domain are not used by any other company.</p>
      </section>
      <p class="add-company__note">The owner gets an email with a link to set a password. The company starts at the Invited stage in the pipeline.</p>
    </template>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { accountExtras, ROLE_TITLE, type AccountRole, type DemoAccount } from '@/adminDemo'
import AccountAvatar from '@/components/admin/accounts/AccountAvatar.vue'
import { accountManagers, accountTarget, sharedOverlaps, type ListType } from '@/components/admin/accounts/accountFacts'
import OverlapsPanel from '@/components/admin/accounts/OverlapsPanel.vue'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'

const props = defineProps<{
  open: boolean
  role: ListType
}>()

const emit = defineEmits<{
  close: []
  added: [account: DemoAccount]
}>()

const demo = useAdminDemoStore()
const session = useSessionStore()
const step = ref<'form' | 'review'>('form')
const kind = ref<AccountRole>('partner')
const name = ref('')
const email = ref('')
const telegram = ref('')
const manager = ref<string | null>(null)
const note = ref('')
const tried = ref(false)

const kindItems = [
  { title: ROLE_TITLE.partner, value: 'partner' },
  { title: ROLE_TITLE.buyer, value: 'buyer' },
]

const managerItems = computed(() => accountManagers(demo.world, ''))

const normalizedTelegram = computed(() => {
  const value = telegram.value.trim().replace(/^https?:\/\/t\.me\//i, '').replace(/^@/, '')
  return value ? `@${value}` : ''
})

const nameError = computed(() => {
  const value = name.value.trim()
  if (value.length < 2) return 'Enter the company name'
  if (demo.accounts.some((account) => account.name.toLowerCase() === value.toLowerCase())) return 'A company with this name already exists'
  return ''
})

const emailError = computed(() => {
  const value = email.value.trim().toLowerCase()
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return 'Enter a valid email'
  const taken = demo.accounts.find((account) => account.members.some((member) => member.email.toLowerCase() === value))
  if (taken) return `This email already belongs to ${taken.name}`
  return ''
})

function build(): DemoAccount {
  const now = Date.now()
  const owner = email.value.trim().toLowerCase()
  return {
    ...accountExtras(),
    stage: 'invited',
    stageSince: now,
    manager: manager.value ?? '',
    invitedBy: session.payload?.user?.email ?? 'admin',
    telegram: normalizedTelegram.value,
    id: crypto.randomUUID(),
    role: kind.value,
    name: name.value.trim(),
    email: owner,
    status: 'invited',
    createdAt: now,
    balanceCents: 0,
    heldCents: 0,
    markupPercent: null,
    countries: [],
    verticals: [],
    members: [{ id: crypto.randomUUID(), email: owner, role: 'Owner', team: 'Account', lastSeenAt: null, twoFactor: false }],
    notes: note.value.trim(),
    crm: null,
    api: kind.value === 'buyer' ? { keyCreatedAt: now, lastLeadAt: null } : null,
    trafficSources: [],
  }
}

const found = computed(() => {
  if (step.value !== 'review') return []
  const seen = new Set<string>()
  return sharedOverlaps(demo.world, build()).filter((item) => {
    const key = `${item.kind}:${item.value}:${item.otherId}`
    if (seen.has(key)) return false
    seen.add(key)
    return true
  })
})

watch(() => props.open, (value) => {
  if (!value) return
  step.value = 'form'
  kind.value = props.role === 'buyer' ? 'buyer' : 'partner'
  name.value = ''
  email.value = ''
  telegram.value = ''
  manager.value = null
  note.value = ''
  tried.value = false
})

function submit(): void {
  if (step.value === 'form') {
    tried.value = true
    if (nameError.value || emailError.value) return
    step.value = 'review'
    return
  }
  const account = build()
  demo.world.accounts.push(account)
  const matches = found.value.length
  demo.log('accounts', `Added ${ROLE_TITLE[account.role].toLowerCase()} ${account.name} and created the owner account for ${account.email}${matches ? `, ${matches} ${matches === 1 ? 'match' : 'matches'} with other companies` : ''}`, accountTarget(account))
  emit('added', account)
}
</script>

<style scoped>
.add-company__summary,
.add-company__warn,
.add-company__ok,
.add-company__note {
  min-width: 0;
}

.add-company__summary {
  align-items: center;
  background: #f8f7ff;
  border-radius: 12px;
  display: flex;
  gap: 12px;
  padding: 10px 12px;
}

.add-company__who {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.add-company__summary strong {
  font-size: 14px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.add-company__summary small {
  color: var(--lm-muted);
  font-size: 12.5px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.add-company__back {
  background: none;
  border: 0;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
}

.add-company__warn,
.add-company__ok {
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 12px 14px;
}

.add-company__warn {
  border-color: #f1d3a0;
}

.add-company__warn h3 {
  align-items: center;
  color: var(--yellow-strong);
  display: flex;
  font-size: 14px;
  gap: 6px;
  margin: 0;
}

.add-company__warn p,
.add-company__ok p,
.add-company__note {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: 0;
}
</style>
