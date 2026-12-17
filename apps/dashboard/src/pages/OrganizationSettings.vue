<template>
  <div class="settings">
    <div class="page-head">
      <div>
        <h1>Settings</h1>
        <p>Fees, lead rules, zones and rotation grouping for the marketplace — in one place.</p>
      </div>
    </div>

    <StatGrid :count="4" :min="150" class="settings__figures">
      <StatCard
        icon="mdi-chart-timeline-variant"
        label="Shelf zones"
        :value="loading ? '—' : String(zoneCount)"
        :note="`Live ends at ${boundaryLiveEnd}m`"
        tone="info"
        :loading="loading"
      />
      <StatCard
        icon="mdi-percent-outline"
        label="Platform fee"
        :value="loading ? '—' : `${markupDisplay}%`"
        note="withheld on sold leads"
        tone="primary"
        :loading="loading"
      />
      <StatCard
        icon="mdi-file-tree-outline"
        label="Grouping"
        :value="loading ? '—' : String(draft.length)"
        :note="draft.map((axis) => rotationAxisLabel(axis)).join(' → ') || 'no axes'"
        tone="success"
        :loading="loading"
      />
      <StatCard
        icon="mdi-timer-sand"
        label="Live window"
        :value="loading ? '—' : `${boundaryLiveEnd}m`"
        note="day orders only"
        tone="warning"
        :loading="loading"
      />
    </StatGrid>

    <div class="settings__bar">
      <p>Changes save automatically. Live leads stay off the shelf for day orders.</p>
      <span class="settings__sync" :data-tone="globalStatusTone">{{ globalStatus }}</span>
    </div>

    <UiTableCard title="Platform fee and discounts" class="settings__card">
      <template #actions>
        <span class="settings__card-status" :data-tone="markupStatus.tone">{{ markupStatus.text }}</span>
      </template>
      <p class="settings__hint">
        A company uses the global fee and discount unless it has its own.
      </p>
      <nav class="settings__tabs" role="tablist" aria-label="Platform fee and discounts">
        <button type="button" role="tab" :aria-selected="feeTab === 'global'" :class="{ 'settings__tab--on': feeTab === 'global' }" @click="feeTab = 'global'">
          Global
        </button>
        <button type="button" role="tab" :aria-selected="feeTab === 'individual'" :class="{ 'settings__tab--on': feeTab === 'individual' }" @click="feeTab = 'individual'">
          Individual
          <em>{{ overrideCount }}</em>
        </button>
      </nav>
      <div v-show="feeTab === 'global'" class="settings__defaults-grid">
        <div class="settings__default-fee">
          <UiField label="Affiliate fee" class="settings__field">
            <UiInput v-model="markupPercent" type="number" min="0" max="100" placeholder="10" />
          </UiField>
          <small>An affiliate pays the commission from the partner's effective price.</small>
        </div>
        <div class="settings__default-discount">
          <p class="settings__rate-label">Partner discount</p>
          <strong>0%</strong>
          <small>A partner pays the catalog price unless the company has its own discount.</small>
        </div>
      </div>
      <p v-if="markupError" class="settings__error">{{ markupError }}</p>
      <section v-show="feeTab === 'individual'" class="settings__individuals">
        <div class="settings__individuals-grid">
          <div>
            <p class="settings__rate-label">Affiliate fee</p>
            <p v-if="!feeCompanies.length" class="settings__empty">Every affiliate uses the base fee.</p>
            <ul v-else>
              <li v-for="item in feeCompanies" :key="item.id">
                <AccountCell :account-id="item.id" :name="item.name" icon="mdi-account-outline" inplace @open="openCompany(item.id, 'settings')" />
                <span>{{ item.markupPercent }}%</span>
              </li>
            </ul>
          </div>
          <div>
            <p class="settings__rate-label">Partner discount</p>
            <p v-if="!discountCompanies.length" class="settings__empty">Every partner uses the base discount.</p>
            <ul v-else>
              <li v-for="item in discountCompanies" :key="item.id">
                <AccountCell :account-id="item.id" :name="item.name" icon="mdi-domain" inplace @open="openCompany(item.id, 'settings')" />
                <span>{{ item.discountPercent }}%</span>
              </li>
            </ul>
          </div>
        </div>
      </section>
    </UiTableCard>

    <UiTableCard title="Lead rules" class="settings__card">
      <p class="settings__hint">
        Checks of a new lead before it is accepted. An affiliate follows the base rules unless the company has its own.
      </p>
      <nav class="settings__tabs" role="tablist" aria-label="Lead rules">
        <button type="button" role="tab" :aria-selected="ruleTab === 'base'" :class="{ 'settings__tab--on': ruleTab === 'base' }" @click="ruleTab = 'base'">
          Base
        </button>
        <button type="button" role="tab" :aria-selected="ruleTab === 'individual'" :class="{ 'settings__tab--on': ruleTab === 'individual' }" @click="ruleTab = 'individual'">
          Individual
          <em>{{ ruleCompanies.length }}</em>
        </button>
      </nav>
      <LeadRuleList v-if="ruleTab === 'base'" :rows="leadRules.baseRows()" @change="leadRules.setBase" />
      <section v-else class="settings__individuals">
        <p v-if="!ruleCompanies.length" class="settings__empty">Every affiliate follows the base rules. To change them for one affiliate, open its card in <RouterLink to="/companies?type=affiliate">Companies</RouterLink>, tab Rules.</p>
        <ul v-else>
          <li v-for="item in ruleCompanies" :key="item.id">
            <AccountCell :account-id="item.id" :name="item.name" icon="mdi-account-outline" inplace @open="openCompany(item.id, 'rules')" />
            <span :title="item.summary">{{ item.count }} own</span>
          </li>
        </ul>
      </section>
    </UiTableCard>

    <UiTableCard title="Zones" class="settings__card">
      <template #actions>
        <span class="settings__card-status" :data-tone="shelfStatus.tone">{{ shelfStatus.text }}</span>
      </template>
      <p class="settings__hint">
        Leads on the shelf are priced by age. Live (0–{{ boundaryLiveEnd }}m) is reserved for day orders only; older zones get stock discounts.
      </p>
      <ShelfAgePolicyPanel
        :policy="shelfDraft"
        :loading="shelfPolicyLoading"
        @update:policy="onShelfDraft"
      />
      <p v-if="shelfPolicyError" class="settings__error">{{ shelfPolicyError }}</p>
    </UiTableCard>

    <UiTableCard title="Grouping" class="settings__card">
      <template #actions>
        <span class="settings__card-status" :data-tone="groupingStatus.tone">{{ groupingStatus.text }}</span>
      </template>
      <p class="settings__hint">
        Folders follow this order. A lead matches the folder of each field it carries. Payment model is not on the lead, so those folders are tried from the top: CPL, then CPA.
      </p>
      <div class="settings__grouping">
        <div class="settings__grouping-main">
          <span class="settings__grouping-label">Active order</span>
          <ol class="settings__axes">
            <li v-for="(axis, index) in draft" :key="axis" class="settings__axis">
              <span class="settings__axis-step">{{ index + 1 }}</span>
              <span class="settings__axis-copy">
                <strong>{{ rotationAxisLabel(axis) }}</strong>
                <small v-if="!rotationAxisOnLead(axis)">Not on the lead · CPL, then CPA</small>
              </span>
              <span class="settings__axis-actions">
                <button type="button" :disabled="index === 0" aria-label="Move up" @click="move(index, -1)">
                  <v-icon icon="mdi-chevron-up" size="16" />
                </button>
                <button type="button" :disabled="index === draft.length - 1" aria-label="Move down" @click="move(index, 1)">
                  <v-icon icon="mdi-chevron-down" size="16" />
                </button>
                <button type="button" :disabled="draft.length < 2" aria-label="Remove" @click="remove(index)">
                  <v-icon icon="mdi-close" size="16" />
                </button>
              </span>
            </li>
          </ol>
        </div>
        <aside class="settings__grouping-side">
          <span class="settings__grouping-label">Add to grouping</span>
          <div class="settings__grouping-panel">
            <p class="settings__grouping-side-hint">
              Extra lead fields you can fold into the tree.
            </p>
            <div v-if="unused.length" class="settings__add">
              <UiButton
                v-for="axis in unused"
                :key="axis.value"
                variant="outline"
                icon="mdi-plus"
                @click="add(axis.value)"
              >
                {{ axis.title }}
              </UiButton>
            </div>
            <p v-else class="settings__grouping-empty">Every field is already in the order.</p>
          </div>
        </aside>
      </div>
      <p v-if="groupingError" class="settings__error">{{ groupingError }}</p>
    </UiTableCard>

    <AccountSheet
      v-model:tab="sheetTab"
      :account="sheetAccount"
      :period="period"
      @close="closeCompany"
      @action="run"
      @member="runMember"
    />

    <AdjustBalanceDialog :account="adjusting" @close="adjusting = null" />

    <ReasonDialog
      :open="blocking !== null"
      :title="blocking ? `Block ${blocking.name}?` : ''"
      :hint="blocking?.email ?? ''"
      icon="mdi-cancel"
      :points="blockPoints"
      submit-label="Block account"
      submit-icon="mdi-cancel"
      :placeholder="blocking?.role === 'buyer' ? 'Sends bot traffic: 40% of leads with fake phones' : 'Chargebacks on two top-ups, waiting for the partner to explain'"
      @close="blocking = null"
      @submit="blocking && block(blocking, $event)"
    />

    <ReasonDialog
      :open="resetting !== null"
      title="Reset two-factor sign-in?"
      :hint="resetting?.member.email ?? ''"
      icon="mdi-shield-refresh-outline"
      :points="resetting ? [`Their authenticator app stops working for ${resetting.account.name} at once.`, 'At the next sign-in they enter the password and set up a new code.'] : []"
      tone="info"
      submit-label="Reset two-factor"
      reason-label="How did you confirm it is them?"
      placeholder="Video call with the owner, phone was lost"
      @close="resetting = null"
      @submit="resetting && resetTwoFactor(resetting.account, resetting.member, $event)"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { api } from '@/api'
