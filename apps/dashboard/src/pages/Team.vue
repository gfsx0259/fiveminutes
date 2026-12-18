<template>
  <div class="team-page">
    <div class="page-head">
      <div>
        <h1>Team</h1>
        <p>
          Teams, people and who sees what
          <UiHint :text="`Every team sees only its own ${profile === 'buyer' ? 'leads, demands and earnings' : 'orders, leads and spend'}, and everything below it.`" />
        </p>
      </div>
      <div class="team-page__actions">
        <PeriodPicker v-if="showStats && tab === 'structure'" v-model="choice" :now="now" />
        <UiButton v-if="roster?.viewer.canBuild" variant="outline" icon="mdi-folder-plus-outline" @click="openUnit(null, viewerTeam)">
          New team
        </UiButton>
        <UiButton v-if="roster?.viewer.canBuild" icon="mdi-account-plus-outline" @click="openInvite(viewerTeam)">
          Invite person
        </UiButton>
      </div>
    </div>

    <div v-if="roster && roster.viewer.path.length" class="team-place">
      <v-icon icon="mdi-map-marker-outline" size="16" />
      <span>Your place: <strong>{{ roster.viewer.path.map((item) => item.name).join(' › ') }}</strong></span>
      <span class="team-place__hint">You see this team and everything below it</span>
    </div>

    <UiBanner
      v-if="budgetNotice"
      class="team-alert"
      :tone="budgetNotice.over ? 'danger' : 'warning'"
      icon="mdi-cash-lock"
      :title="budgetNotice.title"
      :text="budgetNotice.text"
    >
      <UiButton
        v-for="alert in budgetAlerts.filter((item) => item.team.manageable)"
        :key="alert.team.id"
        variant="outline"
        icon="mdi-cash-edit"
        @click="openBudget(alert.team)"
      >
        {{ alert.team.name }}
      </UiButton>
    </UiBanner>

    <div v-if="roster?.viewer.lead" class="team-tabs">
      <UiSegmented v-model="tab" :items="tabItems" variant="tabs" />
    </div>

    <UiCard v-if="tab === 'structure'" title="Structure" :subtitle="structureSubtitle">
      <template #actions>
        <UiSearch v-model="query" placeholder="Find a team or a person" />
      </template>

      <div v-if="isEmpty" class="team-empty">
        <v-icon icon="mdi-folder-account-outline" size="40" />
        <strong>Build your first team</strong>
        <p>Split the account into teams like Crypto or Gambling, invite people into them and give each team its own budget. Teams do not see each other's orders, leads or spend.</p>
        <div class="team-empty__actions">
          <UiButton icon="mdi-folder-plus-outline" @click="openUnit(null, viewerTeam)">New team</UiButton>
          <UiButton variant="outline" icon="mdi-account-plus-outline" @click="openInvite(viewerTeam)">Invite person</UiButton>
        </div>
      </div>

      <div v-else class="team-tree" role="treegrid">
        <div class="team-tree__row team-tree__row--head" :class="{ 'team-tree__row--stats': showStats }">
          <span>Name</span>
          <span class="team-tree__role">Role</span>
          <template v-if="showStats">
            <span class="team-tree__num">Leads</span>
            <span class="team-tree__num">{{ statLabels.money }}</span>
            <span class="team-tree__num team-tree__num--approved">{{ statLabels.wins }}</span>
            <span class="team-tree__num team-tree__num--rate">{{ statLabels.rate }}</span>
          </template>
          <span class="team-tree__budget">{{ roster?.hasBudget ? 'Budget' : 'Balance' }}</span>
          <span />
        </div>

        <div
          v-for="row in visibleRows"
          :key="row.key"
          class="team-tree__row"
          :class="[`team-tree__row--${row.kind}`, { 'team-tree__row--stats': showStats, 'team-tree__row--match': matches(row) && query }]"
          role="row"
        >
          <span class="team-tree__name" :style="{ paddingLeft: `${row.depth * 22}px` }">
            <button
              v-if="row.expandable"
              type="button"
              class="team-tree__toggle"
              :aria-label="collapsed.has(row.key) ? 'Expand' : 'Collapse'"
              @click="toggle(row.key)"
            >
              <v-icon :icon="collapsed.has(row.key) ? 'mdi-chevron-right' : 'mdi-chevron-down'" size="18" />
            </button>
            <span v-else class="team-tree__toggle-space" />
            <v-icon :icon="iconOf(row)" size="18" class="team-tree__icon" />
            <span class="team-tree__label">
              <strong v-if="row.kind !== 'person'">{{ row.label }}</strong>
              <span v-else class="team-tree__person" :title="row.label">{{ row.label }}</span>
              <small v-if="row.kind === 'person' && row.role" class="team-tree__role-inline">{{ row.role }}</small>
              <span v-if="row.self" class="team-you">you</span>
              <StatusChip v-if="row.member?.status === 'invited'" status="pending" :label="inviteLabel(row.member)" />
              <StatusChip v-if="row.member?.status === 'expired'" status="rejected" label="Invite expired" />
              <button v-if="row.member?.status === 'expired' && row.member.manageable" type="button" class="team-tree__resend" @click="renew(row.member)">
                <v-icon icon="mdi-email-sync-outline" size="14" />Resend
              </button>
              <small v-if="row.kind !== 'person'">{{ row.caption }}</small>
            </span>
          </span>
          <span class="team-tree__role" :title="row.rights">{{ row.role }}</span>
          <template v-if="showStats">
            <span class="team-tree__num" data-label="Leads">{{ row.stats ? row.stats.leads.toLocaleString('en-US') : '—' }}</span>
            <span class="team-tree__num" :data-label="statLabels.money" :title="row.stats ? dollars(row.stats.money) : undefined">{{ row.stats ? wholeDollars(row.stats.money) : '—' }}</span>
            <span class="team-tree__num team-tree__num--approved" :data-label="statLabels.wins">{{ row.stats ? row.stats.wins.toLocaleString('en-US') : '—' }}</span>
            <span class="team-tree__num team-tree__num--rate" :data-label="statLabels.rate">{{ row.stats && row.stats.rate !== null ? percent(row.stats.rate) : '—' }}</span>
          </template>
          <span class="team-tree__budget">
            <template v-if="row.team?.budget">
              <template v-if="row.team.budget.budgetCents !== null">
                <span class="team-tree__budget-top">
                  <span class="team-budget-bar">
                    <span class="team-budget-bar__fill" :class="`team-budget-bar__fill--${budgetTone(row.team.budget)}`" :style="{ width: `${Math.min(100, row.team.budget.usedPercent ?? 0)}%` }" />
                  </span>
                  <b :class="`team-tree__tone--${budgetTone(row.team.budget)}`">{{ row.team.budget.usedPercent ?? 0 }}%</b>
                </span>
                <small :title="`${cents(row.team.budget.leftCents)} left of ${cents(row.team.budget.budgetCents)}${periodSuffix(row.team.budget.period)}`">
                  {{ whole(row.team.budget.leftCents) }} left of {{ compact(row.team.budget.budgetCents) }}{{ periodShort(row.team.budget.period) }}
                </small>
              </template>
              <span v-else class="team-tree__nolimit">
                <small>No limit · {{ whole(row.team.budget.spentCents + row.team.budget.reservedCents) }} used</small>
                <button v-if="row.team.manageable" type="button" class="team-tree__setlimit" @click="openBudget(row.team)">Set limit</button>
              </span>
            </template>
            <small v-else-if="row.kind === 'account' && balance !== null">Balance {{ whole(balance) }}</small>
          </span>
          <span class="team-tree__actions">
            <UiActionMenu v-if="actionsOf(row).length" :items="actionsOf(row)" :menu-min-width="220" @select="act(row, $event)">
              <template #activator="{ menuProps }">
                <button type="button" class="team-tree__more" v-bind="menuProps" aria-label="Actions">
                  <v-icon icon="mdi-dots-horizontal" size="18" />
                </button>
              </template>
            </UiActionMenu>
          </span>
        </div>

        <div v-if="!team.loading && visibleRows.length === 0" class="team-tree__nothing">Nothing matches “{{ query }}”</div>
      </div>
    </UiCard>

    <UiCard v-else title="Activity" subtitle="Who changed what in the teams you lead, newest first">
      <template #actions>
        <UiSegmented v-model="activityKind" :items="activityKinds" />
      </template>
      <div v-if="activityLoading" class="team-activity__loading">
        <div v-for="index in 6" :key="index" class="team-activity__item">
          <UiSkeleton width="18px" height="18px" radius="6px" />
          <div class="team-activity__text"><UiSkeleton width="55%" /><UiSkeleton width="30%" height="11px" class="mt-2" /></div>
        </div>
      </div>
      <UiEmpty
        v-else-if="activityDays.length === 0"
        icon="mdi-history"
        :title="events.length ? 'Nothing of this kind yet' : 'Nothing happened yet'"
        text="New teams, invites, budget changes and orders show up here."
        compact
        plain
      />
      <template v-else>
        <section v-for="group in activityDays" :key="group.title" class="team-activity__day">
          <h3>{{ group.title }}</h3>
          <ul class="team-activity">
            <li v-for="entry in group.entries" :key="entry.key" class="team-activity__item" :data-kind="kindOf(entry.action)">
              <span class="team-activity__icon"><v-icon :icon="eventIcon(entry.action)" size="16" /></span>
              <div class="team-activity__text">
                <span>
                  <strong>{{ entry.label }}</strong>
                  · {{ entry.summary }}
                </span>
                <small>{{ entry.actor }} · {{ entry.time }}</small>
              </div>
            </li>
          </ul>
        </section>
        <div v-if="activityHidden > 0" class="team-activity__more">
          <UiButton variant="outline" icon="mdi-chevron-down" @click="activityLimit += 60">Show more · {{ activityHidden.toLocaleString('en-US') }} left</UiButton>
        </div>
      </template>
    </UiCard>

    <TeamMemberDialog v-if="roster" v-model="memberOpen" :roster="roster" :member="editingMember" :team="targetTeam" @saved="onMemberSaved" />
    <TeamUnitDialog v-if="roster" v-model="unitOpen" :roster="roster" :team="editingUnit" :parent="targetTeam" @saved="reload" />
    <TeamBudgetDialog v-if="budgetUnit" v-model="budgetOpen" :team="budgetUnit" @saved="reload" />
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useLoadErrorToast } from '@/composables/useLoadErrorToast'
import { useRoute, useRouter } from 'vue-router'
import { api, apiDelete, apiPost } from '@/api'
import PeriodPicker from '@/components/PeriodPicker.vue'
import StatusChip from '@/components/StatusChip.vue'
import TeamBudgetDialog from '@/components/TeamBudgetDialog.vue'
import TeamMemberDialog from '@/components/TeamMemberDialog.vue'
import TeamUnitDialog from '@/components/TeamUnitDialog.vue'
import UiActionMenu, { type UiActionMenuItem } from '@/components/ui/UiActionMenu.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiCard from '@/components/ui/UiCard.vue'
import UiSearch from '@/components/ui/UiSearch.vue'
import UiBanner from '@/components/ui/UiBanner.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiHint from '@/components/ui/UiHint.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSkeleton from '@/components/ui/UiSkeleton.vue'
import { askConfirm, confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { usePeriodChoice } from '@/composables/usePeriod'
import { dayTitle } from '@/dates'
import { orderDisplayId } from '@/orderDisplay'
import { copyText } from '@/copyText'
import { compactDollars, dollars, wholeDollars } from '@/money'
import { between, choicePeriodOf, percent, purchasesOf, timeOf, totalsOf, type Purchase } from '@/purchases'
import { supplyTotalsOf } from '@/supply'
import { purchaseStats, supplyStats, TEAM_STAT_LABELS, type TeamRowStats } from '@/teamStats'
import { useLeadStore } from '@/stores/leads'
import { useMarketStore } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { useTeamStore } from '@/stores/team'
import { budgetTone, roleOf, subtreeOf, type BudgetPeriodId, type TeamEvent, type TeamMember, type TeamUnit } from '@/team'

interface TreeRow {
  key: string
  kind: 'account' | 'team' | 'person'
  depth: number
  label: string
  caption: string
  role: string
  rights: string
  self: boolean
  team: TeamUnit | null
  member: TeamMember | null
  stats: TeamRowStats | null
  expandable: boolean
  parents: string[]
}

const session = useSessionStore()
const team = useTeamStore()
const leadStore = useLeadStore()
const market = useMarketStore()

const tabItems = [
  { title: 'Structure', value: 'structure' },
  { title: 'Activity', value: 'activity' },
]

const error = ref('')
useLoadErrorToast(computed(() => error.value || team.error), () => {
  error.value = ''
  return team.load()
})
const tab = ref<'structure' | 'activity'>('structure')
const query = ref('')
const choice = usePeriodChoice()
const activityKind = ref<'all' | 'people' | 'budget' | 'orders'>('all')
const activityLimit = ref(60)
const activityKinds = [
  { title: 'All', value: 'all' },
  { title: 'People and teams', value: 'people' },
  { title: 'Budgets', value: 'budget' },
  { title: 'Orders', value: 'orders' },
]
const now = ref(Date.now())
const collapsed = ref(new Set<string>())
const memberOpen = ref(false)
const unitOpen = ref(false)
const budgetOpen = ref(false)
const editingMember = ref<TeamMember | null>(null)
const editingUnit = ref<TeamUnit | null>(null)
const budgetUnit = ref<TeamUnit | null>(null)
const targetTeam = ref<string | null>(null)
const events = ref<TeamEvent[]>([])
const activityLoading = ref(false)
let clock: ReturnType<typeof setInterval> | undefined

const roster = computed(() => team.roster)
const viewerTeam = computed(() => roster.value?.viewer.teamId ?? null)
const showStats = computed(() => session.can('reports.view'))
const balance = computed(() => session.payload?.user?.balanceCents ?? null)
const myEmail = computed(() => session.payload?.member?.email ?? session.payload?.user?.email ?? '')
const isEmpty = computed(() => Boolean(roster.value && roster.value.viewer.teamId === null && roster.value.teams.length === 0 && roster.value.members.length === 0))

const period = computed(() => choicePeriodOf(choice.value, now.value))
const purchases = computed((): Purchase[] => between(
  purchasesOf(leadStore.leads, market.orders, market.presets),
  period.value.from,
  period.value.to,
))
const profile = computed(() => roster.value?.profile ?? (session.payload?.user?.role === 'buyer' ? 'buyer' : 'partner'))
const statLabels = computed(() => TEAM_STAT_LABELS[profile.value])
const markup = computed(() => session.payload?.user?.organization?.markupPercent ?? 10)
const supplied = computed(() => leadStore.counted.filter((lead) => {
  const at = Date.parse(lead.createdAt)
  return at >= period.value.from && at < period.value.to
}))
const orderTeam = computed(() => new Map(market.orders.map((order) => [order.id, order.teamId ?? null])))
const orderOpener = computed(() => new Map(market.orders.map((order) => [order.id, order.openedBy ?? null])))

const structureSubtitle = computed(() => showStats.value
  ? `${period.value.title} · sums include every team below`
  : 'Teams and people you can see')

function teamStats(unit: TeamUnit): TeamRowStats {
  const ids = subtreeOf(roster.value?.teams ?? [], unit.id)
  if (profile.value === 'buyer') {
    return supplyStats(supplyTotalsOf(supplied.value.filter((lead) => ids.has(lead.teamId ?? '')), markup.value))
  }
  return purchaseStats(totalsOf(purchases.value.filter((purchase) => ids.has(orderTeam.value.get(purchase.lead.orderId ?? '') ?? ''))))
}

function personStats(email: string): TeamRowStats | null {
  if (profile.value === 'buyer') {
    return null
  }
  return purchaseStats(totalsOf(purchases.value.filter((purchase) => orderOpener.value.get(purchase.lead.orderId ?? '') === email)))
}

function accountStats(): TeamRowStats {
  return profile.value === 'buyer'
    ? supplyStats(supplyTotalsOf(supplied.value, markup.value))
    : purchaseStats(totalsOf(purchases.value))
}

function roleLabel(member: TeamMember): string {
  const role = roster.value ? roleOf(roster.value.roles, member.permissions) : null
  return role?.label ?? `Custom · ${member.permissions.length} rights`
}

function rightsOf(member: TeamMember): string {
  const labels = new Map(roster.value?.permissions.map((permission) => [permission.id, permission.label]) ?? [])
  return member.permissions.map((permission) => labels.get(permission) ?? permission).join(', ')
}

function personRow(member: TeamMember, depth: number, parents: string[]): TreeRow {
  return {
    key: `person:${member.id}`,
    kind: 'person',
    depth,
    label: member.email,
    caption: '',
    role: roleLabel(member),
    rights: rightsOf(member),
    self: member.email === myEmail.value,
    team: null,
    member,
    stats: showStats.value ? personStats(member.email) : null,
    expandable: false,
    parents,
  }
}

function teamRows(unit: TeamUnit, depth: number, parents: string[]): TreeRow[] {
  const all = roster.value
  if (!all) return []
  const key = `team:${unit.id}`
  const people = all.members.filter((member) => member.teamId === unit.id)
  const children = all.teams.filter((child) => child.parentId === unit.id)
  const inside = [...parents, key]
  const total = subtreeOf(all.teams, unit.id)
  const headcount = all.members.filter((member) => member.teamId !== null && total.has(member.teamId)).length
  return [
    {
      key,
      kind: 'team',
      depth,
      label: unit.name,
      caption: `${headcount} ${headcount === 1 ? 'person' : 'people'}${children.length ? ` · ${children.length} sub-team${children.length === 1 ? '' : 's'}` : ''}`,
      role: '',
      rights: '',
      self: false,
      team: unit,
      member: null,
      stats: showStats.value ? teamStats(unit) : null,
      expandable: people.length + children.length > 0,
      parents,
    },
    ...people.map((member) => personRow(member, depth + 1, inside)),
    ...children.flatMap((child) => teamRows(child, depth + 1, inside)),
  ]
}

const rows = computed((): TreeRow[] => {
  const all = roster.value
  if (!all) return []
  const own = all.viewer.teamId ? all.teams.find((unit) => unit.id === all.viewer.teamId) : null
  if (own) {
    return teamRows(own, 0, [])
  }
  const key = 'account'
  return [
    {
      key,
      kind: 'account',
      depth: 0,
      label: 'Whole account',
      caption: all.owner.email,
      role: '',
      rights: '',
      self: false,
      team: null,
      member: null,
      stats: showStats.value ? accountStats() : null,
      expandable: true,
      parents: [],
    },
    {
      key: 'owner',
      kind: 'person',
      depth: 1,
      label: all.owner.email,
      caption: '',
      role: 'Owner',
      rights: 'Every action and the whole team',
      self: all.viewer.realOwner,
      team: null,
      member: null,
      stats: showStats.value ? personStats(all.owner.email) : null,
      expandable: false,
      parents: [key],
    },
    ...all.members.filter((member) => member.teamId === null).map((member) => personRow(member, 1, [key])),
    ...all.teams.filter((unit) => unit.parentId === null).flatMap((unit) => teamRows(unit, 1, [key])),
  ]
})

function matches(row: TreeRow): boolean {
  const needle = query.value.trim().toLowerCase()
  return needle === '' || row.label.toLowerCase().includes(needle)
}

const visibleRows = computed(() => {
  const needle = query.value.trim().toLowerCase()
  if (needle !== '') {
    const keep = new Set<string>()
    for (const row of rows.value) {
      if (matches(row)) {
        keep.add(row.key)
        row.parents.forEach((parent) => keep.add(parent))
      }
    }
    return rows.value.filter((row) => keep.has(row.key))
  }
  return rows.value.filter((row) => row.parents.every((parent) => !collapsed.value.has(parent)))
})

function toggle(key: string): void {
  const next = new Set(collapsed.value)
  if (next.has(key)) {
    next.delete(key)
  } else {
    next.add(key)
  }
  collapsed.value = next
}

function iconOf(row: TreeRow): string {
  if (row.kind === 'account') return 'mdi-domain'
  if (row.kind === 'team') return collapsed.value.has(row.key) ? 'mdi-folder-outline' : 'mdi-folder-open-outline'
  return row.role === 'Owner' ? 'mdi-crown-outline' : 'mdi-account-outline'
}

function cents(value: number | null | undefined): string {
  return dollars((value ?? 0) / 100)
}

function whole(value: number | null | undefined): string {
  return wholeDollars((value ?? 0) / 100)
}

function compact(value: number | null | undefined): string {
  return compactDollars((value ?? 0) / 100)
}

function periodShort(value: BudgetPeriodId): string {
  return value === 'month' ? ' / mo' : value === 'week' ? ' / wk' : ''
}

function periodSuffix(value: BudgetPeriodId): string {
  return value === 'month' ? ' this month' : value === 'week' ? ' this week' : ''
}

function day(iso: string | null): string {
  return iso ? new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }) : ''
}

