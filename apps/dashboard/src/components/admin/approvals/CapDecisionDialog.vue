<template>
  <FormDialog
    :model-value="request !== null"
    :title="reject ? 'Reject this cap?' : 'Approve this cap?'"
    :hint="hint"
    :icon="reject ? 'mdi-close-circle-outline' : 'mdi-check-circle-outline'"
    :submit-label="reject ? 'Reject cap' : smaller ? 'Approve smaller cap' : 'Approve cap'"
    :submit-icon="reject ? 'mdi-close' : 'mdi-check'"
    :loading="saving"
    :max-width="520"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <div v-if="request" class="cap-decision__risk" :data-level="request.risk.level">
      <RiskGauge :score="request.risk.score" :level="request.risk.level" small />
      <p>
        <strong>{{ riskLabel(request.risk.level) }}.</strong>
        <template v-if="reject">The company is told the request was declined.</template>
        <template v-else-if="needsReason">The score is only a hint, but please say why you approve it anyway.</template>
        <template v-else>Nothing stops you: the score is only a hint.</template>
      </p>
    </div>

    <template v-if="!reject && request">
      <div class="cap-decision__switch">
        <UiSwitch v-model="smaller" aria-label="Approve with a smaller cap" />
        <span>
          <strong>Approve with a smaller cap</strong>
          <small>Start lower and raise it when the traffic proves itself.</small>
        </span>
      </div>
      <UiField v-if="smaller" label="Cap per day" :error="sizeError">
        <UiInput v-model="size" type="number" :placeholder="`Less than ${request.cap.capPerDay}`" />
      </UiField>
    </template>

    <UiField :label="reasonLabel" :error="shownError">
      <UiTextarea v-model="reason" :rows="3" :placeholder="placeholder" />
    </UiField>
    <p class="cap-decision__note">The decision and the reason are saved in Activity next to your name.</p>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'
import RiskGauge from '@/components/admin/approvals/RiskGauge.vue'
import { riskLabel, type CapRequest } from '@/components/admin/approvals/approvalsModel'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSwitch from '@/components/ui/UiSwitch.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'

const props = defineProps<{
  request: CapRequest | null
  reject: boolean
}>()

const emit = defineEmits<{
  close: []
  approve: [request: CapRequest, reason: string, size: number | null]
  decline: [request: CapRequest, reason: string]
}>()

const reason = ref('')
const smaller = ref(false)
const size = ref('')
const tried = ref(false)

const needsReason = computed(() => props.reject || props.request?.risk.level === 'high')
const reasonLabel = computed(() => (needsReason.value ? 'Reason' : 'Note (optional)'))
const placeholder = computed(() => (props.reject ? 'For example: traffic source is not confirmed' : needsReason.value ? 'For example: we know this team from another network' : 'Anything the team should know'))
const hint = computed(() => (props.request ? `${props.request.account.name} · ${props.request.cap.country} ${props.request.cap.vertical} ${props.request.cap.model}, ${props.request.cap.capPerDay} a day` : ''))

const problem = computed(() => (needsReason.value && reason.value.trim().length < 5 ? 'Write at least 5 characters so the team knows why' : ''))
const sizeValue = computed(() => Math.floor(Number(size.value)))
const sizeProblem = computed(() => {
  if (!smaller.value || !props.request) return ''
  return sizeValue.value >= 1 && sizeValue.value < props.request.cap.capPerDay ? '' : `Enter a number from 1 to ${props.request.cap.capPerDay - 1}`
})
const shownError = computed(() => (tried.value ? problem.value : ''))
const sizeError = computed(() => (tried.value ? sizeProblem.value : ''))

watch(() => props.request, (value) => {
  if (value) {
    reason.value = ''
    smaller.value = false
    size.value = ''
    tried.value = false
  }
})

function submit(): void {
  tried.value = true
  if (!props.request || problem.value || sizeProblem.value) return
  if (props.reject) emit('decline', props.request, reason.value.trim())
  else emit('approve', props.request, reason.value.trim(), smaller.value ? sizeValue.value : null)
}
</script>

<style scoped>
.cap-decision__risk {
  align-items: center;
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 12px;
  display: flex;
  gap: 12px;
  padding: 10px 14px;
}

.cap-decision__risk p {
  color: var(--lm-foreground);
  font-size: 13px;
  line-height: 1.45;
  margin: 0;
}

.cap-decision__risk strong {
  margin-right: 4px;
}

.cap-decision__switch {
  align-items: flex-start;
  display: flex;
  gap: 12px;
}

.cap-decision__switch span {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.cap-decision__switch small,
.cap-decision__note {
  color: var(--lm-muted);
  font-size: 12px;
}

.cap-decision__note {
  margin: -8px 0 0;
}
</style>
