<template>
  <div class="lm-sidebar__content" :class="{ 'lm-mobile-nav': light }">
    <svg
      v-if="light"
      class="lm-mobile-nav__bg-wave"
      viewBox="0 0 400 900"
      preserveAspectRatio="none"
      aria-hidden="true"
    >
      <path d="M0 520C140 620 180 120 400 40L400 900L0 900Z" fill="#6847e8" fill-opacity=".14" />
      <path d="M20 500C160 580 220 280 400 200" fill="none" stroke="#8f74ff" stroke-opacity=".28" />
    </svg>
    <div class="lm-brand">
      <div class="lm-brand__lockup" aria-label="Rider">
        <span class="lm-brand__logo lm-brand__logo--short" aria-hidden="true">R</span>
        <span class="lm-brand__logo lm-brand__logo--full" aria-hidden="true">Rider</span>
      </div>
      <button
        v-if="showToggle && !light"
        type="button"
        class="lm-sidebar__toggle"
        :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        @click="emit('toggle')"
      >
        <v-icon :icon="collapsed ? 'mdi-chevron-double-right' : 'mdi-chevron-double-left'" size="18" />
      </button>
    </div>

    <div v-if="light && showWallet" class="lm-mobile-nav__header">
      <div v-if="showWallet" class="lm-mobile-nav__wallet lm-mobile-nav__panel">
        <div class="lm-mobile-nav__label">
          <v-icon icon="mdi-wallet-outline" size="16" />
          {{ session.spend?.team ? session.spend.label : 'Wallet balance' }}
        </div>
        <strong class="lm-mobile-nav__amount">{{ walletBalance }}</strong>
        <div class="lm-mobile-nav__wallet-actions">
          <UiButton
            v-if="role === 'partner' && session.can('wallet.manage') && !session.isTeamScoped"
            variant="ghost"
            class="lm-mobile-nav__add"
            icon="mdi-plus"
            @click="onDeposit"
          >
            Add funds
          </UiButton>
          <UiButton
            v-if="role !== 'buyer' && session.can('orders.manage')"
            variant="ghost"
            class="lm-mobile-nav__buy"
            icon="mdi-cart-outline"
            @click="onBuyLeads"
          >
            Buy leads
          </UiButton>
        </div>
      </div>
    </div>

    <div v-else-if="email" class="lm-account">
      <span class="lm-account__avatar">{{ initials }}</span>
      <span class="lm-account__text">
        <strong>{{ email }}</strong>
        <small>{{ accountLine }}</small>
      </span>
      <router-link
        to="/account"
        class="lm-account__settings"
        title="User settings"
        aria-label="User settings"
        @click="emit('navigate')"
      >
        <v-icon icon="mdi-cog-outline" size="18" />
      </router-link>
    </div>

    <nav class="lm-nav" :class="{ 'lm-mobile-nav__links': light }">
      <router-link
        v-for="item in menu"
        :key="item.to"
        :to="item.to"
        class="lm-nav__item"
        :class="{
          'lm-nav__item--active': route.path === item.to,
          'lm-nav__item--section-end': item.sectionAfter,
          'lm-nav__item--attention': item.attention,
        }"
        :title="item.title"
        :aria-label="item.title"
        @click="emit('navigate')"
      >
        <v-icon :icon="item.icon" size="18" />
        <span class="lm-nav__text">{{ item.title }}</span>
        <span v-if="item.attention || item.flag" class="lm-nav__flag">{{ item.flag ?? 'Set up' }}</span>
      </router-link>
    </nav>

    <svg v-if="!sheet && !light" class="lm-sidebar__wave" viewBox="0 0 280 400" preserveAspectRatio="none" aria-hidden="true">
      <defs>
        <linearGradient id="rider-wave" x1="0" y1="0" x2="1" y2="1">
          <stop stop-color="#201d52" stop-opacity="0" />
          <stop offset=".6" stop-color="#4b30c4" stop-opacity=".3" />
          <stop offset=".78" stop-color="#6847e8" stop-opacity=".8" />
          <stop offset="1" stop-color="#261f65" stop-opacity=".1" />
        </linearGradient>
      </defs>
      <path d="M-50 335C105 390 120 60 330 0L330 195C170 170 125 320-50 400Z" fill="url(#rider-wave)" />
      <path d="M-40 320C90 375 145 193 300 160" fill="none" stroke="#6f4eea" stroke-opacity=".35" />
    </svg>

    <div class="lm-sidebar__footer">
      <span class="lm-role">{{ role }}</span>
      <button v-if="role === 'partner' || role === 'buyer'" type="button" class="lm-help-button" title="Help" aria-label="Help" @click="helpOpen = true">
        <v-icon icon="mdi-lifebuoy" size="18" />
        <span>Help</span>
      </button>
      <button type="button" class="lm-logout" title="Logout" aria-label="Logout" @click="emit('logout')">
        <v-icon icon="mdi-logout" size="18" />
        <span>Logout</span>
      </button>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, watch } from 'vue'
import { useHelp } from '@/composables/useHelp'
import { useRoute, useRouter } from 'vue-router'
import UiButton from '@/components/ui/UiButton.vue'
import { BALANCE_PATH, BALANCES_PATH, fundsRoute } from '@/funds'
import { dollars } from '@/money'
import { useFundsDeskStore } from '@/stores/fundsDesk'
import { useSessionStore } from '@/stores/session'
import { TEAM_PATH } from '@/team'
import { DUMMY_CONTRACTS_PATH, DUMMY_LEADS_PATH, showTrackingDummy } from '@/trackingDummy'

defineProps<{
  showToggle?: boolean
  collapsed?: boolean
  sheet?: boolean
  light?: boolean
  showWallet?: boolean
}>()

