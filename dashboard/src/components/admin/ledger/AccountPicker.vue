<template>
  <UiSelect
    v-model="model"
    :items="items"
    searchable
    search-placeholder="Name or email"
    :placeholder="placeholder"
    :empty-label="emptyLabel"
    :clearable="clearable"
    :menu-min-width="320"
  >
    <template #value="{ items: chosen }">
      <span v-if="chosen.length && pickedAccount" class="account-pick__value">
        <i class="account-pick__dot" :data-role="pickedAccount.role" aria-hidden="true" />
        <span class="account-pick__name">{{ pickedAccount.name }}</span>
      </span>
      <span v-else class="account-pick__placeholder">{{ placeholder }}</span>
    </template>
    <template #option="{ item }">
      <div v-if="accountOf(item.value)" class="account-pick__option">
        <i class="account-pick__dot" :data-role="accountOf(item.value)!.role" aria-hidden="true" />
        <div class="account-pick__text">
          <strong>{{ accountOf(item.value)!.name }}</strong>
          <small>{{ roleTitle(accountOf(item.value)!.role) }} · {{ accountOf(item.value)!.email }}</small>
        </div>
        <b v-if="showBalance" class="account-pick__balance">{{ centsText(accountOf(item.value)!.balanceCents) }}</b>
      </div>
    </template>
  </UiSelect>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { AccountRole, DemoAccount } from '@/adminDemo'
import UiSelect from '@/components/ui/UiSelect.vue'
import { centsText, roleTitle } from '@/components/admin/ledger/ledgerModel'
import { useAdminDemoStore } from '@/stores/adminDemo'

const props = withDefaults(defineProps<{
  role?: AccountRole | ''
  placeholder?: string
  emptyLabel?: string
  clearable?: boolean
  showBalance?: boolean
}>(), {
  role: '',
  placeholder: 'Any account',
  emptyLabel: '',
  clearable: false,
  showBalance: false,
})

const model = defineModel<string | null>({ default: null })

const demo = useAdminDemoStore()

const accounts = computed(() => demo.accounts
  .filter((account) => !props.role || account.role === props.role)
  .slice()
  .sort((left, right) => (left.role === right.role ? left.name.localeCompare(right.name) : left.role === 'partner' ? -1 : 1)))

const items = computed(() => accounts.value.map((account) => ({ title: `${account.name} ${account.email}`, value: account.id })))

const pickedAccount = computed(() => demo.account(model.value))

function accountOf(id: string | number): DemoAccount | null {
  return demo.account(String(id))
}
</script>

<style scoped>
.account-pick__value,
.account-pick__option {
  align-items: center;
  display: flex;
  gap: 9px;
  min-width: 0;
  width: 100%;
}

.account-pick__placeholder {
  color: var(--lm-muted);
}

.account-pick__dot {
  border-radius: 50%;
  display: inline-block;
  flex: 0 0 8px;
  height: 8px;
  width: 8px;
}

.account-pick__dot[data-role='partner'] {
  background: var(--lm-primary);
}

.account-pick__dot[data-role='buyer'] {
  background: var(--success-strong);
}

.account-pick__name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.account-pick__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  line-height: 1.3;
  min-width: 0;
}

.account-pick__text strong {
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.account-pick__text small {
  color: var(--lm-muted);
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.account-pick__balance {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
</style>
