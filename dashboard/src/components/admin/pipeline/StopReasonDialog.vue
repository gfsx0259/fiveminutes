<template>
  <ReasonDialog
    :open="subject !== null"
    :title="subject ? `Move ${subject.name} to ${stageTitle}?` : ''"
    hint="The reason goes to the history of the company card and to Activity."
    icon="mdi-pause-circle-outline"
    tone="info"
    :submit-label="`Move to ${stageTitle}`"
    submit-icon="mdi-arrow-right"
    reason-label="Why did they stop?"
    placeholder="Ran out of budget, will top up next week"
    @close="emit('close')"
    @submit="emit('submit', $event)"
  />
</template>

<script setup lang="ts">
import ReasonDialog from '@/components/admin/accounts/ReasonDialog.vue'
import type { StageSubject } from '@/components/admin/pipeline/useStageMove'

defineProps<{
  subject: StageSubject | null
  stageTitle: string
}>()

const emit = defineEmits<{
  close: []
  submit: [reason: string]
}>()
</script>
