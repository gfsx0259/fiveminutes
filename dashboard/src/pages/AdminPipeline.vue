<template>
  <div class="pipeline">
    <div class="page-head pipeline__head">
      <div>
        <h1>Pipeline</h1>
        <p>Where every company is on the way from KYC to steady work, and who stopped and can be won back.</p>
      </div>
      <div class="pipeline__actions">
        <UiButton variant="outline" icon="mdi-view-column-outline" @click="editing = true">Edit stages</UiButton>
        <UiButton icon="mdi-domain-plus" @click="adding = true">Add company</UiButton>
      </div>
    </div>

    <AdminPreviewBanner />

    <PipelineFigures
      :role="role"
      :stats="stats"
      :stages="stages"
      :prospects="prospectCount"
      :stuck-only="stuckOnly"
      @toggle-stuck="stuckOnly = !stuckOnly"
      @show-stopped="showStopped"
    />

    <div class="pipeline__bar">
      <UiSegmented :model-value="type" :items="TYPE_ITEMS" @update:model-value="setType" />
      <div class="pipeline__manager">
        <UiSelect v-model="manager" :items="managerItems" placeholder="All managers" empty-label="All managers" clearable />
      </div>
      <div class="pipeline__search">
        <UiSearch v-model="search" placeholder="Company or Telegram" />
      </div>
    </div>

    <p v-if="filtersOn" class="pipeline__filtered">
      <span>Showing {{ shownCount }} of {{ cards.length }}{{ stuckOnly ? ', only stuck' : '' }}</span>
      <button type="button" @click="resetFilters">Reset filters</button>
    </p>

    <nav v-if="mobile" class="pipeline__stages" aria-label="Stages">
      <button
        v-for="column in columns"
        :key="column.stage.id"
        type="button"
        class="pipeline__stage"
        :class="{ 'pipeline__stage--on': column.stage.id === openStage }"
        @click="openStage = column.stage.id"
      >
        {{ column.stage.title }}<b>{{ column.cards.length }}</b>
      </button>
    </nav>

    <div ref="boardEl" class="pipeline__board" :class="{ 'pipeline__board--single': mobile }">
      <PipelineColumn
        v-for="column in shownColumns"
        :key="column.stage.id"
        :column="column"
        :stages="stages"
        :now="now"
        :dragging-key="draggingKey"
        :filtered="filtersOn"
        :single="mobile"
        :touch="mobile"
        :manager-label="managerLabel"
        :manager-full="managerFull"
        @open="open"
        @move="move"
        @winback="winning = $event"
        @dragstart="draggingKey = $event.key"
        @dragend="draggingKey = null"
        @drop="drop"
      />
    </div>

    <WinBackDialog :card="winning" :now="now" @close="winning = null" @save="saveWinBack" />

    <ProspectSheet
      :prospect="prospect"
      :world="demo.world"
      :now="now"
      @close="prospectId = null"
      @create="ownerFor = $event"
      @move="moveProspect"
      @manager="setProspectManager"
      @note="setProspectNote"
    />

    <CreateOwnerDialog :prospect="ownerFor" :world="demo.world" @close="ownerFor = null" @confirm="createOwner" />

    <StopReasonDialog :subject="stageMove.stopping.value" :stage-title="stageMove.stopTitle.value" @close="stageMove.stopping.value = null" @submit="stageMove.confirmStop" />

    <AddCompanyDialog :open="adding" :role="role" @close="adding = false" @added="onAdded" />

    <StagesDialog :open="editing" :role="role" :stages="stages" :counts="counts" @close="editing = false" @save="saveStages" @reset="resetToDefault" />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ROLE_PLURAL, ROLE_TITLE, type AccountRole, type DemoProspect, type DemoStage } from '@/adminDemo'
import AddCompanyDialog, { type AddedCompany } from '@/components/admin/accounts/AddCompanyDialog.vue'
import CreateOwnerDialog from '@/components/admin/pipeline/CreateOwnerDialog.vue'
import StopReasonDialog from '@/components/admin/pipeline/StopReasonDialog.vue'
import { useStageMove } from '@/components/admin/pipeline/useStageMove'
import PipelineColumn from '@/components/admin/pipeline/PipelineColumn.vue'
import PipelineFigures from '@/components/admin/pipeline/PipelineFigures.vue'
import ProspectSheet from '@/components/admin/pipeline/ProspectSheet.vue'
import StagesDialog from '@/components/admin/pipeline/StagesDialog.vue'
import WinBackDialog from '@/components/admin/pipeline/WinBackDialog.vue'
import {
  cardsOf,
  columnsOf,
  createOwnerAccount,
  FIRST_STAGE,
  indexOf,
  managerInitials,
  managerName,
  matches,
  resetStages,
  STOPPED_STAGE,
  stageIsStuck,
  statsOf,
  winBack,
  type PipelineCard,
} from '@/components/admin/pipeline/pipelineModel'
import { useNow } from '@/components/admin/accounts/useNow'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiSearch from '@/components/ui/UiSearch.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import { confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'
import { useViewport } from '@/viewport'

