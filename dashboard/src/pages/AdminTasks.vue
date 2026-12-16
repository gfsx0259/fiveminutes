<template>
  <div class="admin-tasks">
    <div class="page-head admin-tasks__head">
      <div>
        <h1>Tasks</h1>
        <p>Every problem has one person on it. Only they and their head see the task.</p>
      </div>
      <UiSegmented v-if="team.length || scope === 'team'" v-model="scope" :items="scopeItems" aria-label="Whose tasks" />
    </div>

    <UiTableCard>
      <div class="admin-tasks__toolbar">
        <UiSegmented v-model="view" :items="viewItems" aria-label="Task status" />
        <div class="admin-tasks__filter">
          <UiSelect v-model="kind" :items="kindItems" placeholder="Any type" empty-label="Any type" clearable />
        </div>
        <div v-if="scope === 'team'" class="admin-tasks__filter">
          <UiSelect v-model="holder" :items="holderItems" placeholder="Any manager" empty-label="Any manager" clearable />
        </div>
      </div>

      <div class="admin-tasks__body">
        <UiEmpty
          v-if="shown.length === 0"
          :icon="kind || holder ? 'mdi-filter-variant-remove' : 'mdi-check-all'"
          :title="kind || holder ? 'Nothing matches' : view === 'done' ? 'No finished tasks in 7 days' : 'No open tasks'"
          :text="kind || holder ? 'Change the filters to see more.' : view === 'done' ? 'Finished and solved tasks stay here for a week.' : 'A new problem comes here by itself and goes to a manager who is online.'"
          compact
          plain
        />
        <section v-for="group in groups" :key="group.title" class="admin-tasks__group">
          <h2>{{ group.title }} <b>{{ group.tasks.length }}</b></h2>
          <ul>
            <TaskRow v-for="task in group.tasks" :key="task.id" :task="task" :now="now" @take="take" @finish="finishing = $event" @hand-over="handOver" />
          </ul>
        </section>
      </div>
    </UiTableCard>

    <ReasonDialog
      :open="finishing !== null"
      :title="finishing ? `Finish “${finishing.title}”?` : ''"
      hint="The note stays in the task and goes to Activity. If the problem is still there in 24 hours, a new task comes."
      icon="mdi-check-circle-outline"
      tone="info"
      submit-label="Finish"
      submit-icon="mdi-check"
      reason-label="What was done"
      placeholder="Called the partner, they top up today"
      @close="finishing = null"
      @submit="finish"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { DeskTask, TaskKind } from '@/desk'
import ReasonDialog from '@/components/admin/accounts/ReasonDialog.vue'
import { useNow } from '@/components/admin/accounts/useNow'
import { attempt } from '@/components/admin/attempt'
import TaskRow from '@/components/admin/tasks/TaskRow.vue'
import { byUrgency, isLate, KIND_TITLE, managerOf } from '@/components/admin/tasks/taskModel'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { showToast } from '@/composables/useToast'
import { useDeskStore } from '@/stores/desk'

const desk = useDeskStore()
const route = useRoute()
const router = useRouter()
const now = useNow()

const view = ref('open')
const kind = ref<string | null>(null)
const holder = ref<string | null>(null)
const finishing = ref<DeskTask | null>(null)

const mine = computed(() => desk.world.tasks.filter((task) => task.mine))
const team = computed(() => desk.world.tasks.filter((task) => !task.mine))
const opening = openOf(mine.value) === 0 && openOf(team.value) > 0 ? 'team' : 'mine'
const scope = computed({
  get: () => (route.query.scope === 'team' || route.query.scope === 'mine' ? route.query.scope : opening),
  set: (value: string) => {
    void router.replace({ query: { ...route.query, scope: value } })
  },
})
const scoped = computed(() => (scope.value === 'team' ? team.value : mine.value))

function openOf(tasks: DeskTask[]): number {
  return tasks.filter((task) => task.status !== 'done').length
}

const scopeItems = computed(() => [
  { title: `Mine · ${openOf(mine.value)}`, value: 'mine' },
  { title: `My team · ${openOf(team.value)}`, value: 'team' },
])
const viewItems = [
  { title: 'Open', value: 'open' },
  { title: 'Done', value: 'done' },
]
const kindItems = computed(() => [...new Set(scoped.value.map((task) => task.kind))].map((value: TaskKind) => ({ title: KIND_TITLE[value], value })))
const holderItems = computed(() => [...new Set(team.value.map((task) => task.assignee))].map((email) => ({ title: managerOf(desk.world, email)?.name ?? 'Nobody', value: email || 'nobody' })))

const shown = computed(() => scoped.value
  .filter((task) => (task.status === 'done') === (view.value === 'done'))
  .filter((task) => !kind.value || task.kind === kind.value)
  .filter((task) => scope.value !== 'team' || !holder.value || (task.assignee || 'nobody') === holder.value))

const groups = computed(() => {
  if (view.value === 'done') {
    return [{ title: 'Last 7 days', tasks: [...shown.value].sort((left, right) => (right.doneAt ?? 0) - (left.doneAt ?? 0)) }].filter((group) => group.tasks.length)
  }
  const fresh = shown.value.filter((task) => task.status === 'new').sort(byUrgency)
  return [
    { title: 'Nobody took it in time', tasks: fresh.filter((task) => isLate(task, now.value)) },
    { title: 'New', tasks: fresh.filter((task) => !isLate(task, now.value)) },
    { title: 'In work', tasks: shown.value.filter((task) => task.status === 'taken').sort(byUrgency) },
  ].filter((group) => group.tasks.length)
})

watch([scope, view], () => {
  kind.value = null
  holder.value = null
})

async function take(task: DeskTask): Promise<void> {
  await attempt(() => desk.changeTask(task.id, 'take'), 'The task is not taken')
}

async function finish(note: string): Promise<void> {
  const task = finishing.value
  if (!task || !await attempt(() => desk.changeTask(task.id, 'finish', { note }), 'The task is not finished')) return
  finishing.value = null
  showToast('Task finished')
}

async function handOver(task: DeskTask, managerId: string): Promise<void> {
  if (!await attempt(() => desk.changeTask(task.id, 'hand-over', { manager: managerId }), 'The task is not handed over')) return
  showToast(`The task is with ${desk.world.managers.find((manager) => manager.id === managerId)?.name ?? 'another manager'}`)
}
</script>

<style scoped>
.admin-tasks__head {
  flex-wrap: wrap;
}

.admin-tasks__toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.admin-tasks__filter {
  flex: 0 1 200px;
}

.admin-tasks__body {
  container-type: inline-size;
}

.admin-tasks__group {
  margin-top: 18px;
}

.admin-tasks__group h2 {
  color: var(--lm-muted);
  font-size: 13px;
  font-weight: 600;
  margin: 0;
}

.admin-tasks__group h2 b {
  color: var(--lm-foreground);
}

.admin-tasks__group ul {
  list-style: none;
  margin: 0;
  padding: 0;
}

@media (max-width: 600px) {
  .admin-tasks__filter {
    flex: 1 1 100%;
  }
}
</style>