function inviteLabel(member: TeamMember): string {
  return member.expiresAt ? `Invited · until ${day(member.expiresAt)}` : 'Invited'
}

function actionsOf(row: TreeRow): UiActionMenuItem[] {
  if (row.kind === 'team' && row.team) {
    return [
      ...(row.team.canBuild ? [
        { id: 'invite', title: 'Invite person here', icon: 'mdi-account-plus-outline' },
        { id: 'subteam', title: 'Add sub-team', icon: 'mdi-folder-plus-outline' },
      ] : []),
      ...(profile.value === 'buyer' ? [{ id: 'team-id', title: 'Copy team ID for leads', icon: 'mdi-identifier' }] : []),
      ...(row.team.manageable && roster.value?.hasBudget ? [{ id: 'budget', title: 'Budget', icon: 'mdi-cash-multiple' }] : []),
      ...(row.team.manageable ? [
        { id: 'edit', title: 'Rename or move', icon: 'mdi-pencil-outline' },
        { id: 'delete', title: 'Delete team', icon: 'mdi-delete-outline' },
      ] : []),
    ]
  }
  if (row.kind === 'account' && roster.value?.viewer.canBuild) {
    return [
      { id: 'invite', title: 'Invite person here', icon: 'mdi-account-plus-outline' },
      { id: 'subteam', title: 'Add team', icon: 'mdi-folder-plus-outline' },
    ]
  }
  if (row.kind === 'person' && row.member) {
    const member = row.member
    return [
      ...(member.signUpUrl && member.status === 'invited' ? [{ id: 'link', title: 'Copy sign-up link', icon: 'mdi-link-variant' }] : []),
      ...(member.manageable && member.status !== 'active' ? [{ id: 'renew', title: 'Send the invite again', icon: 'mdi-email-sync-outline' }] : []),
      ...(member.manageable ? [
        { id: 'access', title: 'Access and team', icon: 'mdi-shield-account-outline' },
        { id: 'remove', title: member.status === 'active' ? 'Remove from team' : 'Revoke invite', icon: 'mdi-account-remove-outline' },
      ] : []),
      ...(roster.value?.viewer.realOwner && member.status === 'active' ? [{ id: 'owner', title: 'Make account owner', icon: 'mdi-crown-outline' }] : []),
    ]
  }
  return []
}

