<template>
  <article
    class="pcard"
    :class="{ 'pcard--stuck': stuck, 'pcard--drag': dragging }"
    :draggable="!touch"
    tabindex="0"
    :aria-label="card.name"
    @dragstart="onDragStart"
    @dragend="emit('dragend')"
    @click="emit('open', card)"
    @keydown.enter.self="emit('open', card)"
  >
    <header class="pcard__head">
      <span class="pcard__name" :title="card.name">{{ card.name }}</span>
      <UiActionMenu :items="menu" :menu-min-width="210" @select="onMenu">
        <template #activator="{ menuProps }">
          <button v-bind="menuProps" type="button" class="pcard__more" aria-label="Card actions" @click.stop>
            <v-icon icon="mdi-dots-horizontal" size="18" />
          </button>
        </template>
      </UiActionMenu>
    </header>

    <div class="pcard__body">
      <div class="pcard__figure" :class="{ 'pcard__figure--quiet': card.figureLabel === '' || card.kind === 'prospect' }">
        <strong>{{ card.figure }}</strong>
        <small v-if="card.figureLabel">{{ card.figureLabel }}</small>
      </div>
      <span v-if="managerLabel" class="pcard__manager" :title="managerFull">{{ managerLabel }}</span>
      <span v-else class="pcard__manager pcard__manager--none" title="No manager">
        <v-icon icon="mdi-account-plus-outline" size="14" />
      </span>
    </div>

    <p v-if="stopped" class="pcard__lost">
      <v-icon icon="mdi-history" size="14" />
      {{ terms.stopLabel[0].toUpperCase() + terms.stopLabel.slice(1) }} {{ ago(card.lastAt, now) }}
    </p>

    <button v-if="hint" type="button" class="pcard__hint" :title="`${hint.reason}. Move to ${hintTitle}?`" @click.stop="emit('move', card, hint.stage)">
      <v-icon icon="mdi-arrow-right-bold-circle-outline" size="15" />
      <span>{{ hint.reason }}</span>
      <b>Move to {{ hintTitle }}</b>
    </button>

    <footer class="pcard__badges">
      <span class="pcard__badge pcard__badge--days" :class="{ 'pcard__badge--bad': stuck }" :title="stuck ? `Over the ${stage.stallDays} d limit for this stage` : 'Time in this stage'">
        <v-icon :icon="stuck ? 'mdi-timer-alert-outline' : 'mdi-timer-sand'" size="13" />{{ days === 0 ? 'Today' : `${days} d` }}
      </span>
      <span v-if="card.risk" class="pcard__badge" :data-level="card.risk.level" :title="`Risk ${card.risk.score}%`">
        <v-icon icon="mdi-shield-alert-outline" size="13" />{{ RISK_TITLE[card.risk.level] }}
      </span>
      <span v-if="card.overlaps > 0" class="pcard__badge pcard__badge--warn" :title="`${card.overlaps} overlaps with other companies`">
        <v-icon icon="mdi-vector-intersection" size="13" />{{ card.overlaps }}
      </span>
      <span v-if="card.status === 'paused' || card.status === 'blocked'" class="pcard__badge" :class="card.status === 'blocked' ? 'pcard__badge--bad' : 'pcard__badge--warn'">
        <v-icon :icon="card.status === 'blocked' ? 'mdi-cancel' : 'mdi-pause-circle-outline'" size="13" />{{ card.status === 'blocked' ? 'Blocked' : 'Paused' }}
      </span>
      <button v-if="stopped && card.kind === 'account'" type="button" class="pcard__win" @click.stop="emit('winback', card)">
        <v-icon icon="mdi-phone-outgoing-outline" size="14" />Win back
      </button>
    </footer>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { stageOpens, type DeskStage } from '@/desk'
import UiActionMenu, { type UiActionMenuItem } from '@/components/ui/UiActionMenu.vue'
import { ago, daysIn, ROLE_TERMS, STOPPED_STAGE, type PipelineCard } from '@/components/admin/pipeline/pipelineModel'

const RISK_TITLE = { low: 'Low risk', medium: 'Medium risk', high: 'High risk' }

const props = defineProps<{
  card: PipelineCard
  stage: DeskStage
  stages: DeskStage[]
  now: number
  managerLabel: string
  managerFull: string
  dragging: boolean
  touch: boolean
}>()

const emit = defineEmits<{
  open: [card: PipelineCard]
  move: [card: PipelineCard, stageId: string]
  winback: [card: PipelineCard]
  dragstart: [card: PipelineCard]
  dragend: []
}>()

const terms = computed(() => ROLE_TERMS[props.card.role])
const days = computed(() => daysIn(props.card.since, props.now))
const stuck = computed(() => props.stage.stallDays > 0 && days.value > props.stage.stallDays)
const stopped = computed(() => props.stage.id === STOPPED_STAGE)
const hint = computed(() => (props.card.hint && props.card.hint.stage !== props.card.stage ? props.card.hint : null))
const hintTitle = computed(() => props.stages.find((stage) => stage.id === hint.value?.stage)?.title ?? '')