const TYPE_ITEMS = [
  { title: ROLE_PLURAL.partner, value: 'partner' },
  { title: ROLE_PLURAL.buyer, value: 'affiliate' },
]

const demo = useAdminDemoStore()
const session = useSessionStore()
const route = useRoute()
const router = useRouter()
const now = useNow()
const { mobile } = useViewport()

const search = ref('')
const draggingKey = ref<string | null>(null)
const winning = ref<PipelineCard | null>(null)
const prospectId = ref<string | null>(null)
const ownerFor = ref<DemoProspect | null>(null)
const editing = ref(false)
const openStage = ref(FIRST_STAGE)
const boardEl = ref<HTMLElement | null>(null)

const role = computed<AccountRole>(() => (route.query.type === 'affiliate' ? 'buyer' : 'partner'))
const type = computed(() => (role.value === 'buyer' ? 'affiliate' : 'partner'))
const stages = computed(() => demo.world.pipelines[role.value])
const me = computed(() => {
  const email = session.payload?.user?.email ?? ''
  return demo.world.managers.some((item) => item.email === email) ? email : demo.world.managers[0]?.email ?? ''
})

const manager = computed({
  get: () => (typeof route.query.manager === 'string' ? route.query.manager : ''),
  set: (value: string | null) => setQuery({ manager: value || null }),
})

const stuckOnly = computed({
  get: () => route.query.stuck === '1',
  set: (value: boolean) => setQuery({ stuck: value ? '1' : null }),
})

const adding = computed({
  get: () => route.query.add === '1',
  set: (value: boolean) => setQuery({ add: value ? '1' : null }),
})

const stageMove = useStageMove()

const managerItems = computed(() => [
  { title: 'Only mine', value: me.value },
  ...demo.world.managers.filter((item) => item.email !== me.value).map((item) => ({ title: item.name, value: item.email })),
])

const cards = computed(() => cardsOf(demo.world, role.value))
const filters = computed(() => ({ role: role.value, manager: manager.value, search: search.value }))
const visible = computed(() => cards.value.filter((card) => matches(card, filters.value)
  && (!stuckOnly.value || stageIsStuck(stages.value[indexOf(stages.value, card.stage)], card, now.value))))
const columns = computed(() => columnsOf(demo.world, role.value, cards.value, visible.value))
const shownColumns = computed(() => (mobile.value ? columns.value.filter((column) => column.stage.id === openStage.value) : columns.value))
const stats = computed(() => statsOf(demo.world, role.value, cards.value))
const shownCount = computed(() => visible.value.length)
const filtersOn = computed(() => manager.value !== '' || search.value.trim() !== '' || stuckOnly.value)
const prospectCount = computed(() => cards.value.filter((card) => card.kind === 'prospect').length)
const prospect = computed(() => demo.world.prospects.find((item) => item.id === prospectId.value) ?? null)
const counts = computed(() => {
  const result: Record<string, number> = {}
  for (const card of cards.value) result[card.stage] = (result[card.stage] ?? 0) + 1
  return result
})

watch([role, stages], () => {
  if (!stages.value.some((stage) => stage.id === openStage.value)) openStage.value = stages.value[0]?.id ?? FIRST_STAGE
}, { immediate: true })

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

function setType(value: string): void {
  setQuery({ type: value })
}

function resetFilters(): void {
  search.value = ''
  setQuery({ manager: null, stuck: null })
}

function managerLabel(email: string): string {
  return managerInitials(demo.world, email)
}

function managerFull(email: string): string {
  return managerName(demo.world, email) || 'No manager'
}

function showStopped(): void {
  openStage.value = STOPPED_STAGE
  void nextTick(() => boardEl.value?.scrollTo({ left: boardEl.value.scrollWidth, behavior: 'smooth' }))
}

function open(card: PipelineCard): void {
  if (card.kind === 'account') void router.push(`/companies?account=${card.id}&type=${type.value}`)
  else prospectId.value = card.id
}

function move(card: PipelineCard, stageId: string): void {
  if (card.kind === 'prospect' && stageId !== FIRST_STAGE) {
    showToast({ title: 'Create the owner account first', lines: ['A company in KYC moves on once it has an account.'], tone: 'error' })
    return
  }
  stageMove.request({ id: card.id, name: card.name, role: card.role, stage: card.stage }, stageId)
}

function drop(stageId: string): void {
  const card = cards.value.find((item) => item.key === draggingKey.value)
  draggingKey.value = null
  if (card) move(card, stageId)
}

function moveProspect(item: DemoProspect, stageId: string): void {
  const card = cards.value.find((entry) => entry.key === `p:${item.id}`)
  if (card) move(card, stageId)
}