function openInvite(teamId: string | null): void {
  editingMember.value = null
  targetTeam.value = teamId
  memberOpen.value = true
}

function openUnit(unit: TeamUnit | null, parentId: string | null): void {
  editingUnit.value = unit
  targetTeam.value = parentId
  unitOpen.value = true
}

async function act(row: TreeRow, action: string): Promise<void> {
  const unit = row.team
  const member = row.member
  if (action === 'invite') openInvite(unit?.id ?? null)
  if (action === 'subteam') openUnit(null, unit?.id ?? null)
  if (action === 'edit' && unit) openUnit(unit, unit.parentId)
  if (action === 'team-id' && unit && await copyText(unit.id)) showToast(`Team ID of ${unit.name} copied, send it as team_id`)
  if (action === 'budget' && unit) openBudget(unit)
  if (action === 'delete' && unit) await removeUnit(unit)
  if (action === 'access' && member) {
    editingMember.value = member
    memberOpen.value = true
  }
  if (action === 'link' && member?.signUpUrl && await copyText(member.signUpUrl)) showToast('Sign-up link copied')
  if (action === 'renew' && member) await renew(member)
  if (action === 'remove' && member) await removeMember(member)
  if (action === 'owner' && member) await handOver(member)
}

async function guarded(action: () => Promise<unknown>, done: string, failed: string): Promise<void> {
  try {
    await action()
    showToast(done)
    await reload()
  } catch (err) {
    error.value = err instanceof Error ? err.message : failed
  }
}

