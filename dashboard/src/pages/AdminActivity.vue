<template>
  <div class="admin-activity">
    <div class="page-head admin-activity__head">
      <div class="admin-activity__title">
        <h1>Activity</h1>
        <p>Who changed what and when: money, accounts, settings and access.</p>
      </div>
      <div class="admin-activity__head-actions">
        <PeriodPicker v-model="choice" :now="now" />
        <UiButton variant="outline" icon="mdi-download" :disabled="shown.length === 0" @click="exportCsv">Export CSV</UiButton>
      </div>
    </div>
    <AdminPreviewBanner />

    <UiTableCard>
      <UiSelect
        v-if="mobile"
        v-model="categoryModel"
        :items="categorySelectItems"
        :empty-label="`All categories · ${categoryItems[0]?.count ?? 0}`"
        :placeholder="`All categories · ${categoryItems[0]?.count ?? 0}`"
        class="admin-activity__category"
      />
      <ActivityCategoryBar v-else v-model="filter.category" :items="categoryItems" />

      <div class="admin-activity__toolbar">
        <div class="admin-activity__quick" role="group" aria-label="Quick views">
          <button
            v-for="item in quickItems"
            :key="item.value"
            type="button"
            class="admin-activity__view"
            :class="{ 'admin-activity__view--on': filter.quick === item.value, 'admin-activity__view--none': item.count === 0 && filter.quick !== item.value }"
            :aria-pressed="filter.quick === item.value"
            :title="item.hint"
            @click="filter.quick = filter.quick === item.value ? '' : item.value"
          >
            <v-icon :icon="item.icon" size="15" />
            <span>{{ item.label }}</span>
            <b>{{ item.count }}</b>
          </button>
        </div>
        <div class="admin-activity__find">
          <UiSelect v-model="actorModel" :items="actorItems" placeholder="Who: anyone" empty-label="Who: anyone" clearable class="admin-activity__who" />
          <UiSearch v-model="filter.search" placeholder="Text, email, account or IP" class="admin-activity__search" />
          <UiFilterMenu :count="menuCount" @reset="resetFilters">
            <UiLabeledField label="Account">
              <AccountPicker v-model="accountModel" placeholder="Any account" empty-label="Any account" clearable />
            </UiLabeledField>
          </UiFilterMenu>
        </div>
      </div>

      <UiFilterChips :items="chips" class="admin-activity__chips" @remove="removeChip" @clear="resetFilters" />

      <ActivityTimeline :entries="shown" :now="now" :fresh-after="demo.world.now" :reset-key="resetKey">
        <template #empty>
          <UiEmpty
            v-if="inPeriod.length"
            icon="mdi-filter-variant-remove"
            title="Nothing matches"
            :text="emptyText"
            compact
            plain
          >
            <UiButton v-if="latestOutside && latestOutside.at >= monthStart && choice.key !== '30'" variant="outline" icon="mdi-calendar-range" @click="showLastMonth">Show last 30 days</UiButton>
            <UiButton variant="outline" icon="mdi-refresh" @click="resetFilters">Reset filters</UiButton>
          </UiEmpty>
          <UiEmpty
            v-else
            icon="mdi-history"
            title="Nothing happened in this period"
            text="Changes to money, accounts, settings and access show up here with who made them."
            compact
            plain
          >
            <UiButton v-if="choice.key !== '30'" variant="outline" icon="mdi-calendar-range" @click="showLastMonth">Show last 30 days</UiButton>
          </UiEmpty>
        </template>
      </ActivityTimeline>
    </UiTableCard>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import ActivityCategoryBar from '@/components/admin/activity/ActivityCategoryBar.vue'
