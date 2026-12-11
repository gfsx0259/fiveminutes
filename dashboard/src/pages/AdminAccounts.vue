<template>
  <div class="accounts-page">
    <div class="page-head accounts-page__head">
      <div>
        <h1>Companies</h1>
        <p>{{ copy.line }}</p>
      </div>
      <div class="accounts-page__actions">
        <PeriodPicker v-model="choice" :now="now" />
        <UiIconButton v-if="mobile" icon="mdi-download" label="Export CSV" variant="outline" @click="exportCsv" />
        <UiButton v-else variant="outline" icon="mdi-download" :disabled="rows.length === 0" @click="exportCsv">Export CSV</UiButton>
        <UiButton icon="mdi-domain-plus" @click="adding = true">{{ copy.invite }}</UiButton>
      </div>
    </div>

    <AdminPreviewBanner />

    <div class="accounts-page__types">
      <UiSegmented v-model="typeModel" :items="typeItems" />
    </div>

    <AccountsFigures :role="role" :rows="all" :quick="quick" :period="period" @pick="setQuick" />

    <UiTableCard :title="tableTitle">
      <template #actions>
        <span class="accounts-page__period"><v-icon icon="mdi-calendar-range" size="16" />{{ period.title }}</span>
        <UiSearch v-model="search" placeholder="Name, email or ID" class="accounts-page__search" />
        <UiFilterMenu :count="menuCount" @reset="resetFilters">
          <UiLabeledField label="Status">
            <UiSelect v-model="statusModel" :items="statusOptions" placeholder="Any status" empty-label="Any status" clearable />
          </UiLabeledField>
          <UiLabeledField :label="role === 'partner' ? 'Country they buy' : role === 'buyer' ? 'Country they send' : 'Country'">
            <UiSelect v-model="countries" :items="countryOptions" placeholder="All countries" empty-label="All countries" multiple clearable searchable search-placeholder="Search country">
              <template #option="{ item }">
                <CountryFlag :code="String(item.value)" :size="16" />
                <span>{{ item.title }}</span>
              </template>
            </UiSelect>
          </UiLabeledField>
          <UiLabeledField label="Manager">
            <UiSelect v-model="managerModel" :items="managerOptions" placeholder="All managers" empty-label="All managers" clearable />
          </UiLabeledField>
          <UiLabeledField label="Vertical">
            <UiSelect v-model="verticals" :items="verticalOptions" placeholder="All verticals" empty-label="All verticals" multiple clearable />
          </UiLabeledField>
        </UiFilterMenu>
      </template>
      <UiFilterChips :items="chips" @remove="removeChip" @clear="resetFilters" />
      <AccountsTable
        :role="role"
        :rows="rows"
        :filtered="filtered"
        @open="open"
        @action="run"
        @reset="resetFilters"
        @invite="adding = true"
      />
    </UiTableCard>

    <AccountSheet
      v-model:tab="sheetTab"
      :account="sheetAccount"
      :period="period"
      @close="close"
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

    <AddCompanyDialog :open="adding" :role="role" @close="adding = false" @added="onAdded" />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ROLE_PLURAL, VERTICALS } from '@/adminDemo'
import AccountSheet from '@/components/admin/accounts/AccountSheet.vue'
import AccountsFigures from '@/components/admin/accounts/AccountsFigures.vue'
import AccountsTable from '@/components/admin/accounts/AccountsTable.vue'
import AdjustBalanceDialog from '@/components/admin/accounts/AdjustBalanceDialog.vue'
import AddCompanyDialog, { type AddedCompany } from '@/components/admin/accounts/AddCompanyDialog.vue'
import ReasonDialog from '@/components/admin/accounts/ReasonDialog.vue'
import {
  byAttention,
  csvOf,
  matchesQuick,
  QUICK_TITLE,
  quickOf,
  queryOfType,
  ROLE_COPY,
  rowOf,
  statusItems,
  typeOfQuery,
  type ListType,
  type QuickFilter,
  type SheetTab,
} from '@/components/admin/accounts/accountFacts'
import { useAccountActions } from '@/components/admin/accounts/useAccountActions'
import { useNow } from '@/components/admin/accounts/useNow'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import CountryFlag from '@/components/CountryFlag.vue'
import PeriodPicker from '@/components/PeriodPicker.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiFilterChips from '@/components/ui/UiFilterChips.vue'
import UiFilterMenu from '@/components/ui/UiFilterMenu.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSearch from '@/components/ui/UiSearch.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { usePeriodChoice } from '@/composables/usePeriod'
import { showToast } from '@/composables/useToast'
import { countryName } from '@/countries'
import { downloadCsv } from '@/csv'
import { dollars } from '@/money'
import { choicePeriodOf } from '@/purchases'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useViewport } from '@/viewport'

