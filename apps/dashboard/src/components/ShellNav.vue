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

    <button
      v-if="role === 'partner' || role === 'buyer' || role === 'admin'"
      type="button"
      class="lm-search"
      :class="{ 'lm-search--light': light }"
      :title="`${searchHint} · ${paletteShortcut}`"
      aria-label="Search"
      @click="openSearch"
    >
      <v-icon icon="mdi-magnify" size="18" />
      <span class="lm-search__text">Search</span>
      <kbd class="lm-search__kbd">{{ paletteShortcut }}</kbd>
    </button>

    <nav
      ref="navEl"
      class="lm-nav"
      :class="{ 'lm-mobile-nav__links': light, 'lm-nav--more': more }"
      @scroll.passive="measure"
    >
      <div
        v-for="section in sections"
        :key="section.title"
        class="lm-nav__section"
        role="group"
        :aria-label="section.title"
      >
        <span class="lm-nav__label">{{ section.title }}</span>
        <div class="lm-nav__items">
          <router-link
            v-for="item in section.items"
            :key="item.to"
            :to="item.to"
            class="lm-nav__item"
            :class="{
              'lm-nav__item--active': route.path === item.to,
              'lm-nav__item--attention': item.attention,
            }"
            :title="item.flagLabel ? `${item.title}: ${item.flagLabel}` : item.title"
            :aria-label="item.flagLabel ? `${item.title}, ${item.flagLabel}` : item.title"
            @click="emit('navigate')"
          >
            <v-icon :icon="item.icon" size="18" />
            <span class="lm-nav__text">{{ item.title }}</span>
            <span v-if="item.attention || item.flag" class="lm-nav__flag" :class="{ 'lm-nav__flag--danger': item.flagTone === 'danger' }">{{ item.flag ?? 'Set up' }}</span>
          </router-link>
        </div>
      </div>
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
      <span class="lm-role">{{ roleName(role) || role }}</span>
      <div class="lm-sidebar__tools">
        <button v-if="role === 'partner' || role === 'buyer'" type="button" class="lm-help-button" title="Help" aria-label="Help" @click="helpOpen = true">
          <v-icon icon="mdi-lifebuoy" size="18" />
          <span>Help</span>
        </button>
        <button v-if="role === 'partner' || role === 'buyer' || role === 'admin'" type="button" class="lm-help-button" title="Assistant" aria-label="Assistant" @click="assistantOpen = true">
          <v-icon icon="mdi-message-text-outline" size="18" />
          <span>Ask</span>
        </button>
        <button type="button" class="lm-logout" title="Log out" aria-label="Log out" @click="emit('logout')">
          <v-icon icon="mdi-logout" size="18" />
          <span>Log out</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { roleName } from '@/roles'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { paletteShortcut, useCommandPalette } from '@/composables/useCommandPalette'
import { useHelp } from '@/composables/useHelp'
import { useAssistant } from '@/composables/useAssistant'
import { useRoute, useRouter } from 'vue-router'
import UiButton from '@/components/ui/UiButton.vue'
import { BALANCES_PATH, fundsRoute } from '@/funds'
import { dollars } from '@/money'
import { navSections, pageAllowed, type NavPage } from '@/navigation'
import { useFundsDeskStore } from '@/stores/fundsDesk'
import { useSessionStore } from '@/stores/session'
import { useAdminBadges } from '@/components/admin/shell/adminBadges'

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
const { open: assistantOpen } = useAssistant()
const { open: paletteOpen } = useCommandPalette()

function openSearch(): void {
  emit('navigate')
  paletteOpen.value = true
}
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

interface NavItem extends NavPage {
  attention?: boolean
  flag?: string
  flagLabel?: string
  flagTone?: 'warning' | 'danger'
}

const adminBadges = useAdminBadges(computed(() => session.payload?.user?.role === 'admin'))

const searchHint = computed(() => (session.payload?.user?.role === 'admin'
  ? 'Search companies, wallets, leads, pages and actions'
  : 'Search pages, actions, leads and orders'))

const sections = computed(() => {
  const user = session.payload?.user
  const pending = fundsDesk.pending.length
  return navSections(user?.role)
    .map((section) => ({
      title: section.title,
      items: section.pages
        .filter((page) => pageAllowed(page, session))
        .map((page): NavItem => {
          const badge = adminBadges.value[page.to]
          const balances = user?.role === 'admin' && page.to === BALANCES_PATH && pending > 0
          return {
            ...page,
            attention: user?.role === 'buyer' && page.to === '/integration' && user.integrationCompletedAt === null,
            flag: badge ? String(badge.count) : balances ? String(pending) : undefined,
            flagLabel: badge?.label ?? (balances ? `${pending} money ${pending === 1 ? 'request' : 'requests'} waiting` : undefined),
            flagTone: badge?.tone,
          }
        }),
    }))
    .filter((section) => section.items.length > 0)
})

const navEl = ref<HTMLElement | null>(null)
const more = ref(false)
let resize: ResizeObserver | null = null

function measure(): void {
  const el = navEl.value
  more.value = el !== null && el.scrollHeight - el.scrollTop - el.clientHeight > 4
}

watch(sections, () => nextTick(measure))

onMounted(() => {
  measure()
  if (navEl.value && typeof ResizeObserver !== 'undefined') {
    resize = new ResizeObserver(measure)
    resize.observe(navEl.value)
  }
})

onBeforeUnmount(() => resize?.disconnect())

const email = computed(() => {
  const identity = session.payload?.session.identity
  if (!identity || typeof identity !== 'object') return session.payload?.user?.email ?? ''
  const traits = (identity as { traits?: { email?: string } }).traits
  return traits?.email || session.payload?.user?.email || ''
})

const role = computed(() => session.payload?.user?.role || 'session')

watch(() => session.payload?.user?.role, (current) => {
  if (current === 'admin' && !fundsDesk.desk) void fundsDesk.load()
}, { immediate: true })

const accountLine = computed(() => {
  const user = session.payload?.user
  if (!user) return 'no user in the organization'
  const title = roleName(user.role) || user.role
  const line = user.organization ? `${title} · ${user.organization.name}` : title
  const path = session.payload?.member?.teamPath ?? []
  if (path.length) return `${user.organization?.name ?? title} · ${path.join(' › ')}`
  return session.payload?.member ? `${line} · team` : line
})

const initials = computed(() => {
  const name = email.value.split('@')[0] ?? ''
  const parts = name.split(/[._-]/).filter(Boolean)
  const letters = `${parts[0]?.[0] ?? ''}${parts[1]?.[0] ?? ''}`
  return (letters || name.slice(0, 2) || 'R').toUpperCase()
})


</script>

<style scoped>
.lm-nav__flag--danger {
  background: #e0436a;
  color: #fff;
}
</style>