import AccountCell from '@/components/AccountCell.vue'
import AccountSheet from '@/components/admin/accounts/AccountSheet.vue'
import AdjustBalanceDialog from '@/components/admin/accounts/AdjustBalanceDialog.vue'
import ReasonDialog from '@/components/admin/accounts/ReasonDialog.vue'
import { type SheetTab } from '@/components/admin/accounts/accountFacts'
import { useAccountActions } from '@/components/admin/accounts/useAccountActions'
import { useNow } from '@/components/admin/accounts/useNow'
import LeadRuleList from '@/components/admin/leadRules/LeadRuleList.vue'
import ShelfAgePolicyPanel from '@/components/ShelfAgePolicyPanel.vue'
import { usePeriodChoice } from '@/composables/usePeriod'
import { dollars } from '@/money'
import { choicePeriodOf } from '@/purchases'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { showErrorToast } from '@/composables/useToast'
import { rotationAxisLabel, rotationAxisOnLead, rotationAxisOptions } from '@/rotation'
import { useMarketStore, type ShelfAgePolicy } from '@/stores/market'
import { useDeskStore } from '@/stores/desk'
import { useLeadRulesStore } from '@/stores/leadRules'
import { useSessionStore } from '@/stores/session'

type SaveTone = 'idle' | 'pending' | 'saving' | 'saved' | 'error'

