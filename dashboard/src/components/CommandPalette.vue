<template>
  <v-dialog v-model="open" max-width="600" location="top" content-class="lm-palette__overlay" @after-enter="focusInput">
    <div class="lm-palette" role="dialog" aria-label="Quick search">
      <label class="lm-palette__search">
        <v-icon icon="mdi-magnify" size="20" />
        <input
          ref="input"
          v-model="query"
          type="search"
          :placeholder="placeholder"
          aria-label="Quick search"
          @keydown.down.prevent="move(1)"
          @keydown.up.prevent="move(-1)"
          @keydown.enter.prevent="run(results[cursor])"
        >
        <kbd>Esc</kbd>
      </label>
      <div class="lm-palette__results">
        <template v-for="group in groups" :key="group.title">
          <p class="lm-palette__group">{{ group.title }}</p>
          <button
            v-for="item in group.items"
            :key="item.key"
            type="button"
            class="lm-palette__item"
            :class="{ 'lm-palette__item--on': results[cursor]?.key === item.key }"
            @mouseenter="cursor = results.indexOf(item)"
            @click="run(item)"
          >
            <span class="lm-palette__icon"><v-icon :icon="item.icon" size="17" /></span>
            <span class="lm-palette__text">
              <strong>{{ item.title }}</strong>
              <small v-if="item.note">{{ item.note }}</small>
              <span v-if="item.chips?.length" class="lm-palette__chips">
                <i v-for="chip in item.chips" :key="chip.label" class="lm-palette__chip" :data-tone="chip.tone">{{ chip.label }}</i>
              </span>
            </span>
            <v-icon icon="mdi-arrow-right" size="16" class="lm-palette__go" />
          </button>
        </template>
        <div v-if="results.length === 0" class="lm-palette__none">
          <p>Nothing found for “{{ query }}”</p>
          <p v-if="isAdmin" class="lm-palette__try">
            Try
            <button v-for="word in ADMIN_SUGGESTIONS" :key="word" type="button" @click="query = word">{{ word }}</button>
          </p>
        </div>
      </div>
      <footer class="lm-palette__foot">
        <span><kbd>↑</kbd><kbd>↓</kbd> to move</span>
        <span><kbd>Enter</kbd> to open</span>
        <span><kbd>Ctrl</kbd><kbd>K</kbd> anywhere</span>
      </footer>
    </div>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import { ADMIN_SUGGESTIONS, searchAdmin, type PaletteChip } from '@/components/admin/shell/adminSearch'
import { useCommandPalette } from '@/composables/useCommandPalette'
import { fundsRoute } from '@/funds'
import { navSections, pageAllowed, type NavPage } from '@/navigation'
import { leadDisplayId, matchesLeadDisplayId, matchesOrderDisplayId, orderDisplayId } from '@/orderDisplay'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useLeadStore } from '@/stores/leads'
import { useMarketStore } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { TEAM_PATH } from '@/team'

interface PaletteItem {
  key: string
  group: string
  title: string
  note: string
  icon: string
  to: RouteLocationRaw
  words: string
  chips?: PaletteChip[]
}

const { open } = useCommandPalette()

const router = useRouter()
const session = useSessionStore()
const leadStore = useLeadStore()
const market = useMarketStore()

const input = ref<HTMLInputElement | null>(null)
const query = ref('')
const cursor = ref(0)

const role = computed(() => session.payload?.user?.role ?? '')

const account: NavPage = { title: 'Account settings', to: '/account', icon: 'mdi-cog-outline', note: 'Profile and security' }

const isAdmin = computed(() => role.value === 'admin')
const placeholder = computed(() => (isAdmin.value
  ? 'Search companies, wallets, leads, pages…'
  : 'Search pages, actions, leads LD-… or orders OR-…'))

const navPages = computed((): NavPage[] => [...navSections(role.value).flatMap((section) => section.pages.map((page) => ({ ...page, note: page.note || section.title }))), account]
  .filter((page) => pageAllowed(page, session)))

const pages = computed((): PaletteItem[] => navPages.value
  .map((page) => ({ key: `page:${page.to}`, group: 'Pages', words: `${page.title} ${page.note}`.toLowerCase(), title: page.title, note: page.note, icon: page.icon, to: page.to })))

const actions = computed((): PaletteItem[] => {
  const list: PaletteItem[] = []
  const wallet = session.can('wallet.manage') && !session.isTeamScoped
  if (role.value === 'partner' && wallet) {
    list.push({ key: 'act:deposit', group: 'Actions', title: 'Add funds', note: 'Send a top-up request', icon: 'mdi-plus', to: fundsRoute('deposit'), words: 'add funds top up deposit pay' })
  }
  if (wallet) {
    list.push({ key: 'act:withdraw', group: 'Actions', title: 'Withdraw', note: 'Take money out of your balance', icon: 'mdi-arrow-top-right', to: fundsRoute('withdraw'), words: 'withdraw payout cash out' })
  }
  if (role.value === 'partner' && session.can('orders.manage')) {
    list.push({ key: 'act:buy', group: 'Actions', title: 'Buy leads', note: 'Pick leads in stock or create an order', icon: 'mdi-cart-plus', to: '/stock', words: 'buy leads order stock create' })
  }
  if (session.canOpen(TEAM_PATH)) {
    list.push({ key: 'act:invite', group: 'Actions', title: 'Invite a person', note: 'Add someone to your team', icon: 'mdi-account-plus-outline', to: { path: TEAM_PATH, query: { invite: '1' } }, words: 'invite person member team add' })
  }
  return list
})

