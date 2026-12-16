<template>
  <FormDialog
    :model-value="card !== null"
    :title="card ? `Win back ${card.name}` : ''"
    :hint="card ? `${terms.stopLabel[0].toUpperCase()}${terms.stopLabel.slice(1)} ${ago(card.lastAt, now)}. The note goes to the company card and Activity.` : ''"
    icon="mdi-phone-outgoing-outline"
    submit-label="Save note"
    :error="tried && text.trim().length < 3 ? 'Write what happened, at least a few words' : ''"
    :loading="saving"
    :max-width="500"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <div class="winback__chips">
      <button v-for="item in IDEAS" :key="item" type="button" class="winback__chip" :class="{ 'winback__chip--on': text === item }" @click="text = item">{{ item }}</button>
    </div>
    <UiField label="What happened">
      <UiTextarea v-model="text" :rows="3" placeholder="Called, they ran out of budget" />
    </UiField>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { ago, ROLE_TERMS, type PipelineCard } from '@/components/admin/pipeline/pipelineModel'

const IDEAS = [
  'Called, they ran out of budget',
  'Wrote in Telegram, waiting for a reply',
  'Promised to come back this week',
  'Moved the volume to another platform',
]

const props = defineProps<{
  card: PipelineCard | null
  now: number
}>()

const emit = defineEmits<{
  close: []
  save: [card: PipelineCard, text: string]
}>()

const text = ref('')
const tried = ref(false)
const terms = computed(() => ROLE_TERMS[props.card?.role ?? 'partner'])

watch(() => props.card, () => {
  text.value = ''
  tried.value = false
})

function submit(): void {
  tried.value = true
  if (!props.card || text.value.trim().length < 3) return
  emit('save', props.card, text.value.trim())
}
</script>

<style scoped>
.winback__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.winback__chip {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-foreground);
  cursor: pointer;
  font: inherit;
  font-size: 12.5px;
  font-weight: 600;
  padding: 6px 11px;
  text-align: left;
}

.winback__chip:hover,
.winback__chip--on {
  background: var(--lm-lavender);
  border-color: var(--lm-primary);
  color: var(--lm-primary-deep);
}
</style>
