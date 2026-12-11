<template>
  <div class="account-strip-wrap">
  <section class="account-strip" :data-role="account.role" aria-label="Account statement">
    <span class="account-strip__icon"><v-icon :icon="account.role === 'partner' ? 'mdi-handshake-outline' : 'mdi-account-tie-outline'" size="22" /></span>
    <div class="account-strip__who">
      <span class="account-strip__title">
        <AccountLink :id="account.id" class="account-strip__name" />
        <StatusChip :status="account.status" :label="statusTitle" :tone="statusTone" />
      </span>
      <small>{{ roleTitle(account.role) }} · {{ account.email }} · statement for the chosen period</small>
    </div>
    <dl class="account-strip__figures">
      <div>
        <dt>Balance now</dt>
        <dd><strong>{{ centsText(account.balanceCents) }}</strong></dd>
      </div>
      <div v-if="account.role === 'partner'">
        <dt>Spends a day</dt>
        <dd>{{ dailyCents ? centsText(dailyCents) : '—' }}</dd>
      </div>
      <div v-if="account.role === 'partner'">
        <dt>Lasts</dt>
        <dd :class="{ 'account-strip__low': runway !== null && runway < 2 }">{{ runwayText }}</dd>
      </div>
      <div v-if="account.role === 'buyer'">
        <dt>Held for withdrawal</dt>
        <dd>{{ account.heldCents ? centsText(account.heldCents) : '—' }}</dd>
      </div>
    </dl>
    <div class="account-strip__actions">
      <UiButton variant="outline" icon="mdi-plus-minus-variant" @click="emit('adjust')">Adjust balance</UiButton>
      <UiIconButton icon="mdi-close" label="Show all accounts" variant="outline" @click="emit('clear')" />
    </div>
  </section>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { dailySpendCents, runwayDays, type DemoAccount } from '@/adminDemo'
import AccountLink from '@/components/admin/AccountLink.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import { centsText, roleTitle } from '@/components/admin/ledger/ledgerModel'
import { useAdminDemoStore } from '@/stores/adminDemo'

const props = defineProps<{
  account: DemoAccount
}>()

const emit = defineEmits<{
  adjust: []
  clear: []
}>()

const demo = useAdminDemoStore()

const dailyCents = computed(() => (props.account.role === 'partner' ? dailySpendCents(demo.world, props.account.id) : 0))
const runway = computed(() => runwayDays(demo.world, props.account))

const runwayText = computed(() => {
  if (runway.value === null) return '—'
  if (runway.value < 1) return `${Math.max(1, Math.round(runway.value * 24))} hours`
  return `${runway.value.toFixed(1)} days`
})

const statusTitle = computed(() => props.account.status.charAt(0).toUpperCase() + props.account.status.slice(1))

const statusTone = computed(() => {
  const status = props.account.status
  if (status === 'active') return 'success'
  if (status === 'paused') return 'warning'
  if (status === 'blocked') return 'error'
  return 'lavender'
})
</script>

<style scoped>
.account-strip-wrap {
  container-type: inline-size;
  margin-bottom: 16px;
  min-width: 0;
}

.account-strip {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  display: grid;
  gap: 12px 20px;
  grid-template-columns: 46px minmax(0, 1fr) auto auto;
  padding: 14px 18px;
}

.account-strip__icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 12px;
  color: var(--lm-primary);
  display: inline-flex;
  height: 46px;
  justify-content: center;
  width: 46px;
}

.account-strip[data-role='buyer'] .account-strip__icon {
  background: var(--success-soft);
  color: var(--success-strong);
}

.account-strip__who {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.account-strip__title {
  align-items: center;
  display: flex;
  gap: 10px;
  min-width: 0;
}

.account-strip__name {
  font-size: 17px;
  font-weight: 700;
  min-width: 0;
}

.account-strip__who small {
  color: var(--lm-muted);
  font-size: 12.5px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.account-strip__figures {
  display: flex;
  gap: 22px;
  margin: 0;
}

.account-strip__figures dt {
  color: var(--lm-muted);
  font-size: 12px;
  white-space: nowrap;
}

.account-strip__figures dd {
  font-size: 15px;
  font-variant-numeric: tabular-nums;
  margin: 0;
  white-space: nowrap;
}

.account-strip__figures strong {
  font-size: 18px;
}

.account-strip__low {
  color: #b82732;
  font-weight: 700;
}

.account-strip__actions {
  align-items: center;
  display: flex;
  gap: 8px;
}

@container (max-width: 900px) {
  .account-strip {
    grid-template-columns: 46px minmax(0, 1fr) auto;
  }

  .account-strip__figures {
    grid-column: 1 / -1;
    grid-row: 2;
  }
}

@container (max-width: 560px) {
  .account-strip {
    grid-template-columns: 46px minmax(0, 1fr);
  }

  .account-strip__figures {
    flex-wrap: wrap;
    gap: 10px 22px;
  }

  .account-strip__actions {
    grid-column: 1 / -1;
    grid-row: 3;
  }

  .account-strip__actions > :first-child {
    flex: 1;
  }
}
</style>
