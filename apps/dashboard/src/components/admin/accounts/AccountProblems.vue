<template>
  <section class="account-problems" aria-label="Needs attention">
    <ul v-if="problems.length" class="account-problems__list">
      <li v-for="problem in problems" :key="problem.key" :data-tone="problem.tone">
        <span class="account-problems__icon"><v-icon :icon="ICONS[problem.key]" size="18" /></span>
        <div class="account-problems__text">
          <strong>{{ problem.title }}</strong>
          <span>{{ problem.text }}</span>
          <div class="account-problems__fixes">
            <template v-for="fix in problem.fixes" :key="fix.label">
              <UiButton v-if="fix.action" variant="outline" :icon="fix.icon" @click="emit('action', fix.action)">{{ fix.label }}</UiButton>
              <UiButton v-else-if="fix.to" variant="ghost" :icon="fix.icon" :to="fix.to">{{ fix.label }}</UiButton>
              <UiButton v-else-if="fix.href" variant="ghost" :icon="fix.icon" :href="fix.href">{{ fix.label }}</UiButton>
            </template>
          </div>
        </div>
      </li>
    </ul>
    <div v-else class="account-problems__fine">
      <v-icon icon="mdi-check-circle-outline" size="20" />
      <span>{{ fine }}</span>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { AccountAction, AccountProblem, ProblemKey } from '@/components/admin/accounts/accountFacts'
import UiButton from '@/components/ui/UiButton.vue'

defineProps<{
  problems: AccountProblem[]
  fine: string
}>()

const emit = defineEmits<{
  action: [action: AccountAction]
}>()

const ICONS: Record<ProblemKey, string> = {
  blocked: 'mdi-cancel',
  paused: 'mdi-pause-circle-outline',
  invited: 'mdi-email-outline',
  'low-balance': 'mdi-wallet-outline',
  'crm-failing': 'mdi-lan-disconnect',
  'crm-paused': 'mdi-pause',
  silent: 'mdi-timer-sand',
  withdrawal: 'mdi-arrow-top-right',
  'two-factor': 'mdi-shield-alert-outline',
}
</script>

<style scoped>
.account-problems__list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.account-problems__list li {
  --tone-bg: #f3f6ff;
  --tone-border: #d6e0fb;
  --tone-fg: #345caa;
  background: var(--tone-bg);
  border: 1px solid var(--tone-border);
  border-radius: 14px;
  display: flex;
  gap: 12px;
  padding: 14px;
}

.account-problems__list li[data-tone='danger'] {
  --tone-bg: #fff5f7;
  --tone-border: #f0c4cd;
  --tone-fg: #c42f50;
}

.account-problems__list li[data-tone='warning'] {
  --tone-bg: #fffaf0;
  --tone-border: #f3d9a6;
  --tone-fg: var(--yellow-strong);
}

.account-problems__icon {
  align-items: center;
  background: #fff;
  border-radius: 10px;
  color: var(--tone-fg);
  display: inline-flex;
  flex: 0 0 34px;
  height: 34px;
  justify-content: center;
}

.account-problems__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}

.account-problems__text strong {
  color: var(--lm-foreground);
  font-size: 14px;
}

.account-problems__text > span {
  color: var(--lm-muted);
  font-size: 13px;
  line-height: 1.45;
}

.account-problems__fixes {
  --lm-control-height: 32px;
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 8px;
}

.account-problems__fixes :deep(.ui-btn) {
  background: #fff !important;
  font-size: 12.5px;
  padding-inline: 10px;
}

.account-problems__fixes :deep(.ui-btn--ghost) {
  background: transparent !important;
}

.account-problems__fine {
  align-items: center;
  background: var(--success-soft);
  border-radius: 14px;
  color: var(--success-strong);
  display: flex;
  font-size: 13px;
  font-weight: 600;
  gap: 10px;
  line-height: 1.4;
  padding: 12px 14px;
}

.account-problems__fine .v-icon {
  flex: 0 0 auto;
}
</style>
