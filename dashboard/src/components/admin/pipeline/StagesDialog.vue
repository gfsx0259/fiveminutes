<template>
  <FormDialog
    :model-value="open"
    :title="`Edit stages: ${ROLE_PLURAL[role]}`"
    hint="Rename, reorder and set how many days a company may stay in a stage before it is flagged."
    icon="mdi-view-column-outline"
    submit-label="Save stages"
    :error="tried ? problem : ''"
    :loading="saving"
    :max-width="640"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <ol class="stages">
      <li class="stages__legend" aria-hidden="true">
        <span>Stage</span>
        <span>Flag, days</span>
      </li>
      <li v-for="(stage, index) in draft" :key="stage.id" class="stages__row">
        <div class="stages__order">
          <UiIconButton icon="mdi-chevron-up" label="Move up" :disabled="index === 0 || locked(stage)" @click="shift(index, -1)" />
          <UiIconButton icon="mdi-chevron-down" label="Move down" :disabled="index === draft.length - 1 || locked(stage) || locked(draft[index + 1])" @click="shift(index, 1)" />
        </div>
        <div class="stages__name">
          <UiInput v-model="stage.title" placeholder="Stage name" :aria-label="`Name of stage ${index + 1}`" />
          <small>{{ note(stage) }}</small>
        </div>
        <UiInput
          class="stages__days"
          :model-value="stage.stallDays"
          inputmode="numeric"
          placeholder="Never"
          :aria-label="`Days limit for ${stage.title}`"
          @update:model-value="stage.stallDays = parseDays($event)"
        />
        <UiIconButton icon="mdi-trash-can-outline" :label="removeLabel(stage)" :disabled="!removable(stage)" @click="remove(index)" />
      </li>
    </ol>
    <div class="stages__foot">
      <UiButton variant="outline" icon="mdi-plus" @click="add">Add stage</UiButton>
      <UiButton variant="ghost" icon="mdi-restore" @click="emit('reset')">Reset to default</UiButton>
    </div>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { ROLE_PLURAL, type AccountRole, type DeskStage } from '@/desk'
import { saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'
import { STOPPED_STAGE } from '@/components/admin/pipeline/pipelineModel'
import UiButton from '@/components/ui/UiButton.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import UiInput from '@/components/ui/UiInput.vue'

const props = defineProps<{
  open: boolean
  role: AccountRole
  stages: DeskStage[]
  counts: Record<string, number>
}>()

const emit = defineEmits<{
  close: []
  save: [stages: DeskStage[]]
  reset: []
}>()

const draft = ref<DeskStage[]>([])
const tried = ref(false)

watch(() => props.open, (value) => {
  if (!value) return
  draft.value = props.stages.map((stage) => ({ ...stage }))
  tried.value = false
}, { immediate: true })

const problem = computed(() => (draft.value.some((stage) => stage.title.trim() === '') ? 'Every stage needs a name' : ''))

function locked(stage: DeskStage | undefined): boolean {
  return stage?.id === STOPPED_STAGE
}

function removable(stage: DeskStage): boolean {
  return stage.id !== STOPPED_STAGE && stage.id !== 'active' && (props.counts[stage.id] ?? 0) === 0
}

function removeLabel(stage: DeskStage): string {
  if (stage.id === STOPPED_STAGE || stage.id === 'active') return 'This stage is needed for the figures'
  const count = props.counts[stage.id] ?? 0
  return count ? `Move its ${count} ${count === 1 ? 'company' : 'companies'} first` : 'Remove stage'
}

function note(stage: DeskStage): string {
  if (stage.id === STOPPED_STAGE) return 'Always last: where Win back works'
  if (stage.id === 'active') return 'Needed for the conversion figure'
  const count = props.counts[stage.id] ?? 0
  return `${count} ${count === 1 ? 'company' : 'companies'} here`
}

function parseDays(value: string): number {
  const parsed = Number.parseInt(value.replace(/\D/g, ''), 10)
  return Number.isFinite(parsed) ? Math.min(parsed, 365) : 0
}

function shift(index: number, step: number): void {
  const next = index + step
  const item = draft.value[index]
  const other = draft.value[next]
  if (!item || !other) return
  draft.value.splice(index, 1)
  draft.value.splice(next, 0, item)
}

function add(): void {
  const at = draft.value.findIndex((stage) => stage.id === STOPPED_STAGE)
  const stage: DeskStage = { id: `custom_${crypto.randomUUID().slice(0, 8)}`, title: '', hint: 'Added by the team', stallDays: 7 }
  draft.value.splice(at === -1 ? draft.value.length : at, 0, stage)
}

function remove(index: number): void {
  draft.value.splice(index, 1)
}

function submit(): void {
  tried.value = true
  if (problem.value) return
  emit('save', draft.value.map((stage) => ({ ...stage, title: stage.title.trim() })))
}
</script>

<style scoped>
.stages {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.stages__legend,
.stages__row {
  align-items: center;
  display: grid;
  gap: 10px;
  grid-template-columns: 60px minmax(0, 1fr) 96px 40px;
}

.stages__legend {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  padding: 0;
}

.stages__legend span:first-child {
  grid-column: 2;
}

.stages__row {
  background: #f7f7ff;
  border-radius: 12px;
  padding: 8px 10px 8px 6px;
}

.stages__order {
  display: flex;
  flex-direction: column;
}

.stages__name {
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}

.stages__name small {
  color: var(--lm-muted);
  font-size: 11.5px;
}

.stages__foot {
  padding-bottom: 6px;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: space-between;
}

@media (max-width: 520px) {
  .stages__legend,
  .stages__row {
    grid-template-columns: 34px minmax(0, 1fr) 56px 34px;
    gap: 6px;
  }

  .stages__legend span:last-child {
    font-size: 11px;
  }
}
</style>