const DEBOUNCE_MS = 650

const session = useSessionStore()
const market = useMarketStore()
const desk = useDeskStore()
const leadRules = useLeadRulesStore()
const now = useNow()
const choice = usePeriodChoice()
const period = computed(() => choicePeriodOf(choice.value, now.value))

const sheetId = ref<string | null>(null)
const sheetTab = ref<SheetTab>('settings')
const sheetAccount = computed(() => desk.account(sheetId.value))

function openCompany(id: string, tab: SheetTab = 'overview'): void {
  sheetTab.value = tab
  sheetId.value = id
}

function closeCompany(): void {
  sheetId.value = null
}

const { adjusting, blocking, resetting, run, runMember, block, resetTwoFactor } = useAccountActions(openCompany)

const blockPoints = computed(() => {
  const account = blocking.value
  if (!account) return []
  const balance = dollars(account.balanceCents / 100)
  return account.role === 'partner'
    ? ['Nobody on the team can sign in until you unblock.', 'Open orders stop and no new leads are delivered.', `The balance of ${balance} stays as it is.`]
    : ['Nobody on the team can sign in until you unblock.', 'The API rejects their leads at once.', `Earnings of ${balance} stay on the balance, withdrawals wait.`]
})

const ready = ref(false)
const loading = ref(true)

