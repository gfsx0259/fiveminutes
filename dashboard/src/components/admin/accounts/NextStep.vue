<template>
  <section class="next-step" :data-tone="step.tone" aria-label="Next step">
    <div class="next-step__line">
      <span class="next-step__icon"><v-icon :icon="step.icon" size="19" /></span>
      <div class="next-step__text">
        <small>Next step</small>
        <strong>{{ step.text }}</strong>
        <span v-if="step.tone === 'success' && note">{{ note }}</span>
      </div>
      <UiButton v-if="step.to" :to="step.to" class="next-step__button">{{ step.label }}</UiButton>
      <UiButton v-else-if="step.action" class="next-step__button" @click="run(step.action)">{{ step.label }}</UiButton>
    </div>
    <div v-if="hint" class="next-step__hint">
      <v-icon icon="mdi-arrow-right-bold-circle-outline" size="18" />
      <span>{{ hint.reason }}: move to {{ hintTitle }}?</span>
      <UiButton variant="outline" @click="stageMove.request(subject, hint.stage)">Move to {{ hintTitle }}</UiButton>
    </div>
    <StopReasonDialog :subject="stageMove.stopping.value" :stage-title="stageMove.stopTitle.value" @close="stageMove.stopping.value = null" @submit="stageMove.confirmStop" />
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { stageHint, type DeskAccount } from '@/desk'
import type { AccountAction } from '@/components/admin/accounts/accountFacts'
import type { NextAction, NextStep } from '@/components/admin/accounts/accountStory'
import { attempt } from '@/components/admin/attempt'
import StopReasonDialog from '@/components/admin/pipeline/StopReasonDialog.vue'
import { useStageMove } from '@/components/admin/pipeline/useStageMove'
import UiButton from '@/components/ui/UiButton.vue'
import { showToast } from '@/composables/useToast'
import { useDeskStore } from '@/stores/desk'

const props = defineProps<{
  account: DeskAccount
  step: NextStep
  note: string
}>()

const emit = defineEmits<{
  action: [action: AccountAction]
}>()

const desk = useDeskStore()
const stageMove = useStageMove()

const hint = computed(() => stageHint(desk.world, props.account))
const hintTitle = computed(() => desk.world.pipelines[props.account.role].find((stage) => stage.id === hint.value?.stage)?.title ?? '')
const subject = computed(() => ({ id: props.account.id, name: props.account.name, role: props.account.role, stage: props.account.stage }))

async function run(action: NextAction): Promise<void> {
  if (action === 'ask-topup') {
    if (await attempt(() => desk.askTopUp(props.account.id), 'The reminder is not sent')) {
      showToast({ title: 'Reminder sent', lines: [`${props.account.email} gets an email and a notification.`] })
    }
    return
  }
  emit('action', action)
}
</script>

<style scoped>
.next-step {
  --tone-bg: #f3f6ff;
  --tone-border: #d6e0fb;
  --tone-fg: #345caa;
  background: var(--tone-bg);
  border: 1px solid var(--tone-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
  padding: 12px 14px;
}

.next-step[data-tone='danger'] {
  --tone-bg: #fff5f7;
  --tone-border: #f0c4cd;
  --tone-fg: #c42f50;
}

.next-step[data-tone='warning'] {
  --tone-bg: #fffaf0;
  --tone-border: #f3d9a6;
  --tone-fg: var(--yellow-strong);
}

.next-step[data-tone='success'] {
  --tone-bg: var(--success-soft);
  --tone-border: #c6eadb;
  --tone-fg: var(--success-strong);
}

.next-step__line {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 10px 12px;
}

.next-step__icon {
  align-items: center;
  background: #fff;
  border-radius: 10px;
  color: var(--tone-fg);
  display: inline-flex;
  flex: 0 0 34px;
  height: 34px;
  justify-content: center;
}

.next-step__text {
  display: flex;
  flex: 1 1 200px;
  flex-direction: column;
  min-width: 0;
}

.next-step__text small {
  color: var(--lm-muted);
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.3px;
  text-transform: uppercase;
}

.next-step__text strong {
  color: var(--lm-foreground);
  font-size: 14.5px;
  line-height: 1.35;
}

.next-step__text span {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.4;
}

.next-step__button {
  flex: 0 0 auto;
}

.next-step__hint {
  align-items: center;
  border-top: 1px solid var(--tone-border);
  color: var(--lm-foreground);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 8px 10px;
  padding-top: 10px;
}

.next-step__hint .v-icon {
  color: var(--success-strong);
}

.next-step__hint span {
  flex: 1 1 200px;
  min-width: 0;
}

@media (max-width: 480px) {
  .next-step__button,
  .next-step__hint > :last-child {
    flex: 1 1 100%;
  }
}
</style>
