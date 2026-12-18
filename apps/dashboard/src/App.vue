<template>
  <v-app v-if="session.loading || session.missing || session.error || session.owesSecondFactor">
    <v-main class="lm-workspace" :class="{ 'lm-workspace--glass': settingUpFactor }">
      <v-container v-if="settingUpFactor" class="py-10" style="max-width: 800px">
        <SecondFactorSetup />
      </v-container>
      <v-container v-else class="py-10" style="max-width: 520px">
        <div v-if="session.loading" class="text-center py-10">
          <v-progress-circular indeterminate color="primary" />
        </div>
        <v-card v-else-if="session.missing && session.codeAwaited" class="pa-6">
          <h1 class="text-h5 mb-2">Rider</h1>
          <p class="mb-4">The password is accepted. Enter the code from your authenticator app to finish signing in.</p>
          <UiButton @click="enterCode">Enter code</UiButton>
        </v-card>
        <v-card v-else-if="session.missing" class="pa-6">
          <h1 class="text-h5 mb-2">Rider</h1>
          <p class="mb-4">You are signed out. Sign in to open the cabinet again.</p>
          <UiButton @click="signIn">Sign in</UiButton>
        </v-card>
        <v-card v-else class="pa-6">
          <h1 class="text-h5 mb-2">Rider</h1>
          <p class="mb-4">{{ session.error }}</p>
          <UiButton @click="signIn">Sign in</UiButton>
        </v-card>
      </v-container>
    </v-main>
    <UiToastHost v-if="settingUpFactor" />
  </v-app>

  <v-app v-else class="lm-app" :class="{ 'lm-app--collapsed': rail }">
    <v-system-bar
      v-if="impersonation"
      window
      :order="0"
      height="40"
      class="impersonation-banner"
    >
      <span>
        Viewing as <strong>{{ session.payload?.user?.email }}</strong>
        ({{ session.payload?.user?.role }}) · admin {{ impersonation.actor.email }}
      </span>
      <v-spacer />
      <button type="button" class="impersonation-banner__stop" @click="stopImpersonation">
        Stop impersonating
      </button>
    </v-system-bar>

    <v-navigation-drawer
      v-if="!overlayNav"
      :model-value="true"
      :width="rail || peek ? 72 : 256"
      permanent
      class="lm-sidebar"
      :class="{ 'lm-sidebar--rail': rail, 'lm-sidebar--peek': peek }"
    >
      <ShellNav
        show-toggle
        :collapsed="rail"
        @toggle="toggleSidebar"
        @navigate="peek = false"
        @logout="handleLogout"
      />
    </v-navigation-drawer>
    <div v-if="peek" class="lm-sidebar-scrim" aria-hidden="true" @click="peek = false" />

    <Teleport to="body">
      <div
        v-if="overlayNav && drawer"
        class="lm-nav-dialog"
        @mousedown.self="drawer = false"
      >
        <div class="lm-nav-dialog__panel" role="dialog" aria-modal="true" aria-label="Navigation">
          <button type="button" class="lm-nav-dialog__close" aria-label="Close menu" @click="drawer = false">
            <v-icon icon="mdi-close" size="20" />
          </button>
          <ShellNav
            light
            :show-wallet="showWallet"
            @navigate="drawer = false"
            @logout="handleLogout"
          />
        </div>
      </div>
    </Teleport>

    <v-main class="lm-workspace">
      <header class="lm-topbar">
        <button
          v-if="overlayNav"
          type="button"
          class="lm-menu"
          aria-label="Open navigation"
          @click="drawer = true"
        >
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="4" x2="20" y1="12" y2="12" />
            <line x1="4" x2="20" y1="6" y2="6" />
            <line x1="4" x2="20" y1="18" y2="18" />
          </svg>
        </button>
        <div class="lm-topbar__right">
          <TopbarNotifications v-if="cabinet" />
          <AdminBell v-else-if="isAdmin" />
          <TopbarWallet v-if="showWallet" :compact="overlayNav" />
        </div>
      </header>
      <div class="lm-page">
        <DeskGate v-if="isAdmin && isDeskPage(route.path)">
          <router-view />
        </DeskGate>
        <router-view v-else />
      </div>
    </v-main>
    <UiToastHost />
    <ConfirmHost />
    <CommandPalette v-if="cabinet || isAdmin" />
    <HelpPanel v-if="cabinet" />
    <AssistantPanel v-if="cabinet || isAdmin" />
  </v-app>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import SecondFactorSetup from '@/components/SecondFactorSetup.vue'