import ActivityTimeline from '@/components/admin/activity/ActivityTimeline.vue'
import {
  CATEGORIES,
  EXPORT_COLUMNS,
  QUICK_VIEWS,
  categoryView,
  emailsOf,
  exportCellOf,
  isWho,
  isCategory,
  isQuickView,
  matchesActivity,
  matchesQuick,
  whoItems,
  whoTitle,
  type ActivityFilter,
} from '@/components/admin/activity/activityModel'
import AccountPicker from '@/components/admin/ledger/AccountPicker.vue'
import { countText } from '@/components/admin/ledger/ledgerModel'
import PeriodPicker from '@/components/PeriodPicker.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiFilterChips from '@/components/ui/UiFilterChips.vue'
import UiFilterMenu from '@/components/ui/UiFilterMenu.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSearch from '@/components/ui/UiSearch.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { usePeriodChoice } from '@/composables/usePeriod'
import { showToast } from '@/composables/useToast'
import { stamp } from '@/dates'
import { replacePageQuery } from '@/pageQuery'
import { choicePeriodOf } from '@/purchases'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { exportTableCsv } from '@/tableCsvExport'
import { useViewport } from '@/viewport'

const route = useRoute()
const router = useRouter()
const demo = useAdminDemoStore()
const { mobile } = useViewport()

const choice = usePeriodChoice()
const now = ref(Date.now())
let clock: ReturnType<typeof setInterval> | undefined

const filter = reactive<ActivityFilter>({ category: '', actor: '', account: '', search: '', quick: '' })

const actorItems = computed(() => whoItems(demo.world.managers))

const period = computed(() => choicePeriodOf(choice.value, now.value))
const pickedAccount = computed(() => demo.account(filter.account))
const accountEmails = computed(() => (pickedAccount.value ? emailsOf(pickedAccount.value) : null))

const inPeriod = computed(() => demo.world.activity.filter((entry) => entry.at >= period.value.from && entry.at < period.value.to))
const shown = computed(() => inPeriod.value.filter((entry) => matchesActivity(entry, filter, accountEmails.value, demo.world.managers)))

const categoryItems = computed(() => {
  const base = inPeriod.value.filter((entry) => matchesActivity(entry, filter, accountEmails.value, demo.world.managers, 'category'))
  return [
    { value: '' as const, label: 'All', icon: 'mdi-format-list-bulleted', count: base.length },
    ...CATEGORIES.map((item) => ({ value: item.value, label: item.label, icon: item.icon, count: base.filter((entry) => entry.category === item.value).length })),
  ]
})

const quickItems = computed(() => {
  const base = inPeriod.value.filter((entry) => matchesActivity(entry, filter, accountEmails.value, demo.world.managers, 'quick'))
  return QUICK_VIEWS.map((item) => ({ ...item, count: base.filter((entry) => matchesQuick(entry, item.value)).length }))
})

const categorySelectItems = computed(() => categoryItems.value
  .filter((item) => item.value !== '')
  .map((item) => ({ title: `${item.label} · ${item.count}`, value: item.value })))

const categoryModel = computed({
  get: () => filter.category || null,
  set: (value: string | null) => {
    filter.category = isCategory(value) ? value : ''
  },
})

const actorModel = computed({
  get: () => filter.actor || null,
  set: (value: string | null) => {
    filter.actor = isWho(value, demo.world.managers) ? value : ''
  },
})

const accountModel = computed({
  get: () => filter.account || null,
  set: (value: string | null) => {
    filter.account = value ?? ''
  },
})

const menuCount = computed(() => (filter.account ? 1 : 0))

const chips = computed(() => [
  ...(filter.actor ? [{ key: 'actor', label: `Who: ${whoTitle(filter.actor, demo.world.managers)}` }] : []),
  ...(pickedAccount.value ? [{ key: 'account', label: `Account: ${pickedAccount.value.name}` }] : []),
])

const resetKey = computed(() => JSON.stringify([filter, choice.value]))

const latestOutside = computed(() => demo.world.activity.find((entry) => entry.at < period.value.from && matchesActivity(entry, filter, accountEmails.value, demo.world.managers)) ?? null)
const monthStart = computed(() => choicePeriodOf({ key: '30', from: '', to: '' }, now.value).from)

const emptyText = computed(() => {
  const what = filter.category ? `${categoryView(filter.category).label.toLowerCase()} events` : 'events'
  const by = filter.actor ? ` by ${whoTitle(filter.actor, demo.world.managers)}` : ''
  const of = pickedAccount.value ? ` for ${pickedAccount.value.name}` : ''
  const latest = latestOutside.value ? ` The latest one was on ${stamp(latestOutside.value.at)}.` : ''
  return `No ${what}${by}${of} match in this period.${latest}`
})

