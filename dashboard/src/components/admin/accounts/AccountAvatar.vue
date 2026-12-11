<template>
  <span class="account-avatar" :data-role="role" :data-size="size" aria-hidden="true">{{ initialsOf(name) }}</span>
</template>

<script setup lang="ts">
import type { AccountRole } from '@/adminDemo'
import { initialsOf } from '@/components/admin/accounts/accountFacts'

withDefaults(defineProps<{
  name: string
  role: AccountRole
  size?: 'small' | 'large'
}>(), {
  size: 'small',
})
</script>

<style scoped>
.account-avatar {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 10px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: 0 0 34px;
  font-size: 12.5px;
  font-weight: 700;
  height: 34px;
  justify-content: center;
  letter-spacing: 0.2px;
}

.account-avatar[data-role='buyer'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.account-avatar[data-size='large'] {
  border-radius: 14px;
  flex-basis: 50px;
  font-size: 17px;
  height: 50px;
}
</style>
