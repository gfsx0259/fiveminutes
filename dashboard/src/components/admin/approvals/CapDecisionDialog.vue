<template>
  <FormDialog
    :model-value="request !== null"
    :title="reject ? 'Reject this cap?' : 'Approve this cap?'"
    :hint="hint"
    :icon="reject ? 'mdi-close-circle-outline' : 'mdi-check-circle-outline'"
    :submit-label="reject ? 'Reject cap' : 'Approve cap'"
    :submit-icon="reject ? 'mdi-close' : 'mdi-check'"
    :loading="busy"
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

    <UiField :label="reasonLabel" :error="shownError">
      <UiTextarea v-model="reason" :rows="3" :placeholder="placeholder" />
    </UiField>
    <p class="cap-decision__note">The decision is saved on the offer. Notes stay for the team when Activity is wired.</p>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import FormDialog from '@/components/FormDialog.vue'
import RiskGauge from '@/components/admin/approvals/RiskGauge.vue'
import { riskLabel, type CapApprovalItem } from '@/components/admin/approvals/approvalsModel'
import UiField from '@/components/ui/UiField.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { modelLabel, verticalLabel } from '@/marketOptions'

const props = defineProps<{
  request: CapApprovalItem | null
  reject: boolean
  busy?: boolean
}>()

const emit = defineEmits<{
  close: []
  approve: [request: CapApprovalItem, reason: string]
  decline: [request: CapApprovalItem, reason: string]
}>()

const reason = ref('')
const tried = ref(false)

const needsReason = computed(() => props.reject || props.request?.risk.level === 'high')
const reasonLabel = computed(() => (needsReason.value ? 'Reason' : 'Note (optional)'))
const placeholder = computed(() => (props.reject ? 'For example: traffic source is not confirmed' : needsReason.value ? 'For example: we know this team from another network' : 'Anything the team should know'))
const hint = computed(() => {
  if (!props.request) return ''
  const model = modelLabel(props.request.paymentModel)
  return `${props.request.buyer.email || 'Affiliate'} · ${props.request.geo} ${verticalLabel(props.request.vertical)} ${model}, ${props.request.volume} a day`
})

const problem = computed(() => (needsReason.value && reason.value.trim().length < 5 ? 'Write at least 5 characters so the team knows why' : ''))
const shownError = computed(() => (tried.value ? problem.value : ''))

watch(() => props.request, (value) => {
  if (value) {
    reason.value = ''
    tried.value = false
  }
})

function submit(): void {
  tried.value = true
  if (!props.request || problem.value) return
  if (props.reject) emit('decline', props.request, reason.value.trim())
  else emit('approve', props.request, reason.value.trim())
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

.cap-decision__note {
  color: var(--lm-muted);
  font-size: 12px;
  margin: -8px 0 0;
}
</style>
