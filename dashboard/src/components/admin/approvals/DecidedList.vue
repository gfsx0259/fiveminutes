<template>
  <div class="decided">
    <div class="decided__bar">
      <p>The last decisions of all kinds. Ones made in this session can be undone.</p>
      <UiSegmented v-model="kind" :items="kinds" />
    </div>
    <ul v-if="shown.length" class="decided__list">
      <li v-for="item in shown" :key="item.key" class="decided__row" :data-approved="item.approved">
        <span class="decided__icon"><v-icon :icon="ICONS[item.kind]" size="20" /></span>
        <div class="decided__main">
          <div class="decided__top">
            <strong>{{ item.title }}</strong>
            <b class="decided__chip" :data-approved="item.approved">{{ chipText(item) }}</b>
          </div>
          <p class="decided__who">
            <AccountLink :id="item.accountId" />
            <template v-if="item.otherId"><v-icon icon="mdi-swap-horizontal" size="14" /><AccountLink :id="item.otherId" /></template>
          </p>
          <p class="decided__meta">{{ item.by ? `by ${nameOf(item.by)}` : 'by a manager' }} · {{ stamp(item.at) }}</p>
          <p v-if="item.note" class="decided__note">“{{ item.note }}”</p>
        </div>
        <UiButton v-if="item.undoable" variant="outline" icon="mdi-undo" class="decided__undo" @click="emit('undo', item)">Undo</UiButton>
      </li>
    </ul>
    <UiEmpty v-else icon="mdi-history" title="No decisions yet" text="Approved and rejected caps, wallets and checks show up here with who decided and why.">
      <UiButton v-if="kind !== 'all'" variant="outline" icon="mdi-refresh" @click="kind = 'all'">Show all</UiButton>
    </UiEmpty>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import AccountLink from '@/components/admin/AccountLink.vue'
import type { DecidedItem } from '@/components/admin/approvals/approvalsModel'
import type { DecisionKind } from '@/components/admin/approvals/decisionLog'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import { stamp } from '@/dates'
import { useAdminDemoStore } from '@/stores/adminDemo'

const props = defineProps<{
  items: DecidedItem[]
}>()

const emit = defineEmits<{
  undo: [item: DecidedItem]
}>()

const demo = useAdminDemoStore()
const kind = ref<DecisionKind | 'all'>('all')

const ICONS: Record<DecisionKind, string> = {
  cap: 'mdi-speedometer',
  wallet: 'mdi-wallet-outline',
  check: 'mdi-link-variant',
}

const kinds = [
  { title: 'All', value: 'all' },
  { title: 'Caps', value: 'cap' },
  { title: 'Wallets', value: 'wallet' },
  { title: 'Checks', value: 'check' },
]

const shown = computed(() => props.items.filter((item) => kind.value === 'all' || item.kind === kind.value))

function chipText(item: DecidedItem): string {
  if (item.kind === 'check') return 'Checked'
  return item.approved ? 'Approved' : 'Rejected'
}

function nameOf(email: string): string {
  return demo.world.managers.find((manager) => manager.email === email)?.name ?? email
}
</script>

<style scoped>
.decided__bar {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 16px;
  justify-content: space-between;
  margin-bottom: 12px;
}

.decided__bar p {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.decided__list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.decided__row {
  align-items: flex-start;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-left: 4px solid var(--success-strong);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  display: flex;
  gap: 14px;
  padding: 14px 18px;
}

.decided__row[data-approved='false'] {
  border-left-color: #d6324f;
}

.decided__icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 12px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: none;
  height: 38px;
  justify-content: center;
  width: 38px;
}

.decided__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}

.decided__top {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 4px 10px;
}

.decided__top strong {
  font-size: 14.5px;
}

.decided__chip {
  background: var(--success-soft);
  border-radius: 999px;
  color: var(--success-strong);
  font-size: 11.5px;
  padding: 2px 9px;
}

.decided__chip[data-approved='false'] {
  background: #fde8ed;
  color: #b3263f;
}

.decided__who,
.decided__meta,
.decided__note {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 6px;
  margin: 0;
}

.decided__meta {
  color: var(--lm-muted);
  font-size: 12.5px;
}

.decided__note {
  color: var(--lm-foreground);
  overflow-wrap: anywhere;
}

.decided__undo {
  flex: none;
}

@media (max-width: 600px) {
  .decided__row {
    flex-wrap: wrap;
    padding: 12px 14px;
  }

  .decided__undo {
    width: 100%;
  }
}
</style>
