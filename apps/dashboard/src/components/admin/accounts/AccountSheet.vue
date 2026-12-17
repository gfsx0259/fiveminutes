<template>
  <v-dialog
    :model-value="account !== null"
    class="account-sheet-dialog"
    content-class="account-sheet-overlay"
    :fullscreen="mobile"
    transition="slide-x-reverse-transition"
    @update:model-value="!$event && emit('close')"
  >
    <section v-if="shown && row" class="account-sheet" :aria-label="shown.name">
      <header class="account-sheet__head">
        <div class="account-sheet__title">
          <AccountAvatar :name="shown.name" :role="shown.role" size="large" />
          <div class="account-sheet__heading">
            <h2>{{ shown.name }}</h2>
            <p>
              <span>{{ shown.email }}</span>
              <span>{{ shown.status === 'invited' ? `Invited ${dayDate(shown.createdAt)}` : `${roleTitle} since ${dayDate(shown.createdAt)}` }}</span>
            </p>
          </div>
          <button type="button" class="account-sheet__close" aria-label="Close" @click="emit('close')">
            <v-icon icon="mdi-close" size="20" />
          </button>
        </div>
        <SheetFacts v-if="!mobile" :account="shown" />
        <div class="account-sheet__state">
          <AccountStatusCell :row="row" />
          <CopyableText class="account-sheet__id" :text="shown.id" toast-label="Account ID">
            <v-icon icon="mdi-identifier" size="15" />{{ shown.id.slice(0, 8) }}
          </CopyableText>
        </div>
        <div class="account-sheet__actions">
          <UiButton v-for="item in primary" :key="item.id" variant="outline" :icon="item.icon" @click="act(item.id)">
            <span class="account-sheet__label-long">{{ item.title }}</span>
            <span class="account-sheet__label-short">{{ item.short }}</span>
          </UiButton>
          <UiActionMenu :items="more" :menu-min-width="220" @select="act($event as AccountAction)">
            <template #activator="{ menuProps }">
              <UiIconButton v-bind="menuProps" icon="mdi-dots-horizontal" label="More actions" variant="outline" />
            </template>
          </UiActionMenu>
        </div>
        <UiSegmented v-model="tabModel" :items="tabs" variant="tabs" class="account-sheet__tabs" />
      </header>

      <div ref="body" class="account-sheet__body">
        <SheetFacts v-if="mobile && shownTab === 'overview'" :account="shown" card />
        <SheetOverview v-if="shownTab === 'overview'" :account="shown" :row="row" :period="period" @action="act" />
        <SheetMoney v-else-if="shownTab === 'money'" :account="shown" :row="row" @action="act" />
        <SheetWallets v-else-if="shownTab === 'wallets'" :account="shown" />
        <SheetTeam v-else-if="shownTab === 'team'" :account="shown" @action="act" @member="onMember" />
        <SheetIntegration v-else-if="shownTab === 'integration'" :account="shown" :row="row" @action="act" />
        <SheetLeadRules v-else-if="shownTab === 'rules'" :account="shown" />
        <SheetSettings v-else-if="shownTab === 'settings'" :account="shown" />
        <SheetActivity v-else :account="shown" />
      </div>
    </section>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { ROLE_TITLE, type DeskAccount, type DeskMember } from '@/desk'