const route = useRoute()
const router = useRouter()
const demo = useAdminDemoStore()
const now = useNow()
const choice = usePeriodChoice()
const { mobile } = useViewport()

const search = ref('')
const countries = ref<string[]>([])
const verticals = ref<string[]>([])
const sheetTab = ref<SheetTab>('overview')

const role = computed((): ListType => typeOfQuery(route.query.type))
const copy = computed(() => ROLE_COPY[role.value])
const period = computed(() => choicePeriodOf(choice.value, now.value))
const quick = computed(() => quickOf(route.query.filter, role.value))
const accountId = computed(() => (typeof route.query.account === 'string' ? route.query.account : ''))
const managerFilter = computed(() => (typeof route.query.manager === 'string' ? route.query.manager : ''))
const adding = computed({
  get: () => route.query.add === '1',
  set: (value: boolean) => setQuery({ add: value ? '1' : null }),
})
const managerModel = computed({
  get: () => managerFilter.value || null,
  set: (value: string | null) => setQuery({ manager: value || null }),
})
const managerOptions = computed(() => demo.world.managers.map((item) => ({ title: item.name, value: item.email })))
const sheetAccount = computed(() => demo.account(accountId.value))

const typeItems = computed(() => [
  { title: `All · ${demo.accounts.length}`, value: 'all' },
  { title: `${ROLE_PLURAL.partner} · ${demo.partners.length}`, value: 'partner' },
  { title: `${ROLE_PLURAL.buyer} · ${demo.buyers.length}`, value: 'affiliate' },
])

const typeModel = computed({
  get: () => queryOfType(role.value) ?? 'all',
  set: (value: string) => setQuery({ type: value === 'all' ? null : value, filter: null }),
})

const all = computed(() => {
  const context = { world: demo.world, from: period.value.from, to: period.value.to, now: now.value }
  const list = role.value === 'all' ? demo.accounts : role.value === 'partner' ? demo.partners : demo.buyers
  return list.map((account) => rowOf(context, account)).sort(byAttention)
})

const rows = computed(() => {
  const text = search.value.trim().toLowerCase()
  return all.value.filter((row) => matchesQuick(row, quick.value)
    && (!managerFilter.value || row.account.manager === managerFilter.value)
    && (!text || row.name.toLowerCase().includes(text) || row.id.startsWith(text) || row.account.members.some((member) => member.email.toLowerCase().includes(text)))
    && (!countries.value.length || row.account.countries.some((code) => countries.value.includes(code)))
    && (!verticals.value.length || row.account.verticals.some((vertical) => verticals.value.includes(vertical))))
})

const filtered = computed(() => quick.value !== '' || managerFilter.value !== '' || search.value.trim() !== '' || countries.value.length > 0 || verticals.value.length > 0)

const tableTitle = computed(() => {
  const total = all.value.length
  return rows.value.length === total ? `${copy.value.title} · ${total}` : `${copy.value.title} · ${rows.value.length} of ${total}`
})

const statusOptions = computed(() => statusItems(role.value))
const statusModel = computed({
  get: () => (statusOptions.value.some((item) => item.value === quick.value) ? quick.value : null),
  set: (value: QuickFilter | null) => setQuick(value ?? ''),
})

const countryOptions = computed(() => {
  const codes = new Set(all.value.flatMap((row) => row.account.countries))
  return [...codes].map((code) => ({ title: countryName(code), value: code })).sort((left, right) => left.title.localeCompare(right.title))
})

const verticalOptions = computed(() => {
  const present = new Set([...VERTICALS, ...all.value.flatMap((row) => row.account.verticals)])
  return [...present].map((vertical) => ({ title: vertical, value: vertical }))
})

const menuCount = computed(() => (statusModel.value ? 1 : 0) + (managerFilter.value ? 1 : 0) + countries.value.length + verticals.value.length)

const chips = computed(() => [
  ...(quick.value ? [{ key: 'quick', label: QUICK_TITLE[quick.value as Exclude<QuickFilter, ''>] }] : []),
  ...(managerFilter.value ? [{ key: 'manager', label: `Manager: ${managerOptions.value.find((item) => item.value === managerFilter.value)?.title ?? managerFilter.value}` }] : []),
  ...countries.value.map((code) => ({ key: `country:${code}`, label: countryName(code) })),
  ...verticals.value.map((vertical) => ({ key: `vertical:${vertical}`, label: vertical })),
])

const blockPoints = computed(() => {
  const account = blocking.value
  if (!account) return []
  const balance = dollars(account.balanceCents / 100)
  return account.role === 'partner'
    ? ['Nobody on the team can sign in until you unblock.', 'Open orders stop and no new leads are delivered.', `The balance of ${balance} stays as it is.`]
    : ['Nobody on the team can sign in until you unblock.', 'The API rejects their leads at once.', `Earnings of ${balance} stay on the balance, withdrawals wait.`]
})