function readQuery(): void {
  const query = route.query
  const category = isCategory(query.category) ? query.category : ''
  const account = typeof query.account === 'string' && demo.account(query.account) ? query.account : ''
  const actor = isWho(query.who, demo.world.managers) ? query.who : ''
  const quick = isQuickView(query.view) ? query.view : ''
  const search = typeof query.q === 'string' ? query.q : ''
  if (category !== filter.category) filter.category = category
  if (account !== filter.account) filter.account = account
  if (actor !== filter.actor) filter.actor = actor
  if (quick !== filter.quick) filter.quick = quick
  if (search !== filter.search.trim()) filter.search = search
}

function writeQuery(): void {
  const next: Record<string, string> = {}
  if (filter.account) next.account = filter.account
  if (filter.category) next.category = filter.category
  if (filter.actor) next.who = filter.actor
  if (filter.quick) next.view = filter.quick
  if (filter.search.trim()) next.q = filter.search.trim()
  replacePageQuery(router, route, next)
}

function removeChip(key: string): void {
  if (key === 'actor') filter.actor = ''
  else if (key === 'account') filter.account = ''
}

function resetFilters(): void {
  filter.category = ''
  filter.actor = ''
  filter.account = ''
  filter.search = ''
  filter.quick = ''
}

function showLastMonth(): void {
  choice.value = { key: '30', from: '', to: '' }
}

function exportCsv(): void {
  const rows = shown.value
  if (rows.length === 0) return
  exportTableCsv('activity.csv', EXPORT_COLUMNS, rows, exportCellOf)
  demo.log('security', `Exported ${countText(rows.length, 'activity event', 'activity events')} to CSV`, null)
  showToast(`${countText(rows.length, 'event', 'events')} exported`)
}

readQuery()

watch(() => route.query, () => {
  if (route.path === '/activity') readQuery()
})

watch(() => [filter.category, filter.account, filter.actor, filter.quick, filter.search], writeQuery)

onMounted(() => {
  clock = setInterval(() => {
    now.value = Date.now()
  }, 30_000)
})

onUnmounted(() => {
  if (clock !== undefined) clearInterval(clock)
})
</script>

<style scoped>
.admin-activity__head {
  flex-wrap: wrap;
}

.admin-activity__title {
  flex: 1 1 360px;
}

.admin-activity__head-actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: flex-end;
}

.admin-activity__toolbar {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 10px 16px;
  justify-content: space-between;
  margin: 12px 0 10px;
}

.admin-activity__quick {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.admin-activity__view {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 12.5px;
  font-weight: 600;
  gap: 6px;
  height: 32px;
  padding: 0 10px;
  white-space: nowrap;
}

.admin-activity__view:hover {
  border-color: color-mix(in srgb, var(--lm-primary) 45%, var(--lm-border));
  color: var(--lm-primary-deep);
}

.admin-activity__view b {
  color: var(--lm-foreground);
  font-variant-numeric: tabular-nums;
}

.admin-activity__view--none {
  opacity: 0.6;
}

.admin-activity__view--on,
.admin-activity__view--on:hover {
  background: var(--lm-lavender);
  border-color: var(--lm-primary);
  color: var(--lm-primary-deep);
}

.admin-activity__find {
  display: flex;
  gap: 8px;
  margin-left: auto;
}

.admin-activity__search {
  width: 280px;
}

.admin-activity__who {
  width: 200px;
}

.admin-activity__category {
  width: 100%;
}

.admin-activity__chips {
  margin-bottom: 8px;
}

@media (max-width: 767px) {
  .admin-activity__head-actions {
    justify-content: stretch;
    width: 100%;
  }

  .admin-activity__head-actions > :deep(*) {
    flex: 1 1 auto;
  }

  .admin-activity__find {
    margin-left: 0;
    width: 100%;
  }

  .admin-activity__find {
    flex-wrap: wrap;
  }

  .admin-activity__who {
    flex: 1 1 100%;
    width: auto;
  }

  .admin-activity__search {
    flex: 1;
    width: auto;
  }
}
</style>