const feeTab = ref<'global' | 'individual'>('global')
const markupPercent = ref('10')
const markupBusy = ref(false)
const markupError = ref('')
const markupStatus = ref<{ text: string; tone: SaveTone }>({ text: '', tone: 'idle' })
const savedMarkup = ref('10')
let markupTimer: ReturnType<typeof setTimeout> | undefined

const shelfPolicyLoading = ref(false)
const shelfPolicyBusy = ref(false)
const shelfPolicyError = ref('')
const shelfStatus = ref<{ text: string; tone: SaveTone }>({ text: '', tone: 'idle' })
const shelfDraft = ref<ShelfAgePolicy | null>(null)
const savedShelfJson = ref('')
let shelfTimer: ReturnType<typeof setTimeout> | undefined

const draft = ref<string[]>(['vertical', 'country', 'payment_model'])
const saved = ref<string[]>(['vertical', 'country', 'payment_model'])
const groupingBusy = ref(false)
const groupingError = ref('')
const groupingStatus = ref<{ text: string; tone: SaveTone }>({ text: '', tone: 'idle' })
let groupingTimer: ReturnType<typeof setTimeout> | undefined

const unused = computed(() => rotationAxisOptions.filter((axis) => !draft.value.includes(axis.value)))
const boundaryLiveEnd = computed(() => {
  const live = shelfDraft.value?.zones.find((zone) => zone.id === 'live')
  return live?.endMinutes ?? 30
})
const zoneCount = computed(() => shelfDraft.value?.zones.length ?? 0)
const markupDisplay = computed(() => {
  const n = Number(markupPercent.value)
  return Number.isFinite(n) ? String(n) : '—'
})
const byName = (left: { name: string }, right: { name: string }) => left.name.localeCompare(right.name)
const feeCompanies = computed(() => desk.accounts
  .filter((account) => account.role === 'buyer' && account.markupPercent != null)
  .sort(byName))
const discountCompanies = computed(() => desk.accounts
  .filter((account) => account.role === 'partner' && (account.discountPercent ?? 0) > 0)
  .sort(byName))
const ruleTab = ref<'base' | 'individual'>('base')
const ruleCompanies = computed(() => desk.accounts
  .filter((account) => account.role === 'buyer')
  .map((account) => ({ id: account.id, name: account.name, own: leadRules.ownChecks(account.id) }))
  .filter((item) => item.own.length > 0)
  .map(({ id, name, own }) => ({ id, name, count: own.length, summary: own.map((check) => `${check.title} — ${check.on ? 'on' : 'off'}`).join('\n') }))
  .sort(byName))
const overrideCount = computed(() => feeCompanies.value.length + discountCompanies.value.length)

const globalStatus = computed(() => {
  const tones = [shelfStatus.value.tone, markupStatus.value.tone, groupingStatus.value.tone]
  if (tones.includes('saving') || tones.includes('pending')) return 'Saving…'
  if (tones.includes('error')) return 'Fix the error to continue saving'
  if (tones.includes('saved')) return 'All changes saved'
  return 'Up to date'
})

const globalStatusTone = computed<SaveTone>(() => {
  const tones = [shelfStatus.value.tone, markupStatus.value.tone, groupingStatus.value.tone]
  if (tones.includes('error')) return 'error'
  if (tones.includes('saving') || tones.includes('pending')) return 'saving'
  if (tones.includes('saved')) return 'saved'
  return 'idle'
})

