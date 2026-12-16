<template>
  <li class="task-row" :data-severity="task.severity" :class="{ 'task-row--done': task.status === 'done' }">
    <span class="task-row__icon" :title="KIND_TITLE[task.kind]"><v-icon :icon="KIND_ICON[task.kind]" size="18" /></span>
    <div class="task-row__what">
      <RouterLink :to="task.path" class="task-row__title">{{ task.title }}</RouterLink>
      <p class="task-row__detail">
        <AccountLink v-if="known" :id="task.accountId" />
        <b v-else-if="task.accountLabel">{{ task.accountLabel }}</b>
        <span>{{ task.detail }}</span>
      </p>
      <p v-if="task.status === 'done'" class="task-row__note">
        <v-icon icon="mdi-check" size="15" />{{ task.note }}<template v-if="task.doneBy"> · {{ nameOf(task.doneBy) }}</template>
      </p>
    </div>
    <span v-if="!task.mine" class="task-row__who" :title="task.assignee">
      <i :class="{ 'is-online': holder?.online }" aria-hidden="true" />{{ holder?.name ?? 'Nobody' }}
    </span>
    <span class="task-row__time" :class="{ 'task-row__time--late': late }">{{ timeText }}</span>
    <div class="task-row__actions">
      <UiActionMenu v-if="task.status !== 'done' && people.length" :items="people" :menu-min-width="220" @select="emit('handOver', task, $event)">
        <template #activator="{ menuProps }">
          <UiButton v-bind="menuProps" variant="outline" class="task-row__button">Hand over</UiButton>
        </template>
      </UiActionMenu>
      <UiButton v-if="task.mine && task.status === 'new'" class="task-row__button" :disabled="saving" @click="emit('take', task)">Take</UiButton>
      <UiButton v-else-if="task.status === 'taken'" class="task-row__button" :disabled="saving" @click="emit('finish', task)">Finish</UiButton>
    </div>
  </li>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import type { DeskTask } from '@/desk'
import AccountLink from '@/components/admin/AccountLink.vue'
import { saving } from '@/components/admin/attempt'
import { ableManagers, isLate, KIND_ICON, KIND_TITLE, managerOf, waitText } from '@/components/admin/tasks/taskModel'
import UiActionMenu from '@/components/ui/UiActionMenu.vue'
import UiButton from '@/components/ui/UiButton.vue'
import { useDeskStore } from '@/stores/desk'

const props = defineProps<{
  task: DeskTask
  now: number
}>()

const emit = defineEmits<{
  take: [task: DeskTask]
  finish: [task: DeskTask]
  handOver: [task: DeskTask, managerId: string]
}>()

const desk = useDeskStore()
const known = computed(() => desk.account(props.task.accountId) !== null)
const holder = computed(() => managerOf(desk.world, props.task.assignee))
const late = computed(() => isLate(props.task, props.now))
const people = computed(() => ableManagers(desk.world, props.task).map((manager) => ({
  id: manager.id,
  title: `${manager.name}${manager.online ? ' · online' : ''}`,
  icon: manager.online ? 'mdi-account-check-outline' : 'mdi-account-outline',
})))
const timeText = computed(() => {
  if (props.task.status === 'done') return `${waitText(props.now - (props.task.doneAt ?? props.now))} ago`
  if (props.task.status === 'taken') return `in work ${waitText(props.now - (props.task.takenAt ?? props.now))}`
  return `waits ${waitText(props.now - props.task.createdAt)}`
})

function nameOf(email: string): string {
  return managerOf(desk.world, email)?.name ?? email
}
</script>

<style scoped>
.task-row {
  --tone-bg: var(--yellow-soft);
  --tone-fg: var(--yellow-strong);
  align-items: center;
  border-top: 1px solid var(--lm-border);
  display: grid;
  gap: 6px 14px;
  grid-template-columns: 34px minmax(0, 1fr) auto auto auto;
  padding: 12px 0;
}

.task-row:first-child {
  border-top: 0;
}

.task-row[data-severity='danger'] {
  --tone-bg: #ffe7eb;
  --tone-fg: #c42f50;
}

.task-row--done {
  --tone-bg: var(--success-soft) !important;
  --tone-fg: var(--success-strong) !important;
}

.task-row__icon {
  align-items: center;
  background: var(--tone-bg);
  border-radius: 10px;
  color: var(--tone-fg);
  display: inline-flex;
  height: 34px;
  justify-content: center;
  width: 34px;
}

.task-row__what {
  min-width: 0;
}

.task-row__title {
  color: var(--lm-foreground);
  font-size: 14.5px;
  font-weight: 700;
  text-decoration: none;
}

.task-row__title:hover {
  color: var(--lm-primary);
  text-decoration: underline;
}

.task-row__detail,
.task-row__note {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 2px 10px;
  margin: 2px 0 0;
}

.task-row__detail b {
  color: var(--lm-foreground);
  font-weight: 500;
}

.task-row__note {
  color: var(--success-strong);
  gap: 4px;
  overflow-wrap: anywhere;
}

.task-row__who {
  align-items: center;
  display: inline-flex;
  font-size: 13px;
  gap: 7px;
  white-space: nowrap;
}

.task-row__who i {
  background: #c3c6d6;
  border-radius: 50%;
  height: 8px;
  width: 8px;
}

.task-row__who i.is-online {
  background: var(--success-strong);
}

.task-row__time {
  color: var(--lm-muted);
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  min-width: 84px;
  text-align: right;
  white-space: nowrap;
}

.task-row__time--late {
  color: #c42f50;
  font-weight: 600;
}

.task-row__actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  min-width: 212px;
}

.task-row--done .task-row__actions {
  display: none;
}

.task-row__button {
  height: 36px !important;
  width: 102px;
}

@container (max-width: 860px) {
  .task-row {
    grid-template-columns: 34px auto minmax(0, 1fr);
  }

  .task-row__what,
  .task-row__actions {
    grid-column: 2 / -1;
  }

  .task-row__who,
  .task-row__time {
    grid-column: 2;
    text-align: left;
  }

  .task-row__who + .task-row__time {
    grid-column: 3;
  }

  .task-row__actions {
    justify-content: flex-start;
    min-width: 0;
  }
}
</style>
