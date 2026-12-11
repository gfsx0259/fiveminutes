<template>
  <div class="admin-deliveries">
    <div class="page-head">
      <div>
        <h1>Deliveries</h1>
        <p>Every lead pushed to a partner CRM: what was sent and what came back.</p>
      </div>
      <UiSegmented v-model="windowModel" :items="windowItems" class="admin-deliveries__window" />
    </div>
    <AdminPreviewBanner />

    <DeliveryProblems
      :problems="problems"
      :connections="connections"
      :pushes="allTotals.pushes"
      :delivered="allTotals.delivered"
      :window-phrase="windowOption.phrase"
      :now="now"
      @resend="resendProblem"
      @pause="pauseProblem"
      @resume="resumeProblem"
      @show="showProblem"
    />

    <div class="admin-deliveries__figures">
      <StatGrid :count="6">
        <StatCard
          icon="mdi-send-outline"
          label="Pushes"
          :value="totals.pushes.toLocaleString('en-US')"
          :note="status ? 'Show all results' : `To ${countText(totalsPartners, 'partner', 'partners')}`"
          :trend="trend(() => true)"
          :pressed="status ? false : null"
          :dense="mobile"
          @click="status = ''"
        />
        <StatCard
          icon="mdi-check-circle-outline"
          label="Delivered"
          tone="success"
          :value="percentText(totals.delivered, totals.pushes)"
          :note="`${totals.delivered.toLocaleString('en-US')} of ${countText(totals.pushes, 'push', 'pushes')}`"
          :pressed="status === 'delivered'"
          :quiet="totals.pushes === 0"
          :dense="mobile"
          @click="toggleStatus('delivered')"
        />
        <StatCard
          icon="mdi-alert-circle-outline"
          label="Failed"
          tone="danger"
          :value="totals.failed.toLocaleString('en-US')"
          :note="totals.failed ? `In ${countText(failedPartners, 'CRM', 'CRMs')}` : 'Nothing failed'"
          hint="The CRM refused the lead or did not answer after every try. These leads reach the partner only after a resend."
          :trend="trend((delivery) => delivery.status === 'failed')"
          trend-color="#c42f50"
          :pressed="status === 'failed'"
          :quiet="totals.failed === 0"
          :dense="mobile"
          @click="toggleStatus('failed')"
        />
        <StatCard
          icon="mdi-timer-sand"
          label="Retrying"
          tone="warning"
          :value="totals.retrying.toLocaleString('en-US')"
          note="Retried by itself"
          :pressed="status === 'retrying'"
          :quiet="totals.retrying === 0"
          :dense="mobile"
          @click="toggleStatus('retrying')"
        />
        <StatCard
          icon="mdi-content-duplicate"
          label="Duplicates"
          tone="info"
          :value="totals.duplicate.toLocaleString('en-US')"
          note="Already in the CRM"
          :pressed="status === 'duplicate'"
          :quiet="totals.duplicate === 0"
          :dense="mobile"
          @click="toggleStatus('duplicate')"
        />
        <StatCard
          icon="mdi-speedometer"
          label="Response time"
          tone="info"
          hint="Median time a partner CRM took to answer. Answers slower than 3 s are marked in the table."
          :value="totals.median === null ? '—' : durationText(totals.median)"
          :note="totals.p95 === null ? 'No pushes' : `95% under ${durationText(totals.p95)}`"
          :quiet="totals.median === null"
          :dense="mobile"
        />
      </StatGrid>
    </div>

    <div ref="tableAnchor" class="admin-deliveries__anchor">
      <UiTableCard :title="`Pushes · ${filtered.length.toLocaleString('en-US')}`">
        <template #actions>
          <UiSearch v-model="search" placeholder="LD-… or CRM lead id" class="admin-deliveries__search" />
          <UiFilterMenu :count="menuCount" @reset="resetFilters">
            <UiLabeledField label="Result">
              <UiSelect v-model="statusModel" :items="statusItems" placeholder="Any result" empty-label="Any result" clearable />
            </UiLabeledField>
            <UiLabeledField label="Partner">
              <UiSelect v-model="partner" :items="partnerItems" placeholder="All partners" empty-label="All partners" searchable search-placeholder="Search partner" clearable />
            </UiLabeledField>
            <UiLabeledField label="Adapter">
              <UiSelect v-model="adapter" :items="adapterItems" placeholder="All adapters" empty-label="All adapters" clearable />
            </UiLabeledField>
            <UiLabeledField label="Country">
              <UiSelect v-model="countries" :items="countryItems" placeholder="All countries" empty-label="All countries" multiple clearable>
                <template #option="{ item }">
                  <CountryPick :code="String(item.value)" label="name" />
                </template>
              </UiSelect>
            </UiLabeledField>
            <UiLabeledField label="Payment model">
              <UiSelect v-model="model" :items="modelItems" placeholder="Any model" empty-label="Any model" clearable />
            </UiLabeledField>
          </UiFilterMenu>
          <UiIconButton icon="mdi-download" label="Export CSV" variant="outline" :disabled="filtered.length === 0" @click="exportCsv" />
        </template>

        <UiFilterChips :items="chips" @remove="removeChip" @clear="resetFilters" />

        <p v-if="olderCount > 0" class="admin-deliveries__older">
          <v-icon icon="mdi-history" size="16" />
          <span>{{ countText(olderCount, `more ${STATUS_VIEW[status || 'failed'].label.toLowerCase()} push`, `more ${STATUS_VIEW[status || 'failed'].label.toLowerCase()} pushes`) }} before this window.</span>
          <button type="button" @click="windowModel = '3d'">Show 3 days</button>
        </p>

        <div v-if="resendableInView.length" class="admin-deliveries__bulk" :class="{ 'admin-deliveries__bulk--on': selected.length > 0 }">
          <v-icon :icon="selected.length ? 'mdi-checkbox-marked-outline' : 'mdi-send-clock-outline'" size="20" />
          <span v-if="selected.length" class="admin-deliveries__bulk-text"><b>{{ selected.length }}</b> selected to resend</span>
          <span v-else class="admin-deliveries__bulk-text">{{ countText(resendableInView.length, 'push here has', 'pushes here have') }} not reached the partner yet.</span>
          <div class="admin-deliveries__bulk-actions">
            <UiButton v-if="selected.length" variant="ghost" @click="selected = []">Clear</UiButton>
            <UiButton icon="mdi-send-outline" @click="resendMany(selected.length ? selectedDeliveries : resendableInView)">
              {{ selected.length ? `Resend ${selected.length}` : `Resend all ${resendableInView.length}` }}
            </UiButton>
          </div>
        </div>

        <DeliveryTable v-model:selected="selected" :rows="filtered" @open="openDelivery" @resend="resendOne">
          <template #empty>
            <UiEmpty
              v-if="inWindow.length === 0"
              icon="mdi-send-outline"
              :title="`No pushes ${windowOption.phrase}`"
              text="Leads show up here the moment Rider pushes them to a partner CRM."
              compact
              plain
            >
              <UiButton v-if="windowModel !== '3d'" variant="outline" icon="mdi-history" @click="windowModel = '3d'">Show 3 days</UiButton>
            </UiEmpty>
            <UiEmpty
              v-else-if="calmEmpty"
              icon="mdi-check-circle-outline"
              :title="`No ${STATUS_VIEW[status || 'failed'].label.toLowerCase()} pushes ${windowOption.phrase}`"
              text="Every lead in this window went through or is still on its way."
              compact
              plain
            >
              <UiButton variant="outline" icon="mdi-refresh" @click="resetFilters">Show all pushes</UiButton>
            </UiEmpty>
            <UiEmpty
              v-else
              icon="mdi-filter-variant-remove"
              title="Nothing matches"
              :text="`No pushes ${windowOption.phrase} for these filters.`"
              compact
              plain
            >
              <UiButton variant="outline" icon="mdi-refresh" @click="resetFilters">Reset filters</UiButton>
            </UiEmpty>
          </template>
        </DeliveryTable>
      </UiTableCard>
    </div>

    <DeliverySheet :delivery="sheetDelivery" :now="now" @close="openId = null" @resend="resendOne" />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { HOUR, type DeliveryStatus, type DemoDelivery, type Model } from '@/adminDemo'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import DeliveryProblems from '@/components/admin/deliveries/DeliveryProblems.vue'
