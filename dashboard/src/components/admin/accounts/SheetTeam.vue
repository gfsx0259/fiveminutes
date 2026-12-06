<template>
  <UiBanner
    v-if="account.status === 'invited'"
    tone="info"
    icon="mdi-email-outline"
    title="The owner has not accepted the invitation"
    :text="`Sent to ${account.email} ${since(account.createdAt, now)}. The rest of the team joins after the owner signs in.`"
  >
    <UiButton icon="mdi-email-fast-outline" @click="emit('action', 'resend-invite')">Resend invitation</UiButton>
  </UiBanner>

  <section class="sheet-team__card">
    <header class="sheet-team__head">
      <h3>{{ account.members.length }} {{ account.members.length === 1 ? 'person' : 'people' }}</h3>
      <span v-if="withoutFactor > 0" class="sheet-team__warn"><v-icon icon="mdi-shield-alert-outline" size="15" />{{ withoutFactor }} without two-factor</span>
      <span v-else class="sheet-team__ok"><v-icon icon="mdi-shield-check-outline" size="15" />Everyone uses two-factor</span>
    </header>
    <ul class="sheet-team__list">
      <li v-for="member in members" :key="member.id">
        <span class="sheet-team__avatar">{{ member.email.charAt(0).toUpperCase() }}</span>
        <span class="sheet-team__who">
          <strong class="sheet-team__email">{{ member.email }}</strong>
          <small><b v-if="member.role === 'Owner'">Owner</b><template v-else>{{ member.role }}</template> · {{ member.team }} · {{ seenText(member) }}</small>
        </span>
        <span class="sheet-team__factor" :data-on="member.twoFactor" :title="member.twoFactor ? 'Signs in with a code from an authenticator app' : 'Signs in with a password only'">
          <v-icon :icon="member.twoFactor ? 'mdi-shield-check' : 'mdi-shield-off-outline'" size="15" />
          <span>{{ member.twoFactor ? '2FA on' : '2FA off' }}</span>
        </span>
        <UiActionMenu v-if="menuOf(member).length" :items="menuOf(member)" :menu-min-width="220" @select="emit('member', member, $event as MemberAction)">
          <template #activator="{ menuProps }">
            <UiIconButton v-bind="menuProps" icon="mdi-dots-horizontal" :label="`Actions for ${member.email}`" />
          </template>
        </UiActionMenu>
        <span v-else class="sheet-team__spacer" />
      </li>
    </ul>
  </section>
  <p class="sheet-team__note">The owner invites people and sets their roles in the cabinet. You can reset two-factor sign-in for someone who lost their phone or remove a person who left.</p>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { DemoAccount, DemoMember } from '@/adminDemo'
import { since } from '@/components/admin/accounts/accountFacts'
import type { MemberAction } from '@/components/admin/accounts/useAccountActions'
import { useNow } from '@/components/admin/accounts/useNow'
import UiActionMenu, { type UiActionMenuItem } from '@/components/ui/UiActionMenu.vue'
import UiBanner from '@/components/ui/UiBanner.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import type { AccountAction } from '@/components/admin/accounts/accountFacts'

const props = defineProps<{
  account: DemoAccount
}>()

const emit = defineEmits<{
  action: [action: AccountAction]
  member: [member: DemoMember, action: MemberAction]
}>()

const now = useNow()

const members = computed(() => [...props.account.members].sort((left, right) => (left.role === 'Owner' ? -1 : right.role === 'Owner' ? 1 : (right.lastSeenAt ?? 0) - (left.lastSeenAt ?? 0))))
const withoutFactor = computed(() => props.account.members.filter((member) => !member.twoFactor).length)

function seenText(member: DemoMember): string {
  if (member.lastSeenAt === null) return props.account.status === 'invited' ? 'Has not signed in yet' : 'Never signed in'
  return `Seen ${since(member.lastSeenAt, now.value)}`
}

function menuOf(member: DemoMember): UiActionMenuItem[] {
  const items: UiActionMenuItem[] = []
  if (member.twoFactor) items.push({ id: 'reset-2fa', title: 'Reset two-factor…', icon: 'mdi-shield-refresh-outline' })
  if (member.role !== 'Owner') items.push({ id: 'remove', title: 'Remove from account', icon: 'mdi-account-remove-outline' })
  return items
}
</script>

<style scoped>
.sheet-team__card {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  padding: 14px 16px 4px;
}

.sheet-team__head {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 6px 12px;
  justify-content: space-between;
  margin-bottom: 4px;
}

.sheet-team__head h3 {
  font-size: 15px;
  font-weight: 700;
  margin: 0;
}

.sheet-team__warn,
.sheet-team__ok {
  align-items: center;
  display: inline-flex;
  font-size: 12.5px;
  font-weight: 600;
  gap: 5px;
}

.sheet-team__warn {
  color: var(--yellow-strong);
}

.sheet-team__ok {
  color: var(--success-strong);
}

.sheet-team__list {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 0;
  padding: 0;
}

.sheet-team__list li {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  gap: 12px;
  padding: 10px 0;
}

.sheet-team__list li:last-child {
  border-bottom: 0;
}

.sheet-team__avatar {
  align-items: center;
  background: #f3f1ff;
  border-radius: 50%;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: 0 0 32px;
  font-size: 13px;
  font-weight: 700;
  height: 32px;
  justify-content: center;
}

.sheet-team__who {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  line-height: 1.3;
  min-width: 0;
}

.sheet-team__email {
  font-size: 13px;
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sheet-team__who small b {
  color: var(--lm-primary-deep);
  font-weight: 700;
}

.sheet-team__who small {
  color: var(--lm-muted);
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sheet-team__factor {
  align-items: center;
  color: var(--yellow-strong);
  display: inline-flex;
  flex-shrink: 0;
  font-size: 12px;
  font-weight: 600;
  gap: 4px;
  white-space: nowrap;
}

.sheet-team__factor[data-on='true'] {
  color: var(--success-strong);
}

.sheet-team__spacer {
  flex: 0 0 32px;
}

.sheet-team__note {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: 0;
}

@container (max-width: 420px) {
  .sheet-team__factor span {
    display: none;
  }
}
</style>