import AccountAvatar from '@/components/admin/accounts/AccountAvatar.vue'
import AccountStatusCell from '@/components/admin/accounts/AccountStatusCell.vue'
import { dayDate, rowOf, SHEET_TABS, type AccountAction, type SheetTab } from '@/components/admin/accounts/accountFacts'
import { moreMenuOf, statusActionOf } from '@/components/admin/accounts/accountMenu'
import SheetActivity from '@/components/admin/accounts/SheetActivity.vue'
import SheetIntegration from '@/components/admin/accounts/SheetIntegration.vue'
import SheetLeadRules from '@/components/admin/accounts/SheetLeadRules.vue'
import SheetMoney from '@/components/admin/accounts/SheetMoney.vue'
import SheetOverview from '@/components/admin/accounts/SheetOverview.vue'
import SheetSettings from '@/components/admin/accounts/SheetSettings.vue'
import SheetWallets from '@/components/admin/accounts/SheetWallets.vue'
import SheetFacts from '@/components/admin/accounts/SheetFacts.vue'
import SheetTeam from '@/components/admin/accounts/SheetTeam.vue'
import type { MemberAction } from '@/components/admin/accounts/useAccountActions'
import { useNow } from '@/components/admin/accounts/useNow'
import CopyableText from '@/components/CopyableText.vue'
import UiActionMenu from '@/components/ui/UiActionMenu.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import type { Period } from '@/purchases'
import { useDeskStore } from '@/stores/desk'
import { useLeadRulesStore } from '@/stores/leadRules'
import { useViewport } from '@/viewport'

const props = defineProps<{
  account: DeskAccount | null
  period: Period
}>()

const emit = defineEmits<{
  close: []
  action: [account: DeskAccount, action: AccountAction]
  member: [account: DeskAccount, member: DeskMember, action: MemberAction]
}>()

const tab = defineModel<SheetTab>('tab', { required: true })

const desk = useDeskStore()
const leadRules = useLeadRulesStore()
const now = useNow()
const { mobile } = useViewport()
const shown = ref<DeskAccount | null>(props.account)
const body = ref<HTMLElement | null>(null)

watch(() => props.account, (account) => {
  if (account) shown.value = account
})

watch(tab, () => {
  void nextTick(() => body.value?.scrollTo({ top: 0 }))
})

const row = computed(() => {
  const account = shown.value
  if (!account) return null
  return rowOf({ world: desk.world, from: props.period.from, to: props.period.to, now: now.value }, account)
})

const roleTitle = computed(() => (shown.value ? ROLE_TITLE[shown.value.role] : ''))

const activityCount = computed(() => {
  const id = shown.value?.id
  return id ? desk.world.activity.filter((entry) => entry.target?.id === id).length : 0
})

const ownRuleCount = computed(() => (shown.value ? leadRules.ownChecks(shown.value.id).length : 0))

const walletCount = computed(() => shown.value?.wallets.length ?? 0)

const tabs = computed(() => [
  { title: 'Overview', value: 'overview' },
  { title: 'Money', value: 'money' },
  { title: walletCount.value ? `Wallets · ${walletCount.value}` : 'Wallets', value: 'wallets' },
  { title: `Team · ${shown.value?.members.length ?? 0}`, value: 'team' },
  { title: shown.value?.role === 'partner' ? 'CRM' : 'API', value: 'integration' },
  ...(shown.value?.role === 'buyer' ? [{ title: ownRuleCount.value ? `Rules · ${ownRuleCount.value}` : 'Rules', value: 'rules' }] : []),
  { title: 'Settings', value: 'settings' },
  { title: activityCount.value ? `Activity · ${activityCount.value}` : 'Activity', value: 'activity' },
])

const shownTab = computed((): SheetTab => (tabs.value.some((item) => item.value === tab.value) ? tab.value : 'overview'))

const tabModel = computed({
  get: () => shownTab.value,
  set: (value: string) => {
    tab.value = SHEET_TABS.find((item) => item === value) ?? 'overview'
  },
})

const primary = computed((): { id: AccountAction, title: string, short: string, icon: string }[] => {
  const account = shown.value
  if (!account) return []
  const list: { id: AccountAction, title: string, short: string, icon: string }[] = []
  if (account.status === 'invited') list.push({ id: 'resend-invite', title: 'Resend invitation', short: 'Resend', icon: 'mdi-email-fast-outline' })
  else if (account.status === 'blocked') list.push({ id: 'unblock', title: 'Unblock', short: 'Unblock', icon: 'mdi-lock-open-variant-outline' })
  else list.push({ id: 'sign-in', title: 'Sign in as', short: 'Sign in', icon: 'mdi-login-variant' })
  list.push({ id: 'adjust', title: 'Adjust balance', short: 'Balance', icon: 'mdi-scale-balance' })
  const status = statusActionOf(account)
  if (status) list.push({ id: status.id, title: status.id === 'pause' ? 'Pause' : 'Resume', short: status.id === 'pause' ? 'Pause' : 'Resume', icon: status.icon })
  return list
})