import DeliverySheet from '@/components/admin/deliveries/DeliverySheet.vue'
import DeliveryTable from '@/components/admin/deliveries/DeliveryTable.vue'
import { useDeliveryActions } from '@/components/admin/deliveries/useDeliveryActions'
import {
  countText,
  crmProblems,
  DEFAULT_WINDOW,
  DELIVERY_STATUSES,
  DELIVERY_WINDOWS,
  deliveryTotals,
  durationText,
  findDeliveryByLead,
  isDeliveryStatus,
  isResendable,
  matchesDeliverySearch,
  percentText,
  STATUS_VIEW,
  trendOf,
  windowOf,
  type CrmProblem,
} from '@/components/admin/deliveries/deliveryView'
import CountryPick from '@/components/CountryPick.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiFilterChips from '@/components/ui/UiFilterChips.vue'
import UiFilterMenu from '@/components/ui/UiFilterMenu.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSearch from '@/components/ui/UiSearch.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { countryName } from '@/countries'
import { downloadCsv } from '@/csv'
import { stamp } from '@/dates'
import { leadDisplayId } from '@/orderDisplay'
import { replacePageQuery, sameQuery } from '@/pageQuery'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useViewport } from '@/viewport'

const route = useRoute()
const router = useRouter()
const demo = useAdminDemoStore()
const { mobile } = useViewport()