const emit = defineEmits<{
  toggle: []
  navigate: []
  logout: []
}>()

const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const { open: helpOpen } = useHelp()
const fundsDesk = useFundsDeskStore()

const walletBalance = computed(() => dollars((session.spend?.cents ?? 0) / 100))

function onDeposit(): void {
  emit('navigate')
  void router.push(fundsRoute('deposit'))
}

function onBuyLeads(): void {
  emit('navigate')
  void router.push('/stock')
}

interface NavItem {
  title: string
  to: string
  icon: string
  sectionAfter?: boolean
  /** Marks a step the user still has to do. */
  attention?: boolean
  flag?: string
}

const leads: NavItem = {
  title: 'Leads',
  to: '/leads',
  icon: 'mdi-format-list-bulleted',
}
const performance: NavItem = { title: 'Performance', to: '/performance', icon: 'mdi-chart-timeline-variant' }
/** Admins and partners only subscribe to lead events; the send-lead guide is for buyers. */
const subscribe: NavItem = { title: 'Integration', to: '/integration', icon: 'mdi-code-json' }
/** The mock partner CRM of a local setup, at the very bottom of the admin menu. */
const dummy: NavItem[] = [
  { title: 'Dummy leads', to: DUMMY_LEADS_PATH, icon: 'mdi-test-tube' },
  { title: 'Dummy contracts', to: DUMMY_CONTRACTS_PATH, icon: 'mdi-file-cog-outline' },
]
const transactions: NavItem = { title: 'Transactions', to: '/transactions', icon: 'mdi-swap-vertical' }
const balance: NavItem = { title: 'Balance', to: BALANCE_PATH, icon: 'mdi-wallet-outline' }

const menu = computed((): NavItem[] => {
  const role = session.payload?.user?.role
  if (role === 'admin') {
    const items: NavItem[] = [
      { title: 'Presets', to: '/presets', icon: 'mdi-shape-outline' },
      { title: 'Rotation', to: '/rotation', icon: 'mdi-file-tree-outline' },
      { title: 'Orders', to: '/orders', icon: 'mdi-clipboard-text-outline' },
      { title: 'Offers', to: '/offers', icon: 'mdi-check-decagram-outline' },
      { title: 'Adapters', to: '/adapters', icon: 'mdi-puzzle-outline' },
      { title: 'Balances', to: BALANCES_PATH, icon: 'mdi-scale-balance', flag: fundsDesk.pending.length ? String(fundsDesk.pending.length) : undefined },
      { title: 'Users', to: '/users', icon: 'mdi-account-group-outline', sectionAfter: true },
      leads,
      performance,
      ...(session.can('leads.manage') ? [subscribe] : []),
    ]
    if (!showTrackingDummy) return items

    return [...items.slice(0, -1), { ...items[items.length - 1], sectionAfter: true }, ...dummy]
  }
  if (role === 'partner') {
    const integrates = session.can('leads.manage')

    const work: NavItem[] = [
      { title: 'Dashboard', to: '/dashboard', icon: 'mdi-view-dashboard-outline', sectionAfter: !integrates },
      ...(integrates ? [{ ...subscribe, sectionAfter: true }] : []),
      { title: 'Buy leads', to: '/stock', icon: 'mdi-cart-outline' },
      { title: 'My orders', to: '/orders', icon: 'mdi-clipboard-text-outline' },
      { title: 'My leads', to: '/leads', icon: 'mdi-account-outline', sectionAfter: true },
      { title: 'Reports', to: '/reports', icon: 'mdi-chart-timeline-variant' },
      { title: 'Team', to: TEAM_PATH, icon: 'mdi-account-group-outline' },
    ].filter((item) => session.canOpen(item.to))
    const money = [balance, transactions].filter((item) => session.canOpen(item.to))
    if (money.length === 0 || work.length === 0) return [...work, ...money]

    /* Balance and Transactions close the menu, set apart by a gap after the last working item. */
    return [...work.slice(0, -1), { ...work[work.length - 1], sectionAfter: true }, ...money]
  }
  return [
    { title: 'Integration', to: '/integration', icon: 'mdi-code-json', attention: session.payload?.user?.integrationCompletedAt === null },
    { title: 'Demands', to: '/demands', icon: 'mdi-layers-outline' },
    { title: 'My leads', to: '/leads', icon: 'mdi-account-outline', sectionAfter: true },
    performance,
    balance,
    transactions,
    { title: 'Team', to: TEAM_PATH, icon: 'mdi-account-group-outline' },
  ].filter((item) => session.canOpen(item.to))
})

const email = computed(() => {
  const identity = session.payload?.session.identity
  if (!identity || typeof identity !== 'object') return session.payload?.user?.email ?? ''
  const traits = (identity as { traits?: { email?: string } }).traits
  return traits?.email || session.payload?.user?.email || ''
})

const role = computed(() => session.payload?.user?.role || 'сессия')

watch(() => session.payload?.user?.role, (current) => {
  if (current === 'admin' && !fundsDesk.desk) void fundsDesk.load()
}, { immediate: true })

const accountLine = computed(() => {
  const user = session.payload?.user
  if (!user) return 'нет пользователя в организации'
  const line = user.organization ? `${user.role} · ${user.organization.name}` : user.role
  const path = session.payload?.member?.teamPath ?? []
  if (path.length) return `${user.organization?.name ?? user.role} · ${path.join(' › ')}`
  return session.payload?.member ? `${line} · team` : line
})

const initials = computed(() => {
  const name = email.value.split('@')[0] ?? ''
  const parts = name.split(/[._-]/).filter(Boolean)
  const letters = `${parts[0]?.[0] ?? ''}${parts[1]?.[0] ?? ''}`
  return (letters || name.slice(0, 2) || 'R').toUpperCase()
})


</script>