async function removeUnit(unit: TeamUnit): Promise<void> {
  const sure = await confirmAction({
    title: `Delete ${unit.name}?`,
    text: 'Its orders move one level up. A team with people or sub-teams cannot be deleted.',
    confirmLabel: 'Delete team',
    danger: true,
  })
  if (sure) await guarded(() => apiDelete(`/team/units/${unit.id}`), 'Team deleted', 'Failed to delete the team')
}

async function removeMember(member: TeamMember): Promise<void> {
  const active = member.status === 'active'
  const sure = await confirmAction({
    title: active ? `Remove ${member.email}?` : `Revoke the invite for ${member.email}?`,
    text: active ? 'The person loses access to this account right away. Their orders stay with the team.' : 'The sign-up link stops working.',
    confirmLabel: active ? 'Remove' : 'Revoke',
    danger: true,
  })
  if (sure) await guarded(() => apiDelete(`/team/${member.id}`), active ? 'Person removed' : 'Invite revoked', 'Failed to remove the person')
}

async function renew(member: TeamMember): Promise<void> {
  await guarded(() => apiPost(`/team/${member.id}/renew`, {}), `Invite sent again to ${member.email}`, 'Failed to send the invite')
}

async function handOver(member: TeamMember): Promise<void> {
  const answer = await askConfirm({
    title: `Make ${member.email} the owner?`,
    text: 'They get the whole account: every team, the wallet and the right to hand it over again. You cannot undo this yourself.',
    confirmLabel: 'Hand over',
    danger: true,
    choices: [
      { value: 'keep', label: 'Stay as a lead of the whole account', hint: 'You keep every right except ownership' },
      { value: 'leave', label: 'Leave the account', hint: 'Your login stops opening this account' },
    ],
  })
  if (answer === null) return
  try {
    await apiPost('/team/owner', { member_id: member.id, keep_former_owner: answer === 'keep' })
    showToast(`${member.email} is the owner now`)
    await session.load()
    await reload()
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to hand over the account'
  }
}