const now = ref(Date.now())
const windowModel = ref<string>(DEFAULT_WINDOW)
const status = ref<DeliveryStatus | ''>('')
const partner = ref<string | null>(null)
const adapter = ref<string | null>(null)
const countries = ref<string[]>([])
const model = ref<Model | null>(null)
const search = ref('')
const selected = ref<string[]>([])
const openId = ref<string | null>(null)
const tableAnchor = ref<HTMLElement | null>(null)
const { partnerName, resendOne, resendMany, resendProblem, pauseProblem, resumeProblem } = useDeliveryActions({
  resent: (ids) => {
    selected.value = selected.value.filter((id) => !ids.includes(id))
  },
  showFailed: () => {
    status.value = 'failed'
  },
})
let clock: ReturnType<typeof setInterval> | undefined

const windowItems = DELIVERY_WINDOWS.map((option) => ({ title: option.title, value: option.value }))
const windowOption = computed(() => windowOf(windowModel.value) ?? DELIVERY_WINDOWS[2])
const from = computed(() => now.value - windowOption.value.hours * HOUR)

const statusModel = computed({
  get: () => status.value || null,
  set: (value: string | null) => {
    status.value = isDeliveryStatus(value) ? value : ''
  },
})

const inWindow = computed(() => demo.world.deliveries.filter((delivery) => delivery.at >= from.value))
const allTotals = computed(() => deliveryTotals(inWindow.value))
const problems = computed(() => crmProblems(demo.partners, demo.world.deliveries, inWindow.value, demo.world.activity, demo.world, now.value))
const connections = computed(() => demo.partners.filter((item) => item.crm && item.crm.state !== 'none').length)

function matchesBase(delivery: DemoDelivery): boolean {
  if (partner.value && delivery.partnerId !== partner.value) return false
  if (adapter.value && delivery.adapter !== adapter.value) return false
  if (countries.value.length && !countries.value.includes(delivery.country)) return false
  if (model.value && delivery.model !== model.value) return false
  return matchesDeliverySearch(delivery, search.value)
}

