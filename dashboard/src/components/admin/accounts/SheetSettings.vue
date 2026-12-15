<template>
  <SheetAgreements :account="account" />

  <section class="sheet-settings__card">
    <header>
      <h3>{{ partner ? 'Partner discount' : 'Platform fee' }}</h3>
      <p v-if="partner">Taken off the catalog price of each lead this partner buys. The default is 0%.</p>
      <p v-else>Taken on every lead this affiliate sells, as a percent of what the partner pays. The example below assumes the partner has no discount.</p>
    </header>
    <div class="sheet-settings__choices" role="radiogroup" :aria-label="partner ? 'Partner discount' : 'Platform fee'">
      <label class="sheet-settings__choice" :class="{ 'is-on': mode === 'default' }">
        <input v-model="mode" type="radio" value="default">
        <span>
          <strong>Default · {{ partner ? '0' : defaultPercent }}%</strong>
          <small>{{ partner ? 'No personal discount' : 'Follows the organization setting' }}</small>
        </span>
      </label>
      <label class="sheet-settings__choice" :class="{ 'is-on': mode === 'custom' }">
        <input v-model="mode" type="radio" value="custom">
        <span>
          <strong>Custom</strong>
          <small>Only for this account</small>
        </span>
        <span class="sheet-settings__percent" @click="mode = 'custom'">
          <UiInput v-model="custom" inputmode="decimal" placeholder="8" :disabled="mode !== 'custom'" :aria-label="partner ? 'Custom discount in percent' : 'Custom fee in percent'" />
          <span>%</span>
        </span>
      </label>
    </div>
    <p v-if="feeError" class="sheet-settings__error" role="alert">{{ feeError }}</p>
    <div v-else class="sheet-settings__example">
      <v-icon icon="mdi-calculator-variant-outline" size="18" />
      <span v-if="partner">On a <b>{{ dollars(EXAMPLE / 100) }}</b> lead this partner pays <b>{{ dollars(partnerPays / 100) }}</b>.</span>
      <span v-else>On a <b>{{ dollars(EXAMPLE / 100) }}</b> lead with no partner discount the affiliate gets <b>{{ dollars(affiliateGets / 100) }}</b>, the platform keeps <b>{{ dollars(platformKeeps / 100) }}</b>.</span>
    </div>
    <div class="sheet-settings__foot">
      <span v-if="feeChanged" class="sheet-settings__pending">Was {{ currentLabel }}</span>
      <UiButton icon="mdi-content-save-outline" :disabled="!feeChanged || Boolean(feeError)" @click="saveFee">{{ partner ? 'Save discount' : 'Save fee' }}</UiButton>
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
  const stored = partner.value ? (props.account.discountPercent ?? null) : props.account.markupPercent
  const atDefault = partner.value ? stored == null || stored === 0 : stored === null
  mode.value = atDefault ? 'default' : 'custom'
  custom.value = atDefault ? '' : String(stored)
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
  if (custom.value.trim() === '') return partner.value ? 'Enter the discount in percent, for example 5' : 'Enter the fee in percent, for example 8'
  return parsed.value === null ? 'Use a number from 0 to 50 with at most one decimal' : ''
})

const chosen = computed((): number | null => (mode.value === 'default' ? null : parsed.value))

function cut(cents: number, percent: number): number {
  if (cents <= 0 || percent <= 0) return 0
  return Math.floor((cents * Math.round(percent * 100) + 5000) / 10000)
}

const partnerPays = computed(() => EXAMPLE - cut(EXAMPLE, partner.value ? (chosen.value ?? 0) : 0))
const feePercent = computed(() => chosen.value ?? defaultPercent.value)
const platformKeeps = computed(() => cut(partnerPays.value, feePercent.value))
const affiliateGets = computed(() => partnerPays.value - platformKeeps.value)

const storedPercent = computed(() => (partner.value ? (props.account.discountPercent ?? null) : props.account.markupPercent))
const feeChanged = computed(() => {
  if (feeError.value) return false
  if (partner.value) return (chosen.value ?? 0) !== (storedPercent.value ?? 0)
  return chosen.value !== storedPercent.value
})
const noteChanged = computed(() => note.value.trim() !== props.account.notes.trim())
const currentLabel = computed(() => {
  if (partner.value) return `${storedPercent.value ?? 0}%`
  return storedPercent.value === null ? `default ${defaultPercent.value}%` : `${storedPercent.value}%`
})

async function saveFee(): Promise<void> {
  const next = chosen.value
  if (partner.value) {
    const label = next == null || next === 0 ? '0%' : `${next}%`
    const yes = await confirmAction({
      title: `Set the discount of ${props.account.name} to ${label}?`,
      text: `It applies to leads bought from now on. Past leads keep the price already charged. On a ${dollars(EXAMPLE / 100)} lead this partner will pay ${dollars(partnerPays.value / 100)}.`,
      confirmLabel: 'Save discount',
    })
    if (!yes || !await attempt(() => desk.updateCompany(props.account.id, { discountPercent: next && next > 0 ? next : null }), 'The discount is not saved')) return
    showToast(`Discount of ${props.account.name} is ${label} now`)
    return
  }
  const label = next === null ? `the default ${defaultPercent.value}%` : `${next}%`
  const yes = await confirmAction({
    title: `Set the fee of ${props.account.name} to ${label}?`,
    text: `It applies to leads sold from now on, past leads keep their fee. The fee is a percent of what the partner pays. On a ${dollars(EXAMPLE / 100)} lead with no partner discount the affiliate will get ${dollars(affiliateGets.value / 100)}.`,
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