function policyJson(policy: ShelfAgePolicy | null): string {
  return JSON.stringify(policy ?? null)
}

function onShelfDraft(policy: ShelfAgePolicy): void {
  shelfDraft.value = policy
}

function defaultShelfPolicy(): ShelfAgePolicy {
  return {
    horizonMinutes: 2880,
    zones: [
      { id: 'live', label: 'Live', startMinutes: 0, endMinutes: 30, discountPercent: 0, sellableOnShelf: false },
      { id: 'fresh', label: 'Fresh', startMinutes: 30, endMinutes: 120, discountPercent: 10, sellableOnShelf: true },
      { id: 'good', label: 'Aged', startMinutes: 120, endMinutes: 360, discountPercent: 30, sellableOnShelf: true },
      { id: 'expired', label: 'Expired', startMinutes: 360, endMinutes: null, discountPercent: 70, sellableOnShelf: true },
    ],
  }
}

function clearTimer(timer: ReturnType<typeof setTimeout> | undefined): void {
  if (timer !== undefined) {
    clearTimeout(timer)
  }
}

function scheduleShelfSave(): void {
  if (!ready.value) return
  const next = policyJson(shelfDraft.value)
  if (next === savedShelfJson.value) return
  shelfStatus.value = { text: 'Pending…', tone: 'pending' }
  clearTimer(shelfTimer)
  shelfTimer = setTimeout(() => {
    void saveShelfPolicy()
  }, DEBOUNCE_MS)
}

function scheduleMarkupSave(): void {
  if (!ready.value) return
  if (markupPercent.value === savedMarkup.value) return
  markupStatus.value = { text: 'Pending…', tone: 'pending' }
  clearTimer(markupTimer)
  markupTimer = setTimeout(() => {
    void saveMarkup()
  }, DEBOUNCE_MS)
}

function scheduleGroupingSave(): void {
  if (!ready.value) return
  if (draft.value.join('\0') === saved.value.join('\0')) return
  groupingStatus.value = { text: 'Pending…', tone: 'pending' }
  clearTimer(groupingTimer)
  groupingTimer = setTimeout(() => {
    void saveGrouping()
  }, DEBOUNCE_MS)
}

async function loadShelfPolicy(): Promise<void> {
  shelfPolicyLoading.value = true
  shelfPolicyError.value = ''
  try {
    const response = await api('/organization/shelf-age-policy')
    if (!response.ok) {
      shelfPolicyError.value = `Could not load shelf policy: ${response.status}`
      return
    }
    const body = await response.json() as { shelfAgePolicy?: ShelfAgePolicy }
    if (body.shelfAgePolicy) {
      shelfDraft.value = body.shelfAgePolicy
      savedShelfJson.value = policyJson(body.shelfAgePolicy)
    }
  } catch {
    shelfPolicyError.value = 'Could not load shelf policy'
  } finally {
    shelfPolicyLoading.value = false
  }
}

async function saveShelfPolicy(): Promise<void> {
  const next = policyJson(shelfDraft.value)
  if (next === savedShelfJson.value) {
    shelfStatus.value = { text: 'Saved', tone: 'saved' }
    return
  }
  shelfPolicyBusy.value = true
  shelfPolicyError.value = ''
  shelfStatus.value = { text: 'Saving…', tone: 'saving' }
  try {
    const shelf_age_policy = shelfDraft.value ?? defaultShelfPolicy()
    const response = await api('/organization/shelf-age-policy', {
      method: 'PATCH',
      body: JSON.stringify({ shelf_age_policy }),
    })
    if (!response.ok) {
      const body = await response.json().catch(() => ({})) as { error?: string }
      shelfPolicyError.value = body.error ?? `Save failed: ${response.status}`
      shelfStatus.value = { text: 'Error', tone: 'error' }
      showErrorToast(shelfPolicyError.value)
      return
    }
    const body = await response.json() as { shelfAgePolicy?: ShelfAgePolicy }
    if (body.shelfAgePolicy) {
      shelfDraft.value = body.shelfAgePolicy
      market.shelfAgePolicy = body.shelfAgePolicy
      savedShelfJson.value = policyJson(body.shelfAgePolicy)
    } else {
      savedShelfJson.value = policyJson(shelfDraft.value)
    }
    if (session.payload?.user?.organization) {
      session.payload.user.organization.shelfAgePolicy = body.shelfAgePolicy ?? shelfDraft.value ?? defaultShelfPolicy()
    }
    shelfStatus.value = { text: 'Saved', tone: 'saved' }
  } catch {
    shelfPolicyError.value = 'Save failed'
    shelfStatus.value = { text: 'Error', tone: 'error' }
    showErrorToast('Could not save shelf zones')
  } finally {
    shelfPolicyBusy.value = false
  }
}

