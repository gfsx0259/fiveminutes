<template>
  <div class="wallets">
    <div class="page-head">
      <div>
        <h1>Wallets</h1>
        <p>Every top-up source and payout address known across companies.</p>
      </div>
      <RouterLink v-if="pendingCount" to="/approvals?tab=wallets" class="wallets__link">
        <v-icon icon="mdi-shield-check-outline" size="18" />{{ pendingCount }} waiting for approval
      </RouterLink>
    </div>
    <AdminPreviewBanner />

    <StatGrid :count="4" :min="mobile ? 150 : 0" class="wallets__figures">
      <StatCard icon="mdi-wallet-outline" label="Known wallets" :value="String(all.length)" :note="`${all.filter((row) => row.direction === 'out').length} payout · ${all.filter((row) => row.direction === 'in').length} top-up`" />
      <StatCard icon="mdi-timer-sand" label="Waiting" :value="String(pendingCount)" note="new payout wallets" tone="warning" :pressed="filter.state === 'pending'" @click="toggle('state', 'pending')" />
      <StatCard icon="mdi-content-duplicate" label="Shared addresses" :value="String(sharedAddresses)" note="used by several companies" :tone="sharedAddresses ? 'danger' : 'success'" :pressed="filter.shared" @click="filter.shared = !filter.shared" />
      <StatCard icon="mdi-flag-outline" label="Suspicious" :value="String(all.filter((row) => row.flagged).length)" note="marked by managers" tone="info" />
    </StatGrid>

    <UiTableCard>
      <div class="wallets__toolbar">
        <UiSearch v-model="filter.search" placeholder="Address or company" class="wallets__search" />
        <div class="wallets__selects">
          <UiSelect v-model="stateModel" :items="stateItems" placeholder="Any state" empty-label="Any state" clearable />
          <UiSelect v-model="directionModel" :items="directionItems" placeholder="Any direction" empty-label="Any direction" clearable />
          <UiSelect v-model="networkModel" :items="NETWORKS" placeholder="Any network" empty-label="Any network" clearable />
        </div>
      </div>
      <UiFilterChips :items="chips" class="wallets__chips" @remove="removeChip" @clear="reset" />
      <p class="wallets__count">{{ shown.length }} of {{ all.length }} wallets<template v-if="filter.shared"> · shared addresses are listed together</template></p>
      <WalletsTable :rows="shown" :list="mobile || tablet" @approve="actions.approve" @reject="actions.startReject" @suspicious="actions.toggleSuspicious" @open="openId = $event.id">
        <template #empty>
          <TableFilterEmpty
            noun="wallets"
            unit="wallet"
            filtered
            empty-icon="mdi-wallet-outline"
            filter-text="Try another address or clear the filters."
            @reset="reset"
          />
        </template>
      </WalletsTable>
    </UiTableCard>
    <WalletSheet :row="openRow" @close="openId = ''" @approve="actions.approve" @reject="actions.startReject" @suspicious="actions.toggleSuspicious" />
    <WalletRejectDialog />
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import { useWalletActions } from '@/components/admin/wallets/useWalletActions'
import { pendingApprovals } from '@/adminDemo'
import { DIRECTION_TITLE, NETWORKS, STATE_TITLE, walletRows, type WalletRow } from '@/components/admin/wallets/walletModel'
import WalletRejectDialog from '@/components/admin/wallets/WalletRejectDialog.vue'
import WalletSheet from '@/components/admin/wallets/WalletSheet.vue'
import WalletsTable from '@/components/admin/wallets/WalletsTable.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import TableFilterEmpty from '@/components/ui/TableFilterEmpty.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiFilterChips from '@/components/ui/UiFilterChips.vue'
import UiSearch from '@/components/ui/UiSearch.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { replacePageQuery } from '@/pageQuery'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useViewport } from '@/viewport'

interface Filter {
  state: string
  direction: string
  network: string
  account: string
  search: string
  shared: boolean
}

const route = useRoute()
const router = useRouter()
const demo = useAdminDemoStore()
const actions = useWalletActions()
const { mobile, tablet } = useViewport()

