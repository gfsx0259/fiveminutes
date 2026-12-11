<template>
  <FormDialog
    :model-value="open"
    :title="title"
    :hint="hint"
    :icon="icon"
    :submit-label="submitLabel"
    :submit-icon="submitIcon"
    :loading="saving"
    :max-width="500"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <ul v-if="points.length" class="reason-dialog__points" :data-tone="tone">
      <li v-for="point in points" :key="point">
        <v-icon :icon="tone === 'danger' ? 'mdi-alert-circle-outline' : 'mdi-information-outline'" size="16" />
        <span>{{ point }}</span>
      </li>
    </ul>
    <UiField :label="reasonLabel" :error="shownError">
      <UiTextarea v-model="reason" :rows="3" :placeholder="placeholder" autofocus />
    </UiField>
    <p class="reason-dialog__note">The reason is saved in Activity next to your name.</p>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'

const props = withDefaults(defineProps<{
  open: boolean
  title: string
  hint?: string
  icon: string
  points?: string[]
  submitLabel: string
  submitIcon?: string
  reasonLabel?: string
  placeholder?: string
  tone?: 'danger' | 'info'
}>(), {
  hint: '',
  points: () => [],
  submitIcon: 'mdi-check',
  reasonLabel: 'Reason',
  placeholder: '',
  tone: 'danger',
})

const emit = defineEmits<{
  close: []
  submit: [reason: string]
}>()

const reason = ref('')
const tried = ref(false)

const problem = computed(() => (reason.value.trim().length < 5 ? 'Write at least 5 characters so the team knows why' : ''))
const shownError = computed(() => (tried.value ? problem.value : ''))

watch(() => props.open, (value) => {
  if (value) {
    reason.value = ''
    tried.value = false
  }
})

function submit(): void {
  tried.value = true
  if (problem.value) return
  emit('submit', reason.value.trim())
}
</script>

<style scoped>
.reason-dialog__points {
  background: #fff5f7;
  border: 1px solid #f0c4cd;
  border-radius: 12px;
  color: #8b1e3a;
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 12px 14px;
}

.reason-dialog__points[data-tone='info'] {
  background: #f8f7ff;
  border-color: var(--lm-border);
  color: var(--lm-foreground);
}

.reason-dialog__points li {
  align-items: flex-start;
  display: flex;
  font-size: 13px;
  gap: 8px;
  line-height: 1.45;
}

.reason-dialog__points .v-icon {
  flex: 0 0 auto;
  margin-top: 2px;
}

.reason-dialog__note {
  color: var(--lm-muted);
  font-size: 12px;
  margin: -8px 0 0;
}
</style>