async function saveMarkup(): Promise<void> {
  if (markupPercent.value === savedMarkup.value) {
    markupStatus.value = { text: 'Saved', tone: 'saved' }
    return
  }
  const value = Number(markupPercent.value)
  if (!Number.isFinite(value) || value < 0 || value > 100) {
    markupError.value = 'Enter a fee between 0 and 100'
    markupStatus.value = { text: 'Error', tone: 'error' }
    return
  }
  markupBusy.value = true
  markupError.value = ''
  markupStatus.value = { text: 'Saving…', tone: 'saving' }
  try {
    const response = await api('/organization/markup', {
      method: 'POST',
      body: JSON.stringify({ markup_percent: value }),
    })
    if (!response.ok) {
      const body = await response.json().catch(() => ({})) as { error?: string }
      markupError.value = body.error ?? `Could not save: ${response.status}`
      markupStatus.value = { text: 'Error', tone: 'error' }
      showErrorToast(markupError.value)
      return
    }
    const body = await response.json() as { markupPercent?: number }
    if (body.markupPercent != null) {
      markupPercent.value = String(body.markupPercent)
      savedMarkup.value = String(body.markupPercent)
      if (session.payload?.user?.organization) {
        session.payload.user.organization.markupPercent = body.markupPercent
      }
    } else {
      savedMarkup.value = markupPercent.value
    }
    markupStatus.value = { text: 'Saved', tone: 'saved' }
  } catch {
    markupError.value = 'Could not save'
    markupStatus.value = { text: 'Error', tone: 'error' }
    showErrorToast('Could not save the platform fee')
  } finally {
    markupBusy.value = false
  }
}

function move(index: number, delta: number): void {
  const target = index + delta
  if (target < 0 || target >= draft.value.length) {
    return
  }
  const next = draft.value.slice()
  const [item] = next.splice(index, 1)
  if (item === undefined) {
    return
  }
  next.splice(target, 0, item)
  draft.value = next
}

function remove(index: number): void {
  if (draft.value.length < 2) {
    return
  }
  draft.value = draft.value.filter((_, item) => item !== index)
}

function add(axis: string): void {
  if (draft.value.includes(axis)) {
    return
  }
  draft.value = [...draft.value, axis]
}

async function loadGrouping(): Promise<void> {
  groupingError.value = ''
  try {
    const response = await api('/organization/rotation')
    const body = await response.json() as { error?: string; axes?: string[] }
    if (!response.ok) {
      groupingError.value = body.error ?? 'Could not load grouping'
      return
    }
    if (body.axes?.length) {
      saved.value = body.axes.slice()
      draft.value = body.axes.slice()
    }
  } catch {
    groupingError.value = 'Could not load grouping'
  }
}

async function saveGrouping(): Promise<void> {
  if (draft.value.join('\0') === saved.value.join('\0')) {
    groupingStatus.value = { text: 'Saved', tone: 'saved' }
    return
  }
  groupingBusy.value = true
  groupingError.value = ''
  groupingStatus.value = { text: 'Saving…', tone: 'saving' }
  try {
    const response = await api('/organization/rotation', {
      method: 'POST',
      body: JSON.stringify({ axes: draft.value }),
    })
    const body = await response.json() as { error?: string; axes?: string[] }
    if (!response.ok) {
      groupingError.value = body.error ?? 'Could not save grouping'
      groupingStatus.value = { text: 'Error', tone: 'error' }
      showErrorToast(groupingError.value)
      return
    }
    if (body.axes?.length) {
      saved.value = body.axes.slice()
      draft.value = body.axes.slice()
    } else {
      saved.value = draft.value.slice()
    }
    groupingStatus.value = { text: 'Saved', tone: 'saved' }
  } catch {
    groupingError.value = 'Could not save grouping'
    groupingStatus.value = { text: 'Error', tone: 'error' }
    showErrorToast('Could not save grouping')
  } finally {
    groupingBusy.value = false
  }
}