import ShellNav from '@/components/ShellNav.vue'
import UiToastHost from '@/components/UiToastHost.vue'
import ConfirmHost from '@/components/ConfirmHost.vue'
import CommandPalette from '@/components/CommandPalette.vue'
import HelpPanel from '@/components/HelpPanel.vue'
import AssistantPanel from '@/components/AssistantPanel.vue'
import DeskGate from '@/components/admin/DeskGate.vue'
import AdminBell from '@/components/admin/shell/AdminBell.vue'
import TopbarNotifications from '@/components/TopbarNotifications.vue'
import TopbarWallet from '@/components/TopbarWallet.vue'
import UiButton from '@/components/ui/UiButton.vue'
import { ACCESS_CHANGED_EVENT } from '@/api'
import { isDeskPage } from '@/desk'
import { loginUrl, logout, secondFactorUrl } from '@/host'
import { documentTitle } from '@/pageTitle'
import { maybeResolveAdminStockShare } from '@/stockShareAssist'
import { useSessionStore } from '@/stores/session'
import { useViewport } from '@/viewport'

const COLLAPSE_KEY = 'rider.sidebar.collapsed'

const session = useSessionStore()
const router = useRouter()
const route = useRoute()

const impersonation = computed(() => session.payload?.impersonation ?? null)
/** The sign-in of an admin ends with the authenticator setup: it is shown before the cabinet. */
const settingUpFactor = computed(() => !session.loading && !session.error && session.owesSecondFactor)
const { mobile: overlayNav, tablet: tabletRail } = useViewport()
const drawer = ref(false)
const collapsed = ref(false)
const peek = ref(false)

const rail = computed(() => !overlayNav.value && (tabletRail.value ? !peek.value : collapsed.value))

const showWallet = computed(() => {
  const role = session.payload?.user?.role
  return (role === 'partner' || role === 'buyer') && session.can('wallet.view') && session.spend !== null
})

const cabinet = computed(() => {
  const role = session.payload?.user?.role
  return role === 'partner' || role === 'buyer'
})

const isAdmin = computed(() => session.payload?.user?.role === 'admin')

try {
  collapsed.value = localStorage.getItem(COLLAPSE_KEY) === '1'
} catch {
  collapsed.value = false
}

watch(overlayNav, (overlay) => {
  drawer.value = !overlay
}, { immediate: true })

watch(
  () => [route.path, session.payload?.user?.role] as const,
  ([path, role]) => {
    document.title = documentTitle(path, role)
  },
  { immediate: true },
)

watch([tabletRail, () => route.path], () => {
  peek.value = false
})

function toggleSidebar(): void {
  if (tabletRail.value) {
    peek.value = !peek.value
    return
  }
  toggleCollapsed()
}

function closePeek(event: KeyboardEvent): void {
  if (event.key === 'Escape') peek.value = false
}

function toggleCollapsed(): void {
  collapsed.value = !collapsed.value
  try {
    localStorage.setItem(COLLAPSE_KEY, collapsed.value ? '1' : '0')
  } catch {
    // Private mode can reject the write. The rail still toggles for this visit.
  }
}

function signIn(): void {
  window.location.href = loginUrl(window.location.hostname, `${window.location.origin}/`)
}

function enterCode(): void {
  window.location.href = secondFactorUrl(window.location.hostname, `${window.location.origin}/`)
}

function handleLogout(): void {
  void logout(window.location.hostname)
}

async function stopImpersonation(): Promise<void> {
  await session.stopImpersonation()
}

watch(
  () => [session.loading, route.fullPath] as const,
  () => {
    void maybeResolveAdminStockShare(session, route)
  },
)

watch(
  () => session.payload?.user?.permissions,
  () => {
    if (session.payload?.user && !session.canOpen(route.path)) {
      void router.replace('/')
    }
  },
)

function refreshAccess(): void {
  if (document.visibilityState === 'visible') {
    void session.refresh()
  }
}

onMounted(() => {
  window.addEventListener(ACCESS_CHANGED_EVENT, refreshAccess)
  window.addEventListener('focus', refreshAccess)
  document.addEventListener('visibilitychange', refreshAccess)
  window.addEventListener('keydown', closePeek)
  void session.load()
})
</script>
