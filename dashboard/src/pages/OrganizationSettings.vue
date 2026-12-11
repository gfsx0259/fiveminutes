<template>
  <div class="settings">
    <div class="page-head">
      <div>
        <h1>Settings</h1>
        <p>Zones, markups and rotation grouping for the marketplace — in one place.</p>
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

    <UiTableCard title="Markups" class="settings__card">
      <template #actions>
        <span class="settings__card-status" :data-tone="markupStatus.tone">{{ markupStatus.text }}</span>
      </template>
      <p class="settings__hint">
        The platform keeps this percent of the catalog price on each lead. The partner pays the catalog price, the affiliate gets the catalog price minus the fee.
      </p>
      <div class="settings__markup">
        <UiField label="Platform fee, %" class="settings__field">
          <UiInput v-model="markupPercent" type="number" min="0" max="100" placeholder="10" />
        </UiField>
        <p class="settings__markup-note">
          Example: catalog $1.00 → the partner pays $1.00, the affiliate gets ${{ markupExample }}, the platform keeps ${{ feeExample }}.
        </p>
      </div>
      <p v-if="markupError" class="settings__error">{{ markupError }}</p>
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
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { api } from '@/api'
import ShelfAgePolicyPanel from '@/components/ShelfAgePolicyPanel.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { showErrorToast } from '@/composables/useToast'
import { rotationAxisLabel, rotationAxisOnLead, rotationAxisOptions } from '@/rotation'
import { useMarketStore, type ShelfAgePolicy } from '@/stores/market'
import { useSessionStore } from '@/stores/session'

type SaveTone = 'idle' | 'pending' | 'saving' | 'saved' | 'error'

const DEBOUNCE_MS = 650

const session = useSessionStore()
const market = useMarketStore()

const ready = ref(false)
const loading = ref(true)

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
const feeExample = computed(() => {
  const fee = Number(markupPercent.value)
  return Number.isFinite(fee) ? (fee / 100).toFixed(2) : '0.10'
})
const markupExample = computed(() => {
  const fee = Number(markupPercent.value)
  if (!Number.isFinite(fee)) {
    return '1.00'
  }
  return (1 * (100 - fee) / 100).toFixed(2)
})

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
  await Promise.all([loadShelfPolicy(), loadGrouping()])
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

.settings__markup {
  align-items: flex-end;
  display: flex;
  flex-wrap: wrap;
  gap: 12px 18px;
}

.settings__field {
  flex: 0 0 auto;
  min-width: 11rem;
  width: 11rem;
}

.settings__markup-note {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0 0 6px;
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

@media (max-width: 800px) {
  .settings__grouping {
    grid-template-columns: 1fr;
  }
}
</style>