watch(
  () => session.payload?.user?.organization?.markupPercent,
  (value) => {
    if (value == null || ready.value) {
      return
    }
    markupPercent.value = String(value)
    savedMarkup.value = String(value)
  },
  { immediate: true },
)

watch(shelfDraft, () => {
  scheduleShelfSave()
}, { deep: true })

watch(markupPercent, () => {
  scheduleMarkupSave()
})

watch(draft, () => {
  scheduleGroupingSave()
}, { deep: true })

onMounted(async () => {
  loading.value = true
  const fromSession = session.payload?.user?.organization?.shelfAgePolicy as ShelfAgePolicy | undefined
  shelfDraft.value = fromSession?.zones?.length ? fromSession : defaultShelfPolicy()
  savedShelfJson.value = policyJson(shelfDraft.value)
  await Promise.all([loadShelfPolicy(), loadGrouping(), desk.load().catch(() => undefined)])
  savedShelfJson.value = policyJson(shelfDraft.value)
  savedMarkup.value = markupPercent.value
  ready.value = true
  loading.value = false
})

onUnmounted(() => {
  clearTimer(shelfTimer)
  clearTimer(markupTimer)
  clearTimer(groupingTimer)
})
</script>

<style scoped>
.settings__figures {
  margin-bottom: 16px;
}

.settings__bar {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 16px;
  justify-content: space-between;
  margin-bottom: 14px;
}

