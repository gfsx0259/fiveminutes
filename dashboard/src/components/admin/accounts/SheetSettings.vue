<template>
  <SheetAgreements :account="account" />

  <section class="sheet-settings__card">
    <header>
      <h3>Platform fee</h3>
      <p>{{ partner ? 'Taken on every lead this partner buys, unless the affiliate has a custom fee. The partner pays the catalog price, the fee comes out of the affiliate’s share.' : 'Taken on every lead this affiliate sells and goes before the partner’s custom fee. It comes out of their payout, partners still pay the catalog price.' }}</p>
    </header>
    <div class="sheet-settings__choices" role="radiogroup" aria-label="Platform fee">
      <label class="sheet-settings__choice" :class="{ 'is-on': mode === 'default' }">
        <input v-model="mode" type="radio" value="default">
        <span>
          <strong>Default · {{ defaultPercent }}%</strong>
          <small>Follows the organization setting</small>
        </span>
      </label>
      <label class="sheet-settings__choice" :class="{ 'is-on': mode === 'custom' }">
        <input v-model="mode" type="radio" value="custom">
        <span>
          <strong>Custom</strong>
          <small>Only for this account</small>
        </span>
        <span class="sheet-settings__percent" @click="mode = 'custom'">
          <UiInput v-model="custom" inputmode="decimal" placeholder="8" :disabled="mode !== 'custom'" aria-label="Custom fee in percent" />
          <span>%</span>
        </span>
      </label>
    </div>
    <p v-if="feeError" class="sheet-settings__error" role="alert">{{ feeError }}</p>
    <div v-else class="sheet-settings__example">
      <v-icon icon="mdi-calculator-variant-outline" size="18" />
      <span>On a <b>{{ dollars(EXAMPLE / 100) }}</b> lead the affiliate gets <b>{{ dollars(affiliateGets / 100) }}</b>, the platform keeps <b>{{ dollars(platformKeeps / 100) }}</b>.</span>
    </div>
    <div class="sheet-settings__foot">
      <span v-if="feeChanged" class="sheet-settings__pending">Was {{ currentLabel }}</span>
      <UiButton icon="mdi-content-save-outline" :disabled="!feeChanged || Boolean(feeError)" @click="saveFee">Save fee</UiButton>
    </div>
  </section>

  <section class="sheet-settings__card">
    <header>
      <h3>Internal note</h3>
      <p>Only admins see it. Partners and affiliates never do.</p>
    </header>
    <UiTextarea v-model="note" :rows="4" placeholder="Agreements, contacts, what to check before acting" />
    <div class="sheet-settings__foot">
      <span v-if="noteChanged" class="sheet-settings__pending">Not saved yet</span>
      <UiButton icon="mdi-content-save-outline" :disabled="!noteChanged" @click="saveNote">Save note</UiButton>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { DEFAULT_MARKUP, type DeskAccount } from '@/desk'
import UiButton from '@/components/ui/UiButton.vue'
import SheetAgreements from '@/components/admin/accounts/SheetAgreements.vue'
import { attempt } from '@/components/admin/attempt'
import UiInput from '@/components/ui/UiInput.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { dollars } from '@/money'
import { useDeskStore } from '@/stores/desk'
import { useSessionStore } from '@/stores/session'

const EXAMPLE = 5000

const props = defineProps<{
  account: DeskAccount
}>()

const desk = useDeskStore()
const session = useSessionStore()

const partner = computed(() => props.account.role === 'partner')
const defaultPercent = computed(() => session.payload?.user?.organization?.markupPercent ?? DEFAULT_MARKUP)

const mode = ref<'default' | 'custom'>('default')
const custom = ref('')
const note = ref('')

watch(() => props.account.id, () => {
  mode.value = props.account.markupPercent === null ? 'default' : 'custom'
  custom.value = props.account.markupPercent === null ? '' : String(props.account.markupPercent)
  note.value = props.account.notes
}, { immediate: true })