function setQuery(patch: Record<string, string | null>): void {
  const next: Record<string, string> = {}
  for (const [key, value] of Object.entries(route.query)) {
    if (typeof value === 'string') next[key] = value
  }
  for (const [key, value] of Object.entries(patch)) {
    if (value) next[key] = value
    else delete next[key]
  }
  void router.replace({ path: route.path, query: next })
}

function setQuick(value: QuickFilter): void {
  setQuery({ filter: value || null })
}

function open(id: string, tab: SheetTab = 'overview'): void {
  sheetTab.value = tab
  setQuery({ account: id, tab: tab === 'overview' ? null : tab })
}

function close(): void {
  setQuery({ account: null, tab: null })
}

const { adjusting, blocking, resetting, run, runMember, block, resetTwoFactor } = useAccountActions(open)

function removeChip(key: string): void {
  if (key === 'quick') setQuick('')
  else if (key === 'manager') setQuery({ manager: null })
  else if (key.startsWith('country:')) countries.value = countries.value.filter((code) => `country:${code}` !== key)
  else if (key.startsWith('vertical:')) verticals.value = verticals.value.filter((vertical) => `vertical:${vertical}` !== key)
}

function resetFilters(): void {
  search.value = ''
  countries.value = []
  verticals.value = []
  setQuery({ filter: null, manager: null })
}

function exportCsv(): void {
  if (rows.value.length === 0) {
    showToast('Nothing to export')
    return
  }
  const day = new Date(now.value).toISOString().slice(0, 10)
  downloadCsv(`${queryOfType(role.value) ?? 'companies'}-${day}.csv`, csvOf(role.value, rows.value, period.value.title))
  showToast(`Exported ${rows.value.length} ${rows.value.length === 1 ? copy.value.one : copy.value.title.toLowerCase()}`)
}

function onAdded(result: AddedCompany): void {
  adding.value = false
  if (result.kind === 'prospect') {
    const { prospect } = result
    showToast({
      title: `${prospect.name} added to KYC`,
      lines: ['No account yet. Create it from the Pipeline when the talk is done.'],
      action: { label: 'Open in Pipeline', run: () => { void router.push(`/pipeline?type=${prospect.role === 'buyer' ? 'affiliate' : 'partner'}`) } },
    })
    return
  }
  const { account } = result
  showToast({ title: `${account.name} added`, lines: [`Owner invitation sent to ${account.email}`], action: { label: 'Open', run: () => open(account.id) } })
}

watch(() => role.value, () => {
  search.value = ''
  countries.value = []
  verticals.value = []
})

const SHEET_TABS: SheetTab[] = ['overview', 'money', 'wallets', 'team', 'integration', 'settings', 'activity']

watch([accountId, () => route.query.tab], ([id, tab]) => {
  if (!id) return
  const found = SHEET_TABS.find((item) => item === tab)
  if (found) sheetTab.value = found
}, { immediate: true })

watch([accountId, () => demo.ready], ([id, ready]) => {
  if (!id || !ready || demo.account(id)) return
  showToast('This company does not exist any more')
  close()
}, { immediate: true })
</script>

<style scoped>
.accounts-page__head {
  flex-wrap: wrap;
}

.accounts-page__head > div:first-child {
  flex: 1 1 300px;
}

.page-head.accounts-page__head > .accounts-page__actions {
  flex: 0 1 auto;
}

.accounts-page__actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: flex-end;
}

.accounts-page__types {
  display: flex;
  margin-bottom: 14px;
}

.accounts-page__period {
  align-items: center;
  color: var(--lm-muted);
  display: inline-flex;
  font-size: 12.5px;
  font-weight: 600;
  gap: 6px;
  white-space: nowrap;
}

.accounts-page__search {
  width: 260px;
}

@media (max-width: 900px) {
  .accounts-page__period {
    display: none;
  }

  .accounts-page__search {
    flex: 1;
    width: auto;
  }
}

@media (max-width: 767px) {
  .accounts-page__head {
    grid-template-columns: minmax(0, 1fr);
  }

  .page-head.accounts-page__head > .accounts-page__actions {
    justify-content: flex-start;
    width: 100%;
  }
}

@media (max-width: 600px) {
  .accounts-page__actions {
    justify-content: stretch;
  }

  .accounts-page__actions > :first-child {
    flex: 1 1 100%;
    min-width: 0;
  }

  .accounts-page__actions > :first-child :deep(.period-picker__button) {
    justify-content: flex-start;
    width: 100%;
  }

  .accounts-page__actions > :last-child {
    flex: 1;
  }
}
</style>