.settings__bar p {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.settings__sync {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 650;
}

.settings__sync[data-tone='saving'],
.settings__sync[data-tone='pending'] {
  color: var(--lm-primary-deep);
}

.settings__sync[data-tone='saved'] {
  color: var(--success-strong, #1f8a4c);
}

.settings__sync[data-tone='error'] {
  color: rgb(var(--v-theme-error));
}

.settings__card {
  margin-bottom: 16px;
}

.settings__card-status {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 650;
  min-height: 1em;
}

.settings__card-status[data-tone='saving'],
.settings__card-status[data-tone='pending'] {
  color: var(--lm-primary-deep);
}

.settings__card-status[data-tone='saved'] {
  color: var(--success-strong, #1f8a4c);
}

.settings__card-status[data-tone='error'] {
  color: rgb(var(--v-theme-error));
}

.settings__hint {
  color: var(--lm-muted);
  font-size: 13px;
  line-height: 1.4;
  margin: 0 0 16px;
}

.settings__tabs {
  display: flex;
  gap: 6px;
  margin: 0 0 16px;
  padding: 0 0 6px;
}

.settings__tabs button {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  gap: 8px;
  height: 38px;
  padding: 0 18px;
  position: relative;
}

.settings__tabs button:hover {
  color: var(--lm-foreground);
}

.settings__tabs button.settings__tab--on {
  background: #e8e8ed;
  color: var(--lm-foreground);
}

.settings__tabs button.settings__tab--on::after {
  background: var(--lm-foreground);
  border-radius: 2px;
  bottom: -6px;
  content: '';
  height: 2px;
  left: 50%;
  position: absolute;
  transform: translateX(-50%);
  width: 22px;
}

.settings__tabs em {
  align-items: center;
  background: var(--lm-foreground);
  border-radius: 999px;
  color: #fff;
  display: inline-flex;
  font-size: 11px;
  font-style: normal;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  justify-content: center;
  letter-spacing: 0;
  line-height: 1;
  min-width: 18px;
  padding: 3px 6px;
}

.settings__defaults-grid {
  display: grid;
  gap: 16px 32px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.settings__individuals-grid {
  display: grid;
  gap: 18px;
  grid-template-columns: 1fr;
}

.settings__default-fee,
.settings__default-discount {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  padding-top: 2px;
}

.settings__rate-label,
.settings__default-fee :deep(.ui-field__label) {
  color: var(--lm-muted);
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0;
  line-height: 1.3;
}

.settings__rate-label {
  margin: 0 0 8px;
}

.settings__default-fee :deep(.ui-field__label) {
  margin: 0;
}

.settings__default-discount strong {
  font-size: 22px;
  font-variant-numeric: tabular-nums;
  letter-spacing: -0.3px;
}

.settings__default-fee small,
.settings__default-discount small,
.settings__empty {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.4;
  margin: 0;
}

.settings__empty a {
  color: var(--lm-primary-deep);
  font-weight: 600;
}

.settings__individuals {
  margin-top: 0;
}

.settings__individuals ul {
  display: grid;
  gap: 8px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  list-style: none;
  margin: 0;
  padding: 0;
}

.settings__individuals li {
  align-items: center;
  background: #f4f4f6;
  border-radius: 10px;
  display: flex;
  font-size: 13.5px;
  gap: 10px;
  justify-content: space-between;
  padding: 7px 8px 7px 10px;
}

.settings__individuals li :deep(.account-cell) {
  min-width: 0;
}

.settings__individuals li span {
  background: #fff;
  border-radius: 999px;
  color: var(--lm-foreground);
  font-variant-numeric: tabular-nums;
  font-weight: 650;
  padding: 2px 8px;
}

.settings__field {
  max-width: 16rem;
}

.settings__error {
  color: rgb(var(--v-theme-error));
  font-size: 13px;
  margin: 12px 0 0;
}

.settings__grouping {
  align-items: stretch;
  display: grid;
  gap: 16px 24px;
  grid-template-columns: minmax(0, 1.4fr) minmax(220px, 0.8fr);
}

.settings__grouping-main,
.settings__grouping-side {
  min-width: 0;
}

.settings__grouping-main {
  display: flex;
  flex-direction: column;
}

.settings__grouping-main .settings__axes {
  flex: 1 1 auto;
}

.settings__grouping-side {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 0;
}

.settings__grouping-panel {
  background: #f7f6fc;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-height: 0;
  padding: 14px;
}

.settings__grouping-panel .settings__add {
  flex: 1 1 auto;
  justify-content: flex-start;
}

.settings__grouping-label {
  color: var(--lm-muted);
  display: block;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  margin-bottom: 10px;
  text-transform: uppercase;
}

.settings__grouping-side-hint {
  color: var(--lm-muted);
  font-size: 13px;
  line-height: 1.4;
  margin: 0 0 12px;
}

.settings__grouping-empty {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.settings__axes {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.settings__axis {
  align-items: center;
  background: #fafaff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  display: flex;
  gap: 12px;
  padding: 10px 12px;
}

.settings__axis-step {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: 0 0 auto;
  font-size: 11px;
  font-weight: 700;
  height: 22px;
  justify-content: center;
  width: 22px;
}

.settings__axis-copy {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.settings__axis-copy strong {
  font-size: 14px;
  font-weight: 700;
}

.settings__axis-copy small {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
  line-height: 1.35;
}

.settings__axis-actions {
  display: flex;
  gap: 4px;
}

.settings__axis-actions button {
  align-items: center;
  appearance: none;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: flex;
  height: 28px;
  justify-content: center;
  width: 28px;
}

.settings__axis-actions button:hover:not(:disabled) {
  background: var(--lm-lavender);
}

.settings__axis-actions button:disabled {
  cursor: default;
  opacity: 0.35;
}

.settings__add {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.settings__add :deep(.ui-btn) {
  justify-content: flex-start;
  width: 100%;
}

@media (max-width: 1100px) {
  .settings__individuals ul {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 800px) {
  .settings__grouping,
  .settings__defaults-grid {
    grid-template-columns: minmax(0, 1fr);
  }

  .settings__individuals ul {
    grid-template-columns: 1fr;
  }
}
</style>