async function onMemberSaved(member: TeamMember): Promise<void> {
  if (editingMember.value) {
    showToast('Access saved')
  } else if (member.signUpUrl && await copyText(member.signUpUrl)) {
    showToast(`Invite emailed to ${member.email}, link copied`)
  } else {
    showToast(`Invite emailed to ${member.email}`)
  }
  await reload()
}

function detail(event: TeamEvent, key: string): string {
  const value = event.details[key]
  return value === null || value === undefined ? '' : String(value)
}

function centsDetail(event: TeamEvent, key: string): string {
  const value = event.details[key]
  return typeof value === 'number' ? cents(value) : 'no limit'
}

function eventSummary(event: TeamEvent): string {
  switch (event.action) {
    case 'team.created': return `${detail(event, 'team')} in ${detail(event, 'inside')}`
    case 'team.renamed': return `${detail(event, 'from')} → ${detail(event, 'to')}`
    case 'team.moved': return `${detail(event, 'team')}: ${detail(event, 'from')} → ${detail(event, 'to')}`
    case 'team.deleted': return `${detail(event, 'team')}, its work moved to ${detail(event, 'ordersMovedTo')}`
    case 'person.invited': return `${detail(event, 'email')} to ${detail(event, 'team')}`
    case 'person.changed': return `${detail(event, 'email')}: ${detail(event, 'from')} → ${detail(event, 'to')}`
    case 'person.removed': return `${detail(event, 'email')} from ${detail(event, 'team')}`
    case 'owner.changed': return `${detail(event, 'from')} → ${detail(event, 'to')}, former owner ${detail(event, 'formerOwner')}`
    case 'budget.changed': return `${detail(event, 'team')}: ${centsDetail(event, 'budgetCents')}${periodSuffix(detail(event, 'period') as BudgetPeriodId)}`
    case 'budget.alert': return `${detail(event, 'team')} used ${detail(event, 'threshold')}%: ${centsDetail(event, 'usedCents')} of ${centsDetail(event, 'budgetCents')}`
    case 'order.opened': return `${orderDisplayId(detail(event, 'order'))}, ${detail(event, 'volume')} leads`
    case 'order.moved': return `${orderDisplayId(detail(event, 'order'))}: ${detail(event, 'from') || 'Whole account'} → ${detail(event, 'to') || 'Whole account'}`
    case 'demand.opened': return `${orderDisplayId(detail(event, 'demand'))}, ${detail(event, 'volume')} leads`
    case 'demand.moved': return `${orderDisplayId(detail(event, 'demand'))}: ${detail(event, 'from') || 'Whole account'} → ${detail(event, 'to') || 'Whole account'}`
    case 'data.exported': return `${detail(event, 'rows')} rows of ${detail(event, 'kind')}`
    default: return detail(event, 'email')
  }
}