const base = computed(() => inWindow.value.filter(matchesBase))
const totals = computed(() => deliveryTotals(base.value))
const totalsPartners = computed(() => new Set(base.value.map((delivery) => delivery.partnerId)).size)
const failedPartners = computed(() => new Set(base.value.filter((delivery) => delivery.status === 'failed').map((delivery) => delivery.partnerId)).size)
const filtered = computed(() => (status.value ? base.value.filter((delivery) => delivery.status === status.value) : base.value))
const resendableInView = computed(() => filtered.value.filter(isResendable))
const selectedDeliveries = computed(() => {
  const ids = new Set(selected.value)
  return demo.world.deliveries.filter((delivery) => ids.has(delivery.id))
})

const olderCount = computed(() => {
  if (windowModel.value === '3d' || (status.value !== 'failed' && status.value !== 'retrying')) return 0
  return demo.world.deliveries.filter((delivery) => delivery.at < from.value && delivery.status === status.value && matchesBase(delivery)).length
})

const menuCount = computed(() => (status.value ? 1 : 0) + (partner.value ? 1 : 0) + (adapter.value ? 1 : 0) + countries.value.length + (model.value ? 1 : 0))
const calmEmpty = computed(() => (status.value === 'failed' || status.value === 'retrying') && menuCount.value === 1 && search.value.trim() === '')

const sheetDelivery = computed(() => demo.world.deliveries.find((delivery) => delivery.id === openId.value) ?? null)

const statusItems = DELIVERY_STATUSES.map((value) => ({ title: STATUS_VIEW[value].label, value }))
const modelItems = [{ title: 'CPL', value: 'CPL' }, { title: 'CPA', value: 'CPA' }]
const partnerItems = computed(() => demo.partners
  .filter((item) => item.crm)
  .map((item) => ({ title: item.name, value: item.id }))
  .sort((left, right) => left.title.localeCompare(right.title)))
const adapterItems = computed(() => [...new Set(demo.world.deliveries.map((delivery) => delivery.adapter))].sort().map((name) => ({ title: name, value: name })))
const countryItems = computed(() => [...new Set(inWindow.value.map((delivery) => delivery.country))]
  .map((code) => ({ title: countryName(code), value: code }))
  .sort((left, right) => left.title.localeCompare(right.title)))

const chips = computed(() => [
  ...(status.value ? [{ key: 'status', label: STATUS_VIEW[status.value].label }] : []),
  ...(partner.value ? [{ key: 'partner', label: demo.account(partner.value)?.name ?? 'Partner' }] : []),
  ...(adapter.value ? [{ key: 'adapter', label: adapter.value }] : []),
  ...countries.value.map((code) => ({ key: `country:${code}`, label: countryName(code) })),
  ...(model.value ? [{ key: 'model', label: model.value }] : []),
])

function trend(keep: (delivery: DemoDelivery) => boolean): number[] {
  if (base.value.length < 24) return []
  return trendOf(base.value, from.value, now.value, keep)
}

function toggleStatus(value: DeliveryStatus): void {
  status.value = status.value === value ? '' : value
}

function removeChip(key: string): void {
  if (key === 'status') status.value = ''
  else if (key === 'partner') partner.value = null
  else if (key === 'adapter') adapter.value = null
  else if (key === 'model') model.value = null
  else if (key.startsWith('country:')) countries.value = countries.value.filter((code) => `country:${code}` !== key)
}

function resetFilters(): void {
  status.value = ''
  partner.value = null
  adapter.value = null
  countries.value = []
  model.value = null
  search.value = ''
}

function openDelivery(delivery: DemoDelivery): void {
  openId.value = delivery.id
}

