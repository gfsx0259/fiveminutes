<template>
  <div>
    <div class="page-head">
      <div>
        <h1>Settings</h1>
        <p>Zones, markups and rotation grouping for the marketplace — in one place.</p>
      </div>
    </div>

    <section class="ui-filter-panel settings__panel">
      <h2 class="settings__title">Zones</h2>
      <p class="settings__hint">
        Leads on the shelf are priced by age. Live (0–{{ boundaryLiveEnd }}m) is reserved for day orders only; older zones get stock discounts.
      </p>
      <ShelfAgePolicyPanel
        :policy="shelfDraft"
        :loading="shelfPolicyLoading"
        @update:policy="onShelfDraft"
      />
      <div class="settings__row">
        <UiButton variant="outline" :loading="shelfPolicyBusy" @click="saveShelfPolicy">Save shelf policy</UiButton>
      </div>
      <p v-if="shelfPolicyError" class="settings__error">{{ shelfPolicyError }}</p>
    </section>

    <section class="ui-filter-panel settings__panel">
      <h2 class="settings__title">Markups</h2>
      <p class="settings__hint">
        Percent withheld from the buyer on each sold lead. Partners pay the order or stock catalog price.
      </p>
      <div class="settings__row">
        <UiField label="Buyer fee, %" class="settings__field">
          <UiInput v-model="markupPercent" type="number" min="0" max="100" placeholder="10" />
        </UiField>
        <UiButton variant="outline" :loading="markupBusy" @click="saveMarkup">Save</UiButton>
      </div>
      <p v-if="markupError" class="settings__error">{{ markupError }}</p>
    </section>

    <section class="ui-filter-panel settings__panel">
      <h2 class="settings__title">Verticals</h2>
      <p class="settings__hint">
        Folders follow this order. A lead matches the folder of each field it carries. Payment model is not on the lead, so those folders are tried from the top: CPL, then CPA.
      </p>
      <ol class="settings__axes">
        <li v-for="(axis, index) in draft" :key="axis">
          <span class="settings__axis-index">{{ index + 1 }}</span>
          <span class="settings__axis-copy">
            <span class="settings__axis-name">{{ rotationAxisLabel(axis) }}</span>
            <span v-if="!rotationAxisOnLead(axis)" class="settings__axis-note">Not on the lead. Order is automatic: CPL, then CPA.</span>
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
      <div v-if="unused.length" class="settings__add">
        <span>Add</span>
        <UiButton
          v-for="axis in unused"
          :key="axis.value"
          variant="outline"
          @click="add(axis.value)"
        >
          {{ axis.title }}
        </UiButton>
      </div>
      <div class="settings__row">
        <UiButton variant="outline" :loading="groupingBusy" :disabled="unchanged" @click="saveGrouping">Save grouping</UiButton>
      </div>
      <p v-if="groupingError" class="settings__error">{{ groupingError }}</p>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { api } from '@/api'
import ShelfAgePolicyPanel from '@/components/ShelfAgePolicyPanel.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import { rotationAxisLabel, rotationAxisOnLead, rotationAxisOptions } from '@/rotation'
import { useMarketStore, type ShelfAgePolicy } from '@/stores/market'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const market = useMarketStore()

const markupPercent = ref('10')
const markupBusy = ref(false)
const markupError = ref('')

const shelfPolicyLoading = ref(false)
const shelfPolicyBusy = ref(false)
const shelfPolicyError = ref('')
const shelfDraft = ref<ShelfAgePolicy | null>(null)

const draft = ref<string[]>(['vertical', 'country', 'payment_model'])
const saved = ref<string[]>(['vertical', 'country', 'payment_model'])
const groupingBusy = ref(false)
const groupingError = ref('')

const unused = computed(() => rotationAxisOptions.filter((axis) => !draft.value.includes(axis.value)))
const unchanged = computed(() => draft.value.join('\0') === saved.value.join('\0'))
const boundaryLiveEnd = computed(() => {
  const live = shelfDraft.value?.zones.find((zone) => zone.id === 'live')
  return live?.endMinutes ?? 30
})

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
    }
  } catch {
    shelfPolicyError.value = 'Could not load shelf policy'
  } finally {
    shelfPolicyLoading.value = false
  }
}