const parsed = computed((): number | null => {
  const text = custom.value.trim().replace(',', '.')
  if (!/^\d{1,2}(\.\d)?$/.test(text)) return null
  const value = Number(text)
  return value <= 50 ? value : null
})

const feeError = computed(() => {
  if (mode.value !== 'custom') return ''
  if (custom.value.trim() === '') return 'Enter the fee in percent, for example 8'
  return parsed.value === null ? 'Use a number from 0 to 50 with at most one decimal' : ''
})

const chosen = computed((): number | null => (mode.value === 'default' ? null : parsed.value))
const effective = computed(() => chosen.value ?? defaultPercent.value)
const platformKeeps = computed(() => Math.round((EXAMPLE * effective.value) / 100))
const affiliateGets = computed(() => EXAMPLE - platformKeeps.value)

const feeChanged = computed(() => !feeError.value && chosen.value !== props.account.markupPercent)
const noteChanged = computed(() => note.value.trim() !== props.account.notes.trim())
const currentLabel = computed(() => (props.account.markupPercent === null ? `default ${defaultPercent.value}%` : `${props.account.markupPercent}%`))

async function saveFee(): Promise<void> {
  const next = chosen.value
  const label = next === null ? `the default ${defaultPercent.value}%` : `${next}%`
  const yes = await confirmAction({
    title: `Set the fee of ${props.account.name} to ${label}?`,
    text: `It applies to leads ${partner.value ? 'bought' : 'sold'} from now on, past leads keep their fee. On a ${dollars(EXAMPLE / 100)} lead the affiliate will get ${dollars(affiliateGets.value / 100)}.`,
    confirmLabel: 'Save fee',
  })
  if (!yes || !await attempt(() => desk.updateCompany(props.account.id, { markupPercent: next }), 'The fee is not saved')) return
  showToast(`Fee of ${props.account.name} is ${label} now`)
}

async function saveNote(): Promise<void> {
  if (!await attempt(() => desk.updateCompany(props.account.id, { note: note.value.trim() }), 'The note is not saved')) return
  note.value = note.value.trim()
  showToast('Note saved')
}
</script>

<style scoped>
.sheet-settings__card {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px;
}

.sheet-settings__card h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.sheet-settings__card header p {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: 3px 0 0;
}

.sheet-settings__choices {
  display: grid;
  gap: 8px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.sheet-settings__choice {
  align-items: center;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  cursor: pointer;
  display: flex;
  gap: 10px;
  min-width: 0;
  padding: 10px 12px;
}

.sheet-settings__choice.is-on {
  background: #f8f7ff;
  border-color: var(--lm-primary);
}

.sheet-settings__choice input[type='radio'] {
  accent-color: var(--lm-primary);
  flex: 0 0 auto;
}

.sheet-settings__choice > span:not(.sheet-settings__percent) {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.sheet-settings__choice strong {
  font-size: 13.5px;
}

.sheet-settings__choice small {
  color: var(--lm-muted);
  font-size: 12px;
}

.sheet-settings__percent {
  align-items: center;
  color: var(--lm-muted);
  display: inline-flex;
  flex: 0 0 auto;
  font-weight: 600;
  gap: 4px;
}

.sheet-settings__percent :deep(.ui-input) {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  text-align: right;
  width: 64px;
}

.sheet-settings__example {
  align-items: flex-start;
  background: #f8f7ff;
  border-radius: 12px;
  color: var(--lm-foreground);
  display: flex;
  font-size: 13px;
  gap: 10px;
  line-height: 1.45;
  padding: 12px 14px;
}

.sheet-settings__example .v-icon {
  color: var(--lm-primary);
  flex: 0 0 auto;
}

.sheet-settings__error {
  color: #b82732;
  font-size: 12.5px;
  margin: 0;
}

.sheet-settings__foot {
  align-items: center;
  display: flex;
  gap: 12px;
  justify-content: flex-end;
}

.sheet-settings__pending {
  color: var(--yellow-strong);
  font-size: 12.5px;
  font-weight: 600;
}

@container (max-width: 520px) {
  .sheet-settings__choices {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