const filter = reactive<Filter>({
  state: typeof route.query.state === 'string' ? route.query.state : '',
  direction: typeof route.query.direction === 'string' ? route.query.direction : '',
  network: '',
  account: typeof route.query.account === 'string' ? route.query.account : '',
  search: '',
  shared: false,
})

const stateItems = (Object.keys(STATE_TITLE) as (keyof typeof STATE_TITLE)[]).map((value) => ({ title: STATE_TITLE[value], value }))
const directionItems = (Object.keys(DIRECTION_TITLE) as (keyof typeof DIRECTION_TITLE)[]).map((value) => ({ title: DIRECTION_TITLE[value], value }))

function modelOf(key: 'state' | 'direction' | 'network') {
  return computed({
    get: () => filter[key] || null,
    set: (value: string | null) => {
      filter[key] = value ?? ''
    },
  })
}

const stateModel = modelOf('state')
const directionModel = modelOf('direction')
const networkModel = modelOf('network')

const all = computed(() => walletRows(demo.world))
const pendingCount = computed(() => pendingApprovals(demo.world).wallets.length)
const openId = ref(typeof route.query.wallet === 'string' ? route.query.wallet : '')
const openRow = computed(() => all.value.find((row) => row.id === openId.value) ?? null)
const sharedAddresses = computed(() => new Set(all.value.filter((row) => row.sharedWith.length).map((row) => row.address)).size)
const accountName = computed(() => demo.account(filter.account)?.name ?? '')

const shown = computed(() => {
  const text = filter.search.trim().toLowerCase()
  const rows = all.value.filter((row: WalletRow) => (!filter.state || row.state === filter.state)
    && (!filter.direction || row.direction === filter.direction)
    && (!filter.network || row.network === filter.network)
    && (!filter.account || row.account.id === filter.account)
    && (!filter.shared || row.sharedWith.length > 0)
    && (!text || row.address.toLowerCase().includes(text) || row.account.name.toLowerCase().includes(text)))
  return filter.shared ? rows.sort((left, right) => left.address.localeCompare(right.address)) : rows
})

const chips = computed(() => [
  ...(filter.account ? [{ key: 'account', label: `Company: ${accountName.value}` }] : []),
  ...(filter.shared ? [{ key: 'shared', label: 'Shared addresses' }] : []),
])

function toggle(key: 'state', value: string): void {
  filter[key] = filter[key] === value ? '' : value
}

function removeChip(key: string): void {
  if (key === 'account') filter.account = ''
  if (key === 'shared') filter.shared = false
}

function reset(): void {
  filter.state = ''
  filter.direction = ''
  filter.network = ''
  filter.account = ''
  filter.search = ''
  filter.shared = false
}

function syncQuery(): void {
  const next: Record<string, string> = {}
  if (filter.account) next.account = filter.account
  if (openRow.value) next.wallet = openRow.value.id
  replacePageQuery(router, route, next)
}

watch([() => filter.account, () => openRow.value?.id], syncQuery)

watch(() => route.query, (query) => {
  if (route.path !== '/wallets') return
  const account = typeof query.account === 'string' ? query.account : ''
  const wallet = typeof query.wallet === 'string' ? query.wallet : ''
  if (account !== filter.account) filter.account = account
  if (wallet !== openId.value) openId.value = wallet
})
</script>

<style scoped>
.wallets__link {
  align-items: center;
  background: var(--yellow-soft);
  border-radius: 999px;
  color: var(--yellow-strong);
  display: inline-flex;
  font-size: 13px;
  font-weight: 600;
  gap: 6px;
  height: 36px;
  padding: 0 14px;
  text-decoration: none;
}

.wallets__figures {
  margin-bottom: 16px;
}

.wallets__toolbar {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 10px;
}

.wallets__search {
  flex: 1 1 260px;
  max-width: 360px;
}

.wallets__selects {
  display: grid;
  gap: 8px;
  grid-template-columns: repeat(3, 160px);
}

.wallets__chips {
  margin-bottom: 8px;
}

.wallets__count {
  color: var(--lm-muted);
  font-size: 12.5px;
  margin: 0 0 6px;
}

@media (max-width: 767px) {
  .wallets__search {
    max-width: none;
  }

  .wallets__selects {
    grid-template-columns: minmax(0, 1fr);
    width: 100%;
  }
}
</style>