const more = computed(() => (shown.value ? moreMenuOf(shown.value) : []))

function act(action: AccountAction): void {
  if (shown.value) emit('action', shown.value, action)
}

function onMember(member: DeskMember, action: MemberAction): void {
  if (shown.value) emit('member', shown.value, member, action)
}
</script>

<style scoped>
.account-sheet {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 18px;
  box-shadow: 0 20px 70px #10153533;
  container-type: inline-size;
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  height: 100%;
  min-height: 0;
  overflow: hidden;
  width: 100%;
}

.account-sheet__head {
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  flex: 0 0 auto;
  flex-direction: column;
  gap: 14px;
  padding: 22px 24px 0;
}

.account-sheet__title {
  align-items: center;
  display: flex;
  gap: 14px;
  min-width: 0;
}

.account-sheet__heading {
  flex: 1;
  min-width: 0;
}

.account-sheet__heading h2 {
  color: #070916;
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -0.5px;
  line-height: 1.2;
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.account-sheet__heading p {
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 2px 12px;
  margin: 3px 0 0;
  min-width: 0;
}

.account-sheet__heading p span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.account-sheet__close {
  align-items: center;
  align-self: flex-start;
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  flex: 0 0 36px;
  height: 36px;
  justify-content: center;
}

.account-sheet__close:hover {
  background: var(--lm-lavender);
  color: var(--lm-primary);
}

.account-sheet__state {
  align-items: center;
  display: flex;
  gap: 10px;
  justify-content: space-between;
  min-width: 0;
}

.account-sheet__id {
  align-items: center;
  color: var(--lm-muted);
  display: inline-flex;
  flex-shrink: 0;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  gap: 4px;
}

.account-sheet__id:hover {
  color: var(--lm-primary-deep);
}

.account-sheet__actions {
  display: flex;
  gap: 8px;
  min-width: 0;
}

.account-sheet__actions > .ui-btn {
  flex: 0 1 auto;
  min-width: 0;
}

.account-sheet__label-short {
  display: none;
}

.account-sheet__tabs {
  gap: 2px;
  margin: 0 -6px -1px;
  max-width: calc(100% + 12px);
}

.account-sheet__tabs :deep(.ui-segmented__item) {
  padding: 0 12px;
}

.account-sheet__body {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 16px;
  min-height: 0;
  overflow-x: hidden;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: 18px 24px 28px;
}

@container (max-width: 520px) {
  .account-sheet__head {
    padding: 16px 16px 0;
  }

  .account-sheet__body {
    padding: 16px 16px 24px;
  }

  .account-sheet__actions > .ui-btn {
    flex: 1 1 0;
    padding-inline: 8px;
  }

  .account-sheet__label-long {
    display: none;
  }

  .account-sheet__label-short {
    display: inline;
  }
}
</style>

<style>
.v-dialog.account-sheet-dialog {
  align-items: stretch;
  justify-content: flex-end;
}

.v-dialog.account-sheet-dialog > .v-overlay__content.account-sheet-overlay {
  height: calc(100dvh - 24px);
  margin: 12px;
  max-height: calc(100dvh - 24px);
  max-width: calc(100vw - 24px);
  width: 720px;
}

.v-dialog.account-sheet-dialog.v-dialog--fullscreen > .v-overlay__content.account-sheet-overlay {
  height: 100dvh;
  margin: 0;
  max-height: 100dvh;
  max-width: 100vw;
  width: 100vw;
}

.v-dialog.account-sheet-dialog.v-dialog--fullscreen .account-sheet {
  border: 0;
  border-radius: 0;
}
</style>