function setProspectManager(item: DemoProspect, email: string): void {
  const from = managerName(demo.world, item.manager) || 'nobody'
  item.manager = email
  demo.log('accounts', `Assigned ${item.name} to ${managerName(demo.world, email)}`, { kind: 'account', id: item.id, label: item.name, path: `/pipeline?type=${type.value}` }, [{ field: 'Manager', from, to: managerName(demo.world, email) }])
  showToast('Manager changed')
}

function setProspectNote(item: DemoProspect, text: string): void {
  item.note = text
  demo.log('accounts', `Updated the note for ${item.name}`, { kind: 'account', id: item.id, label: item.name, path: `/pipeline?type=${type.value}` })
  showToast('Note saved')
}

function saveWinBack(card: PipelineCard, text: string): void {
  winBack(demo, card, text)
  winning.value = null
  showToast('Note saved to the company card')
}

function createOwner(item: DemoProspect): void {
  ownerFor.value = null
  prospectId.value = null
  const account = createOwnerAccount(demo, item, session.payload?.user?.email ?? 'admin')
  showToast({
    title: `Owner account created for ${account.name}`,
    lines: [`Invitation goes to ${account.email}`],
    action: { label: 'Open company', run: () => { void router.push(`/companies?account=${account.id}&type=${type.value}`) } },
  })
}

function onAdded(result: AddedCompany): void {
  adding.value = false
  const added = result.kind === 'prospect' ? result.prospect : result.account
  const next = added.role === 'buyer' ? 'affiliate' : 'partner'
  if (next !== type.value) setQuery({ type: next, add: null })
  if (result.kind === 'prospect') {
    openStage.value = FIRST_STAGE
    showToast({ title: `${added.name} added to KYC`, action: { label: 'Open', run: () => { prospectId.value = added.id } } })
    return
  }
  openStage.value = result.account.stage
  showToast({
    title: `Owner account created for ${added.name}`,
    lines: [`Invitation goes to ${result.account.email}`],
    action: { label: 'Open company', run: () => { void router.push(`/companies?account=${added.id}&type=${next}`) } },
  })
}

function saveStages(next: DemoStage[]): void {
  demo.world.pipelines[role.value] = next
  demo.log('settings', `Edited the ${ROLE_TITLE[role.value].toLowerCase()} pipeline stages`, null)
  editing.value = false
  showToast('Stages saved')
}

async function resetToDefault(): Promise<void> {
  const ok = await confirmAction({
    title: 'Reset stages to default?',
    text: 'Your own stages and names are removed. Companies from removed stages go back to KYC.',
    confirmLabel: 'Reset stages',
    danger: true,
  })
  if (!ok) return
  resetStages(demo.world, role.value)
  demo.log('settings', `Reset the ${ROLE_TITLE[role.value].toLowerCase()} pipeline stages to default`, null)
  editing.value = false
  showToast('Stages are back to default')
}
</script>

<style scoped>
.pipeline {
  --pl-bad: #c62d2d;
  --pl-bad-soft: #fde8e8;

  display: flex;
  flex-direction: column;
  min-width: 0;
}

.pipeline__head {
  flex-wrap: wrap;
}

.pipeline__head > div:first-child {
  flex: 1 1 320px;
}

.page-head.pipeline__head > .pipeline__actions {
  flex: 0 1 auto;
}

.pipeline__actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: flex-end;
}

.pipeline__bar {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 12px;
}

.pipeline__manager {
  width: 200px;
}

.pipeline__search {
  width: 260px;
}

.pipeline__filtered {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 13px;
  gap: 10px;
  margin: 0 0 10px;
}

.pipeline__filtered button {
  background: none;
  border: 0;
  color: var(--lm-primary);
  cursor: pointer;
  font: inherit;
  font-weight: 700;
  padding: 0;
}

.pipeline__board {
  align-items: stretch;
  display: flex;
  gap: 12px;
  height: clamp(440px, calc(100dvh - 330px), 780px);
  overflow-x: auto;
  padding-bottom: 8px;
}

.pipeline__board--single {
  height: auto;
  overflow: visible;
}

.pipeline__stages {
  display: flex;
  gap: 6px;
  margin: 0 0 10px;
  overflow-x: auto;
  padding-bottom: 4px;
  scrollbar-width: none;
}

.pipeline__stage {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  flex: 0 0 auto;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 6px;
  padding: 7px 12px;
  white-space: nowrap;
}

.pipeline__stage b {
  font-size: 12px;
}

.pipeline__stage--on {
  background: var(--lm-primary);
  border-color: var(--lm-primary);
  color: #fff;
}

@media (max-width: 767px) {
  .pipeline__manager,
  .pipeline__search {
    flex: 1 1 100%;
    width: 100%;
  }

  .pipeline__bar > :first-child {
    width: 100%;
  }

  .page-head.pipeline__head > .pipeline__actions {
    justify-content: stretch;
  }

  .pipeline__actions > * {
    flex: 1 1 auto;
  }
}
</style>