const menu = computed((): UiActionMenuItem[] => [
  { id: 'open', title: props.card.kind === 'account' ? 'Open company card' : 'Open details', icon: 'mdi-open-in-new' },
  ...props.stages.filter((stage) => stage.id !== props.stage.id).map((stage) => ({ id: `move:${stage.id}`, title: `Move to ${stage.title}`, icon: 'mdi-arrow-right-bold-outline', disabled: !stageOpens(props.stages, props.card.passed, stage.id) })),
])

function onMenu(id: string): void {
  if (id === 'open') emit('open', props.card)
  else if (id.startsWith('move:')) emit('move', props.card, id.slice(5))
}

function onDragStart(event: DragEvent): void {
  event.dataTransfer?.setData('text/plain', props.card.key)
  if (event.dataTransfer) event.dataTransfer.effectAllowed = 'move'
  emit('dragstart', props.card)
}
</script>

<style scoped>
.pcard {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  box-shadow: 0 1px 2px #1b17430a;
  cursor: grab;
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
  padding: 11px 12px 10px;
  transition: border-color 160ms ease-out, box-shadow 160ms ease-out, opacity 160ms ease-out;
}

.pcard:hover,
.pcard:focus-visible {
  border-color: var(--lm-primary);
  box-shadow: 0 4px 14px #5b45e81f;
  outline: none;
}

.pcard--stuck {
  border-left: 3px solid var(--pl-bad);
}

.pcard--drag {
  opacity: 0.4;
}

.pcard__head {
  align-items: center;
  display: flex;
  gap: 6px;
  min-width: 0;
}

.pcard__name {
  color: var(--lm-foreground);
  flex: 1;
  font-size: 14px;
  font-weight: 700;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pcard__more {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  flex: 0 0 auto;
  height: 28px;
  justify-content: center;
  margin: -4px -6px -4px 0;
  width: 28px;
}

.pcard__more:hover {
  background: var(--lm-lavender);
  color: var(--lm-primary-deep);
}

.pcard__body {
  align-items: flex-end;
  display: flex;
  gap: 8px;
  justify-content: space-between;
  min-width: 0;
}

.pcard__figure {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.pcard__figure strong {
  color: var(--lm-foreground);
  font-size: 17px;
  font-weight: 700;
  letter-spacing: -0.3px;
  line-height: 1.2;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pcard__figure--quiet strong {
  color: var(--lm-muted);
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0;
}

.pcard__figure small {
  color: var(--lm-muted);
  font-size: 11.5px;
}

.pcard__manager {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 50%;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: 0 0 auto;
  font-size: 10.5px;
  font-weight: 700;
  height: 26px;
  justify-content: center;
  width: 26px;
}

.pcard__manager--none {
  background: transparent;
  border: 1px dashed var(--lm-border);
  color: var(--lm-muted);
}

.pcard__lost {
  align-items: center;
  background: var(--yellow-soft);
  border-radius: 8px;
  color: var(--yellow-strong);
  display: flex;
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
  margin: 0;
  padding: 5px 8px;
}

.pcard__badges {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
}

.pcard__badge {
  align-items: center;
  background: #f3f4fb;
  border-radius: 999px;
  color: var(--lm-muted);
  display: inline-flex;
  font-size: 11.5px;
  font-weight: 600;
  gap: 3px;
  line-height: 1;
  padding: 4px 8px 4px 6px;
  white-space: nowrap;
}

.pcard__badge[data-level='low'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.pcard__badge[data-level='medium'],
.pcard__badge--warn {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.pcard__badge[data-level='high'],
.pcard__badge--bad {
  background: var(--pl-bad-soft);
  color: var(--pl-bad);
}

.pcard__win {
  align-items: center;
  background: var(--lm-lavender);
  border: 0;
  border-radius: 999px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 12px;
  font-weight: 700;
  gap: 4px;
  line-height: 1;
  margin-left: auto;
  padding: 5px 10px 5px 8px;
}

.pcard__hint {
  align-items: flex-start;
  background: #eefaf5;
  border: 1px solid #c6eadb;
  border-radius: 10px;
  color: var(--success-strong);
  cursor: pointer;
  display: flex;
  flex-wrap: wrap;
  font: inherit;
  font-size: 12px;
  gap: 2px 6px;
  line-height: 1.35;
  padding: 6px 8px;
  text-align: left;
}

.pcard__hint .v-icon {
  flex: 0 0 auto;
  margin-top: 1px;
}

.pcard__hint span {
  color: var(--lm-foreground);
  flex: 1 1 100px;
  min-width: 0;
}

.pcard__hint b {
  flex: 0 0 100%;
  padding-left: 21px;
}

.pcard__hint:hover {
  border-color: var(--success-strong);
}

.pcard__win:hover {
  background: var(--lm-primary);
  color: #fff;
}
</style>