async function saveShelfPolicy(): Promise<void> {
  shelfPolicyBusy.value = true
  shelfPolicyError.value = ''
  try {
    const shelf_age_policy = shelfDraft.value ?? defaultShelfPolicy()
    const response = await api('/organization/shelf-age-policy', {
      method: 'PATCH',
      body: JSON.stringify({ shelf_age_policy }),
    })
    if (!response.ok) {
      const body = await response.json().catch(() => ({})) as { error?: string }
      shelfPolicyError.value = body.error ?? `Save failed: ${response.status}`
      return
    }
    const body = await response.json() as { shelfAgePolicy?: ShelfAgePolicy }
    if (body.shelfAgePolicy) {
      shelfDraft.value = body.shelfAgePolicy
      market.shelfAgePolicy = body.shelfAgePolicy
    }
    if (session.payload?.user?.organization) {
      session.payload.user.organization.shelfAgePolicy = body.shelfAgePolicy ?? shelfDraft.value ?? defaultShelfPolicy()
    }
  } catch {
    shelfPolicyError.value = 'Save failed'
  } finally {
    shelfPolicyBusy.value = false
  }
}

watch(
  () => session.payload?.user?.organization?.markupPercent,
  (value) => {
    if (value != null) {
      markupPercent.value = String(value)
    }
  },
  { immediate: true },
)

async function saveMarkup(): Promise<void> {
  markupBusy.value = true
  markupError.value = ''
  try {
    const response = await api('/organization/markup', {
      method: 'POST',
      body: JSON.stringify({ markup_percent: Number(markupPercent.value) }),
    })
    if (!response.ok) {
      const body = await response.json().catch(() => ({})) as { error?: string }
      markupError.value = body.error ?? `Could not save: ${response.status}`
      return
    }
    const body = await response.json() as { markupPercent?: number }
    if (session.payload?.user?.organization && body.markupPercent != null) {
      session.payload.user.organization.markupPercent = body.markupPercent
    }
  } catch {
    markupError.value = 'Could not save'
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
  groupingBusy.value = true
  groupingError.value = ''
  try {
    const response = await api('/organization/rotation', {
      method: 'POST',
      body: JSON.stringify({ axes: draft.value }),
    })
    const body = await response.json() as { error?: string; axes?: string[] }
    if (!response.ok) {
      groupingError.value = body.error ?? 'Could not save grouping'
      return
    }
    if (body.axes?.length) {
      saved.value = body.axes.slice()
      draft.value = body.axes.slice()
    }
  } catch {
    groupingError.value = 'Could not save grouping'
  } finally {
    groupingBusy.value = false
  }
}

onMounted(() => {
  const fromSession = session.payload?.user?.organization?.shelfAgePolicy as ShelfAgePolicy | undefined
  shelfDraft.value = fromSession?.zones?.length ? fromSession : defaultShelfPolicy()
  void loadShelfPolicy()
  void loadGrouping()
})
</script>

<style scoped>
.settings__panel {
  margin-bottom: 16px;
}

.settings__title {
  color: #101024;
  font-size: var(--lm-font-section);
  font-weight: 700;
  letter-spacing: -0.5px;
  margin: 0 0 8px;
}

.settings__hint {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0 0 16px;
}

.settings__row {
  align-items: flex-end;
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 16px;
}

.settings__field {
  flex: 0 0 auto;
  min-width: 11rem;
  width: 11rem;
}

.settings__error {
  color: rgb(var(--v-theme-error));
  font-size: 13px;
  margin: 8px 0 0;
}

.settings__axes {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0 0 16px;
  padding: 0;
}

.settings__axes li {
  align-items: flex-start;
  display: flex;
  gap: 10px;
  max-width: 36rem;
}

.settings__axis-index {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 700;
  padding-top: 3px;
  width: 1rem;
}

.settings__axis-copy {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.settings__axis-name {
  font-size: 14px;
  font-weight: 650;
}

.settings__axis-note {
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
  border-radius: 6px;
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
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 0;
}

.settings__add > span {
  color: var(--lm-muted);
  font-size: 13px;
  margin-right: 4px;
}
</style>