function kindOf(action: string): 'people' | 'budget' | 'orders' {
  if (action.startsWith('budget.')) return 'budget'
  if (action.startsWith('order.') || action.startsWith('demand.') || action.startsWith('data.')) return 'orders'
  return 'people'
}

interface ActivityEntry {
  key: string
  action: string
  label: string
  summary: string
  actor: string
  time: string
  count: number
  day: string
}

const shownEvents = computed(() => events.value.filter((event) => activityKind.value === 'all' || kindOf(event.action) === activityKind.value))

const activityEntries = computed((): ActivityEntry[] => {
  const entries: ActivityEntry[] = []
  for (const event of shownEvents.value) {
    const at = Date.parse(event.at)
    const day = dayTitle(at, now.value)
    const last = entries.at(-1)
    if (last && last.action === event.action && last.actor === event.actor && last.day === day && (event.action === 'order.opened' || event.action === 'demand.opened')) {
      last.count += 1
      last.summary = event.action === 'order.opened' ? `${last.count} orders` : `${last.count} demands`
      last.time = `${timeOf(at)}–${last.time.split('–').at(-1)}`
      continue
    }
    entries.push({ key: event.id, action: event.action, label: event.label, summary: eventSummary(event), actor: event.actor, time: timeOf(at), count: 1, day })
  }
  return entries
})

const activityHidden = computed(() => Math.max(0, activityEntries.value.length - activityLimit.value))

const activityDays = computed(() => {
  const days: { title: string, entries: ActivityEntry[] }[] = []
  for (const entry of activityEntries.value.slice(0, activityLimit.value)) {
    const last = days.at(-1)
    if (last && last.title === entry.day) {
      last.entries.push(entry)
    } else {
      days.push({ title: entry.day, entries: [entry] })
    }
  }
  return days
})

