<template>
  <FormDialog
    :model-value="open"
    title="Add company"
    :hint="step === 'form' ? 'The team adds every company. The owner then invites their own staff.' : 'Check the matches before you confirm. They are signals, nothing is blocked.'"
    icon="mdi-domain-plus"
    :submit-label="step === 'form' ? 'Check and continue' : confirmLabel"
    :submit-icon="step === 'form' ? 'mdi-arrow-right' : 'mdi-check'"
    :max-width="540"
    :loading="saving"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <template v-if="step === 'form'">
      <UiField label="Type">
        <UiSegmented v-model="kind" :items="kindItems" />
      </UiField>
      <UiField label="Start with">
        <div class="add-company__starts" role="radiogroup" aria-label="Start with">
          <button
            v-for="item in STARTS"
            :key="item.value"
            type="button"
            role="radio"
            class="add-company__start"
            :aria-checked="start === item.value"
            :data-on="start === item.value"
            @click="start = item.value"
          >
            <v-icon :icon="item.icon" size="20" />
            <span><strong>{{ item.title }}</strong><small>{{ item.text }}</small></span>
          </button>
        </div>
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

    <div v-else class="add-company__review">
      <div class="add-company__summary">
        <AccountAvatar :name="name.trim()" :role="kind" />
        <span class="add-company__who">
          <strong>{{ name.trim() }}</strong>
          <small>{{ ROLE_TITLE[kind] }} · {{ email.trim().toLowerCase() }}<template v-if="normalizedTelegram"> · {{ normalizedTelegram }}</template></small>
        </span>
        <button type="button" class="add-company__back" @click="step = 'form'">Edit</button>
      </div>
      <OverlapReview :items="found" :warning="start === 'kyc' ? 'You can still add the company. Ask them about it in the KYC talk before you create the account.' : 'You can still create the account. Ask them about it, and check the wallets when they appear.'" />
      <p class="add-company__note">{{ start === 'kyc' ? 'The company starts in KYC without an account. Create the owner account from its card when the talk is done.' : 'The owner gets an email with a link to set a password. The company starts at Invited in the pipeline.' }}</p>
    </div>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { ROLE_TITLE, type AccountRole, type DeskAccount, type DeskProspect } from '@/desk'
import AccountAvatar from '@/components/admin/accounts/AccountAvatar.vue'
import { accountManagers, uniqueOverlaps } from '@/components/admin/accounts/accountFacts'
import OverlapReview from '@/components/admin/accounts/OverlapReview.vue'
import { draftOf, prospectAsAccount, type NewCompany } from '@/components/admin/pipeline/pipelineModel'
import { attempt, saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { useDeskStore } from '@/stores/desk'
import { useSessionStore } from '@/stores/session'

type Start = 'kyc' | 'account'

export type AddedCompany =
  | { kind: 'prospect', prospect: DeskProspect }
  | { kind: 'account', account: DeskAccount }

const STARTS: { value: Start, title: string, text: string, icon: string }[] = [
  { value: 'kyc', title: 'Start with KYC', text: 'A prospect without an account. Talk first, create the account later.', icon: 'mdi-account-search-outline' },
  { value: 'account', title: 'Create the owner account now', text: 'The owner gets the invitation right away.', icon: 'mdi-account-key-outline' },
]

const props = defineProps<{
  open: boolean
  role: AccountRole | 'all'
}>()

const emit = defineEmits<{
  close: []
  added: [result: AddedCompany]
}>()

const desk = useDeskStore()
const session = useSessionStore()
const step = ref<'form' | 'review'>('form')
const kind = ref<AccountRole>('partner')
const name = ref('')
const email = ref('')
const telegram = ref('')
const manager = ref<string | null>(null)
const note = ref('')
const start = ref<Start>('kyc')
const tried = ref(false)

const kindItems = [
  { title: ROLE_TITLE.partner, value: 'partner' },
  { title: ROLE_TITLE.buyer, value: 'buyer' },
]

const managerItems = computed(() => accountManagers(desk.world, ''))
const me = computed(() => session.payload?.user?.email ?? 'admin')
const confirmLabel = computed(() => (start.value === 'kyc' ? 'Add to KYC' : 'Create account'))

const normalizedTelegram = computed(() => {
  const value = telegram.value.trim().replace(/^https?:\/\/t\.me\//i, '').replace(/^@/, '')
  return value ? `@${value}` : ''
})

const nameError = computed(() => {
  const value = name.value.trim().toLowerCase()
  if (value.length < 2) return 'Enter the company name'
  const taken = desk.accounts.some((account) => account.name.toLowerCase() === value) || desk.world.prospects.some((item) => item.name.toLowerCase() === value)
  return taken ? 'A company with this name already exists' : ''
})

const emailError = computed(() => {
  const value = email.value.trim().toLowerCase()
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return 'Enter a valid email'
  const taken = desk.accounts.find((account) => account.members.some((member) => member.email.toLowerCase() === value))
  if (taken) return `This email already belongs to ${taken.name}`
  const prospect = desk.world.prospects.find((item) => item.contact.toLowerCase() === value)
  return prospect ? `This email is already in KYC as ${prospect.name}` : ''
})

function input(): NewCompany {
  return { role: kind.value, name: name.value.trim(), contact: email.value.trim().toLowerCase(), telegram: normalizedTelegram.value, manager: manager.value ?? '', note: note.value.trim() }
}

const found = computed(() => {
  if (step.value !== 'review') return []
  return uniqueOverlaps(desk.world, prospectAsAccount(draftOf(input(), Date.now()), Date.now()))
})

watch(() => props.open, (value) => {
  if (!value) return
  step.value = 'form'
  kind.value = props.role === 'buyer' ? 'buyer' : 'partner'
  name.value = ''
  email.value = ''
  telegram.value = ''
  manager.value = desk.world.managers.some((item) => item.email === me.value) ? me.value : desk.world.managers[0]?.email ?? null
  note.value = ''
  start.value = 'kyc'
  tried.value = false
})

async function submit(): Promise<void> {
  if (step.value === 'form') {
    tried.value = true
    if (nameError.value || emailError.value) return
    step.value = 'review'
    return
  }
  const { role, name: company, contact, telegram: contactTelegram, manager: owner, note: text } = input()
  let id = ''
  const done = await attempt(async () => {
    id = await desk.addCompany({ role, name: company, email: contact, telegram: contactTelegram, manager: owner, note: text, start: start.value })
  }, 'The company is not added')
  if (!done) return
  const account = desk.account(id)
  const prospect = desk.prospect(id)
  if (account) emit('added', { kind: 'account', account })
  else if (prospect) emit('added', { kind: 'prospect', prospect })
  else emit('close')
}
</script>

<style scoped>
.add-company__review {
  display: flex;
  flex-direction: column;
  gap: 14px;
  max-width: 100%;
  min-width: 0;
}

.add-company__starts {
  display: grid;
  gap: 8px;
}

.add-company__start {
  align-items: flex-start;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  color: var(--lm-foreground);
  cursor: pointer;
  display: flex;
  font: inherit;
  gap: 10px;
  padding: 10px 12px;
  text-align: left;
}

.add-company__start[data-on='true'] {
  background: #f8f7ff;
  border-color: var(--lm-primary);
  box-shadow: 0 0 0 1px var(--lm-primary);
}

.add-company__start span {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.add-company__start strong {
  font-size: 14px;
}

.add-company__start small {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.4;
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

.add-company__note {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: 0;
}
</style>
