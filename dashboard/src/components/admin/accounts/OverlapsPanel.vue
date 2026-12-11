<template>
  <ul v-if="items.length" class="overlaps">
    <li v-for="item in items" :key="`${item.kind}:${item.value}:${item.otherId}`" :data-hard="isBlocked(item)">
      <v-icon :icon="KIND_ICON[item.kind]" size="17" />
      <span class="overlaps__text">
        <span>
          {{ overlapSentence(item.kind) }}
          <AccountLink v-if="linked" :id="item.otherId" class="overlaps__link" />
          <b v-else>{{ nameOf(item.otherId) }}</b>
          <em v-if="statusOf(item.otherId) !== 'active'">({{ statusOf(item.otherId) }})</em>
        </span>
        <small>{{ item.value }}</small>
      </span>
    </li>
  </ul>
  <p v-else class="overlaps__none"><v-icon icon="mdi-check-circle-outline" size="17" />No matches with other companies.</p>
</template>

<script setup lang="ts">
import type { DemoOverlap } from '@/adminDemo'
import { overlapSentence } from '@/components/admin/accounts/accountFacts'
import AccountLink from '@/components/admin/AccountLink.vue'
import { useAdminDemoStore } from '@/stores/adminDemo'

withDefaults(defineProps<{
  items: DemoOverlap[]
  linked?: boolean
}>(), {
  linked: true,
})

const demo = useAdminDemoStore()

const KIND_ICON: Record<DemoOverlap['kind'], string> = {
  wallet: 'mdi-wallet-outline',
  telegram: 'mdi-send-outline',
  ip: 'mdi-ip-network-outline',
  domain: 'mdi-at',
}

function nameOf(id: string): string {
  return demo.account(id)?.name ?? 'another company'
}

function statusOf(id: string): string {
  return demo.account(id)?.status ?? 'active'
}

function isBlocked(item: DemoOverlap): boolean {
  return statusOf(item.otherId) === 'blocked'
}
</script>

<style scoped>
.overlaps {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.overlaps li {
  align-items: flex-start;
  background: var(--yellow-soft);
  border-radius: 10px;
  color: var(--yellow-strong);
  display: flex;
  gap: 10px;
  padding: 9px 12px;
}

.overlaps li[data-hard='true'] {
  background: #fde8ed;
  color: #b82732;
}

.overlaps .v-icon {
  flex: 0 0 auto;
  margin-top: 1px;
}

.overlaps__text {
  color: var(--lm-foreground);
  display: flex;
  flex-direction: column;
  font-size: 13.5px;
  gap: 1px;
  line-height: 1.4;
  min-width: 0;
}

.overlaps__text em {
  margin-left: 4px;
  color: inherit;
  font-style: normal;
  font-weight: 600;
}

.overlaps__text small {
  color: var(--lm-muted);
  font-size: 12px;
  overflow-wrap: anywhere;
}

.overlaps__link {
  font-weight: 700;
  vertical-align: bottom;
}

.overlaps__none {
  align-items: center;
  color: var(--success-strong);
  display: flex;
  font-size: 13.5px;
  gap: 8px;
  margin: 0;
}
</style>
