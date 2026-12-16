<template>
  <section
    class="pcol"
    :class="{ 'pcol--over': over, 'pcol--single': single, 'pcol--closed': closed }"
    :aria-label="column.stage.title"
    @dragover="onOver"
    @dragleave="onLeave"
    @drop.prevent="onDrop"
  >
    <header class="pcol__head">
      <div class="pcol__title">
        <h2>{{ column.stage.title }}</h2>
        <span class="pcol__count">{{ column.cards.length }}</span>
        <UiHint :text="column.stage.hint" />
      </div>
      <p class="pcol__summary">
        <span>{{ column.summary || column.stage.hint }}</span>
      </p>
      <p class="pcol__meta">
        <span v-if="column.stuck > 0" class="pcol__stuck"><v-icon icon="mdi-timer-alert-outline" size="13" />{{ column.stuck }} stuck</span>
        <span v-if="column.onward !== null" class="pcol__onward" title="Share of companies that reached this stage and moved further"><v-icon icon="mdi-arrow-right" size="13" />{{ column.onward }}% moved on</span>
      </p>
    </header>

    <div class="pcol__cards">
      <PipelineCardView
        v-for="card in column.cards"
        :key="card.key"
        :card="card"
        :stage="column.stage"
        :stages="stages"
        :now="now"
        :manager-label="managerLabel(card.manager)"
        :manager-full="managerFull(card.manager)"
        :dragging="draggingKey === card.key"
        :touch="touch"
        @open="emit('open', $event)"
        @move="(item, id) => emit('move', item, id)"
        @winback="emit('winback', $event)"
        @dragstart="emit('dragstart', $event)"
        @dragend="emit('dragend')"
      />
      <div v-if="column.cards.length === 0" class="pcol__empty">
        <v-icon :icon="filtered ? 'mdi-filter-off-outline' : 'mdi-tray-arrow-down'" size="26" />
        <strong>{{ filtered ? 'No matches here' : 'Nobody here yet' }}</strong>
        <span>{{ filtered ? 'Change the filters to see more.' : emptyText }}</span>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import type { DeskStage } from '@/desk'
import PipelineCardView from '@/components/admin/pipeline/PipelineCard.vue'
import { STOPPED_STAGE, type ColumnView, type PipelineCard } from '@/components/admin/pipeline/pipelineModel'
import UiHint from '@/components/ui/UiHint.vue'

const props = defineProps<{
  column: ColumnView
  stages: DeskStage[]
  now: number
  draggingKey: string | null
  filtered: boolean
  single: boolean
  closed: boolean
  touch: boolean
  managerLabel: (email: string) => string
  managerFull: (email: string) => string
}>()

const emit = defineEmits<{
  open: [card: PipelineCard]
  move: [card: PipelineCard, stageId: string]
  winback: [card: PipelineCard]
  dragstart: [card: PipelineCard]
  dragend: []
  drop: [stageId: string]
}>()

const over = ref(false)

const emptyText = computed(() => (props.column.stage.id === STOPPED_STAGE
  ? 'Good news: nobody has stopped.'
  : 'Drag a card here or use Move to in the card menu.'))

function onOver(event: DragEvent): void {
  if (props.closed) return
  event.preventDefault()
  if (props.draggingKey) over.value = true
}

function onLeave(event: DragEvent): void {
  const next = event.relatedTarget
  if (!(next instanceof Node) || !(event.currentTarget instanceof Node) || !event.currentTarget.contains(next)) over.value = false
}

function onDrop(): void {
  over.value = false
  emit('drop', props.column.stage.id)
}
</script>

<style scoped>
.pcol {
  background: #f1f1fb;
  border: 1px solid transparent;
  border-radius: 14px;
  display: flex;
  flex: 1 0 248px;
  max-width: 340px;
  flex-direction: column;
  max-height: 100%;
  min-height: 0;
  min-width: 0;
  transition: background-color 160ms ease-out, border-color 160ms ease-out;
}

.pcol--single {
  flex: 1 1 auto;
  max-width: none;
  max-height: none;
}

.pcol--over {
  background: var(--lm-lavender);
  border-color: var(--lm-primary);
}

.pcol--closed {
  opacity: 0.45;
}

.pcol__head {
  display: flex;
  flex: 0 0 auto;
  flex-direction: column;
  gap: 3px;
  padding: 12px 14px 8px;
}

.pcol__title {
  align-items: center;
  display: flex;
  gap: 8px;
}

.pcol__title h2 {
  color: var(--lm-foreground);
  font-size: 14px;
  font-weight: 700;
  margin: 0;
}

.pcol__count {
  background: #fff;
  border-radius: 999px;
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 700;
  line-height: 1;
  padding: 4px 8px;
}

.pcol__summary {
  color: var(--lm-muted);
  font-size: 12.5px;
  font-weight: 600;
  margin: 0;
  min-height: 18px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pcol__meta {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-size: 11.5px;
  font-weight: 600;
  gap: 4px 10px;
  margin: 0;
  min-height: 16px;
}

.pcol__meta span {
  align-items: center;
  display: inline-flex;
  gap: 3px;
}

.pcol__stuck {
  color: var(--pl-bad);
}

.pcol__onward {
  color: var(--lm-muted);
}

.pcol__cards {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 8px;
  min-height: 90px;
  overflow-y: auto;
  padding: 4px 10px 12px;
}

.pcol__empty {
  align-items: center;
  border: 1.5px dashed var(--lm-border);
  border-radius: 12px;
  color: var(--lm-muted);
  display: flex;
  flex-direction: column;
  font-size: 12.5px;
  gap: 3px;
  justify-content: center;
  line-height: 1.4;
  padding: 22px 14px;
  text-align: center;
}

.pcol__empty strong {
  color: var(--lm-foreground);
  font-size: 13px;
}
</style>