const budgetAlerts = computed(() => (roster.value?.teams ?? [])
  .filter((unit) => unit.budget?.budgetCents !== null && unit.budget?.budgetCents !== undefined && (unit.budget.usedPercent ?? 0) >= 80)
  .sort((left, right) => (right.budget?.usedPercent ?? 0) - (left.budget?.usedPercent ?? 0))
  .slice(0, 3)
  .map((unit) => {
    const budget = unit.budget!
    const used = budget.usedPercent ?? 0
    return {
      team: unit,
      used,
      left: `${whole(budget.leftCents)} left${periodSuffix(budget.period)}`,
      over: used >= 100,
      title: used >= 100 ? `${unit.name} has used its whole budget` : `${unit.name} has used ${used}% of its budget`,
      text: `${whole(budget.leftCents)} left of ${whole(budget.budgetCents)}${periodSuffix(budget.period)}. ${used >= 100 ? 'The team cannot open new orders until you raise the budget or the period starts again.' : 'The team cannot open an order that does not fit what is left.'}`,
    }
  }))

const budgetNotice = computed(() => {
  const alerts = budgetAlerts.value
  if (!alerts.length) return null
  const over = alerts.some((alert) => alert.over)
  return {
    over,
    title: alerts.length === 1 ? alerts[0]!.title : `${alerts.length} teams are close to their budget`,
    text: `${alerts.map((alert) => `${alert.team.name} ${alert.used}%, ${alert.left}`).join(' · ')}. A team cannot open an order that does not fit what is left.`,
  }
})

function openBudget(unit: TeamUnit): void {
  budgetUnit.value = unit
  budgetOpen.value = true
}

function eventIcon(action: string): string {
  if (action.startsWith('team.')) return 'mdi-folder-outline'
  if (action.startsWith('budget.')) return 'mdi-cash-multiple'
  if (action.startsWith('order.')) return 'mdi-clipboard-text-outline'
  if (action.startsWith('demand.')) return 'mdi-layers-outline'
  if (action.startsWith('owner.')) return 'mdi-crown-outline'
  if (action.startsWith('data.')) return 'mdi-download'
  return 'mdi-account-outline'
}

async function loadEvents(): Promise<void> {
  activityLoading.value = true
  try {
    const response = await api('/team/events')
    events.value = response.ok ? (await response.json() as { events: TeamEvent[] }).events : []
  } finally {
    activityLoading.value = false
  }
}

async function reload(): Promise<void> {
  now.value = Date.now()
  await Promise.all([
    team.load(),
    ...(showStats.value ? [leadStore.load(), ...(profile.value === 'partner' ? [market.loadOrders()] : [])] : []),
    ...(tab.value === 'activity' ? [loadEvents()] : []),
  ])
}

watch(tab, (value) => {
  if (value === 'activity') void loadEvents()
})

watch(activityKind, () => {
  activityLimit.value = 60
})

const route = useRoute()
const router = useRouter()

watch(() => [route.query.invite, roster.value] as const, ([invite, loaded]) => {
  if (invite !== '1' || !loaded) return
  void router.replace({ query: {} })
  if (loaded.viewer.canBuild) openInvite(viewerTeam.value)
}, { immediate: true })

watch(
  () => session.hasTeams,
  (ready) => {
    if (ready) {
      void reload()
    }
  },
  { immediate: true },
)

clock = setInterval(() => { now.value = Date.now() }, 60_000)
onBeforeUnmount(() => {
  if (clock) clearInterval(clock)
})
</script>

<style scoped>
.team-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.team-page__actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.team-place {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 12px;
  color: var(--lm-primary-deep);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 8px;
  padding: 10px 14px;
}

.team-place__hint {
  color: var(--lm-muted);
}

.team-tabs {
  display: flex;
}

.team-empty {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 40px 16px;
  text-align: center;
}

.team-empty strong {
  color: var(--lm-ink, inherit);
  font-size: 16px;
}

.team-empty p {
  max-width: 520px;
}

.team-empty__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  justify-content: center;
}

.team-tree {
  container-type: inline-size;
  display: flex;
  flex-direction: column;
}

.team-tree__row {
  align-items: center;
  border-bottom: 1px solid var(--lm-border);
  column-gap: 20px;
  display: grid;
  font-size: 14px;
  grid-template-columns: minmax(240px, 2.4fr) minmax(88px, 0.8fr) minmax(220px, 1.8fr) 32px;
  min-height: 52px;
  padding: 8px 12px;
}

.team-tree__row--stats {
  grid-template-columns:
    minmax(220px, 2.4fr) minmax(72px, 0.7fr) minmax(56px, 0.6fr) minmax(84px, 0.9fr)
    minmax(64px, 0.6fr) minmax(52px, 0.5fr) minmax(220px, 1.8fr) 32px;
}

.team-tree__row--head {
  background: var(--lm-lavender);
  border-bottom: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.02em;
  min-height: 38px;
}

.team-tree__row--head .team-tree__role {
  font-size: inherit;
  font-weight: inherit;
}

.team-tree__row--account {
  background: color-mix(in srgb, var(--lm-lavender) 45%, transparent);
}

.team-tree__row--match .team-tree__label {
  background: color-mix(in srgb, var(--lm-primary) 10%, transparent);
  border-radius: 6px;
}

.team-tree__name {
  align-items: center;
  display: flex;
  gap: 6px;
  min-width: 0;
}

.team-tree__toggle,
.team-tree__more {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 6px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  height: 24px;
  justify-content: center;
  padding: 0;
  width: 24px;
}