const records = computed((): PaletteItem[] => {
  const needle = query.value.trim()
  if (needle.length < 2) return []
  const lower = needle.toLowerCase()
  const leads = leadStore.leads
    .filter((lead) => matchesLeadDisplayId(lead.uuid, needle) || `${lead.firstName} ${lead.lastName}`.toLowerCase().includes(lower) || (lead.email ?? '').toLowerCase().includes(lower))
    .slice(0, 5)
    .map((lead) => ({
      key: `lead:${lead.uuid}`,
      group: 'Leads',
      title: `${lead.firstName} ${lead.lastName}`.trim() || 'Lead',
      note: `${leadDisplayId(lead.uuid)} · ${lead.country}`,
      icon: 'mdi-account-outline',
      to: { path: '/leads', query: { lid: leadDisplayId(lead.uuid) } },
      words: '',
    }))
  const orders = market.orders
    .filter((order) => matchesOrderDisplayId(order.id, needle))
    .slice(0, 5)
    .map((order) => ({
      key: `order:${order.id}`,
      group: 'Orders',
      title: orderDisplayId(order.id),
      note: `${order.geo} · ${order.supplied} / ${order.volume} leads`,
      icon: 'mdi-clipboard-text-outline',
      to: { path: '/leads', query: { order: order.id } },
      words: '',
    }))
  return [...leads, ...orders]
})

const results = computed((): PaletteItem[] => {
  if (isAdmin.value) return searchAdmin(useAdminDemoStore().world, navPages.value, query.value, Date.now())
  const needle = query.value.trim().toLowerCase()
  const fixed = [...actions.value, ...pages.value].filter((item) => needle === '' || item.words.includes(needle) || item.title.toLowerCase().includes(needle))
  return [...fixed, ...records.value]
})

const groups = computed(() => {
  const order = isAdmin.value ? [...new Set(results.value.map((item) => item.group))] : ['Actions', 'Pages', 'Leads', 'Orders']
  return order
    .map((title) => ({ title, items: results.value.filter((item) => item.group === title) }))
    .filter((group) => group.items.length)
})

watch(query, () => {
  cursor.value = 0
})

let opener: HTMLElement | null = null

watch(open, (value) => {
  if (value) {
    query.value = ''
    cursor.value = 0
    opener = isAdmin.value && document.activeElement instanceof HTMLElement ? document.activeElement : null
    return
  }
  if (opener?.isConnected) opener.focus()
  opener = null
})

function move(step: number): void {
  const total = results.value.length
  if (!total) return
  cursor.value = (cursor.value + step + total) % total
}

function run(item: PaletteItem | undefined): void {
  if (!item) return
  open.value = false
  void router.push(item.to)
}

function focusInput(): void {
  void nextTick(() => input.value?.focus())
}

function onKey(event: KeyboardEvent): void {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault()
    open.value = !open.value
  }
}

onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<style scoped>
.lm-palette {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 16px;
  box-shadow: 0 24px 60px #1a154a3d;
  display: flex;
  flex-direction: column;
  margin-top: 10vh;
  max-height: 70vh;
  overflow: hidden;
}

.lm-palette__search {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  color: var(--lm-primary);
  display: flex;
  gap: 10px;
  padding: 14px 16px;
}

.lm-palette__search input {
  background: none;
  border: 0;
  color: var(--lm-foreground);
  flex: 1;
  font: inherit;
  font-size: 15px;
  min-width: 0;
  outline: none;
}

.lm-palette__results {
  overflow-y: auto;
  padding: 6px 8px 8px;
}

.lm-palette__group {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  margin: 10px 8px 4px;
  text-transform: uppercase;
}

.lm-palette__item {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 10px;
  color: inherit;
  cursor: pointer;
  display: flex;
  font: inherit;
  gap: 12px;
  padding: 8px 10px;
  text-align: left;
  width: 100%;
}

.lm-palette__item--on {
  background: #f3f1ff;
}

.lm-palette__icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 9px;
  color: var(--lm-primary);
  display: inline-flex;
  flex: 0 0 32px;
  height: 32px;
  justify-content: center;
}

.lm-palette__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.lm-palette__text strong {
  font-size: 14px;
}

.lm-palette__text small {
  color: var(--lm-muted);
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.lm-palette__go {
  color: var(--lm-primary);
  opacity: 0;
}

.lm-palette__item--on .lm-palette__go {
  opacity: 1;
}

.lm-palette__none {
  color: var(--lm-muted);
  font-size: 13px;
  padding: 18px 10px;
  text-align: center;
}

.lm-palette__try {
  margin-top: 8px;
}

.lm-palette__try button {
  background: #f4f2ff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  margin-left: 6px;
  padding: 2px 10px;
}

.lm-palette__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 4px;
}

.lm-palette__chip {
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-muted);
  font-size: 11px;
  font-style: normal;
  font-weight: 600;
  line-height: 1;
  padding: 3px 8px;
}

.lm-palette__chip[data-tone='primary'] {
  background: #ebe7ff;
  color: var(--lm-primary-deep);
}

.lm-palette__chip[data-tone='success'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.lm-palette__chip[data-tone='warning'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.lm-palette__chip[data-tone='danger'] {
  background: #fde8ed;
  color: #c42f50;
}

.lm-palette__foot {
  border-top: 1px solid var(--lm-lavender);
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12px;
  gap: 16px;
  padding: 10px 16px;
}

kbd {
  background: #f4f2ff;
  border: 1px solid var(--lm-border);
  border-bottom-width: 2px;
  border-radius: 6px;
  color: var(--lm-primary-deep);
  font-family: inherit;
  font-size: 11px;
  font-weight: 700;
  margin-right: 3px;
  padding: 1px 6px;
}
</style>
