<template>
  <article class="check-card" :data-blocked="pair.blocked" :data-checked="pair.checked">
    <div class="check-card__body">
      <div class="check-card__pair">
        <span class="check-card__side">
          <AccountLink :id="pair.left.id" />
          <RouterLink :to="`/companies?account=${pair.left.id}`" class="check-card__open">Open card</RouterLink>
        </span>
        <v-icon icon="mdi-swap-horizontal" size="20" class="check-card__swap" aria-hidden="true" />
        <span class="check-card__side">
          <span class="check-card__other">
            <AccountLink :id="pair.right.id" />
            <b v-if="pair.right.status === 'blocked'" class="check-card__chip check-card__chip--bad">Blocked</b>
          </span>
          <RouterLink :to="`/companies?account=${pair.right.id}`" class="check-card__open">Open card</RouterLink>
        </span>
      </div>
      <p class="check-card__sentence">
        <v-icon :icon="pair.blocked ? 'mdi-alert-circle-outline' : 'mdi-information-outline'" size="16" />
        {{ pairSentence(pair) }}
        <b v-if="pair.fresh && !pair.checked" class="check-card__chip">New</b>
        <b v-if="pair.checked" class="check-card__chip check-card__chip--ok">Checked</b>
      </p>
      <ul class="check-card__kinds">
        <li v-for="kind in pair.kinds" :key="kind"><v-icon :icon="KIND_ICON[kind]" size="14" />{{ KIND_TITLE[kind] }}</li>
      </ul>
    </div>
    <div class="check-card__actions">
      <UiButton variant="outline" icon="mdi-note-plus-outline" @click="emit('note', pair)">Add note</UiButton>
      <UiButton v-if="!pair.checked" icon="mdi-check" @click="emit('check', pair)">Mark as checked</UiButton>
      <UiButton v-else variant="ghost" icon="mdi-undo" @click="emit('check', pair)">Reopen</UiButton>
    </div>
  </article>
</template>

<script setup lang="ts">
import { RouterLink } from 'vue-router'
import AccountLink from '@/components/admin/AccountLink.vue'
import { KIND_ICON, KIND_TITLE, pairSentence, type CheckPair } from '@/components/admin/approvals/approvalsModel'
import UiButton from '@/components/ui/UiButton.vue'

defineProps<{
  pair: CheckPair
}>()

const emit = defineEmits<{
  check: [pair: CheckPair]
  note: [pair: CheckPair]
}>()
</script>

<style scoped>
.check-card {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-left: 4px solid #e3a21a;
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  display: flex;
  flex-wrap: wrap;
  gap: 14px 24px;
  justify-content: space-between;
  padding: 16px 20px;
}

.check-card[data-blocked='true'] {
  border-left-color: #d6324f;
}

.check-card[data-checked='true'] {
  border-left-color: var(--success-strong);
  opacity: 0.8;
}

.check-card__body {
  display: flex;
  flex: 1 1 380px;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.check-card__pair {
  align-items: flex-start;
  display: flex;
  flex-wrap: wrap;
  gap: 6px 12px;
}

.check-card__side {
  display: flex;
  flex-direction: column;
  font-size: 16px;
  font-weight: 700;
  gap: 2px;
  min-width: 0;
}

.check-card__other {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  min-width: 0;
}

.check-card__swap {
  color: var(--lm-muted);
  margin-top: 1px;
}

.check-card__open {
  color: var(--lm-primary);
  font-size: 12px;
  font-weight: 500;
  text-decoration: none;
}

.check-card__open:hover {
  text-decoration: underline;
}

.check-card__sentence {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-size: 14px;
  gap: 6px;
  margin: 0;
}

.check-card__chip {
  background: var(--yellow-soft);
  border-radius: 999px;
  color: var(--yellow-strong);
  font-size: 11px;
  font-weight: 700;
  padding: 2px 8px;
}

.check-card__chip--bad {
  background: #fde8ed;
  color: #b3263f;
}

.check-card__chip--ok {
  background: var(--success-soft);
  color: var(--success-strong);
}

.check-card__kinds {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.check-card__kinds li {
  align-items: center;
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-muted);
  display: inline-flex;
  font-size: 12px;
  gap: 5px;
  padding: 3px 10px;
}

.check-card__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

@media (max-width: 600px) {
  .check-card {
    padding: 14px;
  }

  .check-card__actions {
    width: 100%;
  }

  .check-card__actions > * {
    flex: 1 1 auto;
  }
}
</style>