function showProblem(problem: CrmProblem): void {
  resetFilters()
  partner.value = problem.partner.id
  tableAnchor.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function exportCsv(): void {
  const header = ['Time', 'Lead', 'Partner', 'Affiliate', 'Country', 'Vertical', 'Model', 'Adapter', 'Result', 'HTTP', 'Response, ms', 'Tries', 'CRM lead id', 'Error']
  const rows = filtered.value.map((delivery) => [
    stamp(delivery.at),
    leadDisplayId(delivery.leadId),
    partnerName(delivery.partnerId),
    demo.account(delivery.buyerId)?.name ?? '',
    delivery.country,
    delivery.vertical,
    delivery.model,
    delivery.adapter,
    STATUS_VIEW[delivery.status].label,
    String(delivery.response.status),
    String(delivery.durationMs),
    String(delivery.attempts.length),
    delivery.crmLeadId ?? '',
    delivery.error ?? '',
  ])
  downloadCsv('deliveries.csv', [header, ...rows])
}

function currentQuery(): Record<string, string> {
  const query: Record<string, string> = {}
  if (status.value) query.status = status.value
  if (partner.value) query.partner = partner.value
  if (windowModel.value !== DEFAULT_WINDOW) query.range = windowModel.value
  if (sheetDelivery.value) query.lead = sheetDelivery.value.leadId
  return query
}

function applyQuery(): void {
  const query = route.query
  status.value = isDeliveryStatus(query.status) ? query.status : ''
  partner.value = typeof query.partner === 'string' && demo.account(query.partner)?.role === 'partner' ? query.partner : null
  windowModel.value = windowOf(query.range)?.value ?? DEFAULT_WINDOW
  const lead = typeof query.lead === 'string' ? findDeliveryByLead(demo.world.deliveries, query.lead) : null
  openId.value = lead?.id ?? null
  if (lead && lead.at < from.value) windowModel.value = '3d'
}

watch(() => route.query, (query) => {
  if (!sameQuery(query, currentQuery())) applyQuery()
}, { immediate: true })

watch([status, partner, windowModel, openId], () => {
  replacePageQuery(router, route, currentQuery())
})

watch(filtered, (list) => {
  const visible = new Set(list.filter(isResendable).map((delivery) => delivery.id))
  if (selected.value.some((id) => !visible.has(id))) selected.value = selected.value.filter((id) => visible.has(id))
})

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
.admin-deliveries__window {
  align-self: center;
}

.admin-deliveries__figures {
  margin-bottom: 16px;
}

.admin-deliveries__anchor {
  scroll-margin-top: 80px;
}

.admin-deliveries__search {
  width: 240px;
}

.admin-deliveries__older {
  align-items: center;
  background: #f8f7ff;
  border-radius: 10px;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 6px 8px;
  margin: 0 0 12px;
  padding: 8px 12px;
}

.admin-deliveries__older button {
  background: none;
  border: 0;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-weight: 700;
  padding: 0;
}

.admin-deliveries__older button:hover {
  text-decoration: underline;
}

.admin-deliveries__bulk {
  align-items: center;
  background: #fff7f8;
  border: 1px solid #f7c6d1;
  border-radius: 12px;
  color: #b82732;
  display: flex;
  gap: 10px;
  margin-bottom: 12px;
  min-height: 52px;
  padding: 6px 8px 6px 14px;
}

.admin-deliveries__bulk--on {
  background: #f6f4ff;
  border-color: var(--lm-border);
  color: var(--lm-primary-deep);
}

.admin-deliveries__bulk-text {
  color: var(--lm-foreground);
  flex: 1;
  font-size: 13px;
  min-width: 0;
}

.admin-deliveries__bulk-actions {
  display: flex;
  flex: 0 0 auto;
  gap: 6px;
}

@container (max-width: 1040px) {
  .admin-deliveries__figures :deep(.stat-grid.stat-grid) {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@container (max-width: 560px) {
  .admin-deliveries__figures :deep(.stat-grid.stat-grid) {
    gap: 10px;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
  .admin-deliveries__search {
    flex: 1;
    width: auto;
  }
}

@media (max-width: 600px) {
  .page-head {
    flex-direction: column;
  }

  .admin-deliveries__window {
    align-self: stretch;
  }

  .admin-deliveries__window :deep(.ui-segmented__item) {
    flex: 1;
  }

  .admin-deliveries__bulk {
    align-items: stretch;
    flex-wrap: wrap;
    padding: 10px 12px;
  }

  .admin-deliveries__bulk > .v-icon {
    display: none;
  }

  .admin-deliveries__bulk-text {
    flex-basis: 100%;
  }

  .admin-deliveries__bulk-actions {
    flex: 1;
    justify-content: flex-end;
  }
}
</style>