.team-tree__toggle:hover,
.team-tree__more:hover {
  background: var(--lm-lavender);
  color: var(--lm-primary);
}

.team-tree__toggle-space {
  display: inline-block;
  flex: 0 0 24px;
}

.team-tree__icon {
  color: var(--lm-primary);
  flex: 0 0 auto;
}

.team-tree__label {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 4px 8px;
  min-width: 0;
  padding: 1px 4px;
}

.team-tree__label strong {
  font-weight: 650;
}

.team-tree__role-inline {
  display: none;
}

.team-tree__person {
  max-width: 100%;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.team-tree__label small {
  color: var(--lm-muted);
  font-size: 12px;
}

.team-tree__role {
  color: var(--lm-muted);
  font-size: 13px;
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.team-tree__num {
  font-variant-numeric: tabular-nums;
  min-width: 0;
  overflow: hidden;
  text-align: right;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.team-tree__row--account .team-tree__num {
  font-weight: 650;
}

.team-tree__budget {
  border-left: 1px solid var(--lm-border);
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  padding-left: 16px;
}

.team-tree__row--head .team-tree__budget {
  border-left-color: transparent;
}

.team-tree__budget small {
  line-height: 1.3;
}

.team-tree__budget-top {
  align-items: center;
  display: flex;
  gap: 10px;
}

.team-tree__budget-top .team-budget-bar {
  flex: 1 1 auto;
}

.team-tree__budget-top b {
  flex: 0 0 auto;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  min-width: 34px;
  text-align: right;
}

.team-tree__budget small {
  color: var(--lm-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.team-tree__tone--warn {
  color: #b7791f;
}

.team-tree__tone--over {
  color: #c2405f;
}

.team-tree__actions {
  display: flex;
  justify-content: flex-end;
}

.team-tree__nothing {
  color: var(--lm-muted);
  padding: 24px 8px;
  text-align: center;
}

.team-budget-bar {
  background: var(--lm-border);
  border-radius: 999px;
  display: block;
  height: 6px;
  overflow: hidden;
}

.team-budget-bar__fill {
  background: var(--lm-primary);
  border-radius: 999px;
  display: block;
  height: 100%;
}

.team-budget-bar__fill--warn {
  background: #e0a526;
}

.team-budget-bar__fill--over {
  background: #c2405f;
}

.team-you {
  background: var(--lm-lavender);
  border-radius: 6px;
  color: var(--lm-primary-deep);
  font-size: 11px;
  font-weight: 600;
  padding: 1px 6px;
}

.team-activity {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 0;
  padding: 0;
}

.team-activity__item {
  align-items: flex-start;
  border-bottom: 1px solid var(--lm-border);
  display: flex;
  gap: 10px;
  padding: 10px 4px;
}

.team-activity__text {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 13px;
}

.team-activity__text small {
  color: var(--lm-muted);
  font-size: 12px;
}

.team-alert {
  margin-bottom: 12px;
}

.team-tree__resend,
.team-tree__setlimit {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 12px;
  font-weight: 700;
  gap: 4px;
  padding: 2px 6px;
}

.team-tree__resend:hover,
.team-tree__setlimit:hover {
  background: var(--lm-lavender);
}

.team-tree__nolimit {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 2px 6px;
}

.team-activity__day h3 {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.03em;
  margin: 14px 0 4px;
  text-transform: uppercase;
}

.team-activity__day:first-child h3 {
  margin-top: 0;
}

.team-activity__icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 8px;
  color: var(--lm-primary);
  display: inline-flex;
  flex: 0 0 30px;
  height: 30px;
  justify-content: center;
}

.team-activity__item[data-kind='budget'] .team-activity__icon {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.team-activity__item[data-kind='orders'] .team-activity__icon {
  background: #e8efff;
  color: #345caa;
}


.team-activity__more {
  display: flex;
  justify-content: center;
  margin-top: 14px;
}

@container (max-width: 980px) {
  .team-tree__row--stats {
    column-gap: 14px;
    grid-template-columns:
      minmax(170px, 2.6fr) minmax(48px, 0.6fr) minmax(72px, 0.9fr)
      minmax(44px, 0.5fr) minmax(150px, 1.7fr) 32px;
  }

  .team-tree__row--stats .team-tree__role,
  .team-tree__num--approved {
    display: none;
  }

  .team-tree__row--stats .team-tree__label .team-tree__role-inline {
    color: var(--lm-muted);
    display: inline;
    font-weight: 600;
  }
}

@container (max-width: 700px) {
  .team-tree__row--stats {
    grid-template-columns: minmax(150px, 1fr) 52px 80px minmax(130px, 0.8fr) 32px;
  }

  .team-tree__num--rate {
    display: none;
  }
}

@media (max-width: 760px) {
  .team-tree__row,
  .team-tree__row--stats {
    gap: 4px 12px;
    grid-template-columns: 1fr auto;
  }

  .team-tree__row--head {
    display: none;
  }

  .team-tree__name {
    grid-column: 1 / 2;
  }

  .team-tree__actions {
    grid-column: 2 / 3;
    grid-row: 1 / 2;
  }

  .team-tree__role,
  .team-tree__budget {
    border-left: 0;
    grid-column: 1 / -1;
    padding-left: 30px;
  }

  .team-tree__num {
    display: none;
  }
}
</style>
