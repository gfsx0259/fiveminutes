<template>
  <FormDialog
    :model-value="lots.length > 0"
    title="Remove old leads"
    icon="mdi-delete-clock-outline"
    :hint="hint"
    :error="error"
    :submit-label="removal.count ? `Remove ${countText(removal.count, 'lead', 'leads')}` : 'Remove leads'"
    submit-icon="mdi-delete-outline"
    :max-width="560"
    :loading="saving"
    @update:model-value="!$event && emit('close')"
    @submit="submit"
  >
    <UiField label="Remove leads older than, hours">
      <UiInput v-model="hours" type="number" min="1" :max="maxHours" />
    </UiField>
    <div class="lot-expire__quick" role="group" aria-label="Quick choices">
      <button
        v-for="choice in choices"
        :key="choice.hours"
        type="button"
        :aria-pressed="Number(hours) === choice.hours"
        @click="hours = String(choice.hours)"
      >
        {{ choice.title }}
      </button>
    </div>

    <div class="lot-expire__preview" :data-empty="removal.count === 0">
      <strong>{{ removal.count ? `${removal.count.toLocaleString('en-US')} of ${total.toLocaleString('en-US')} leads go away` : 'No leads are that old' }}</strong>
      <span v-if="removal.count">{{ dollars(removal.valueCents / 100) }} of shelf value at today's zone prices. Partners can no longer buy them, and they do not come back.</span>
      <span v-else>Pick fewer hours to remove something.</span>
      <ul v-if="lots.length > 1 && removal.count" class="lot-expire__lots">
        <li v-for="line in perLot.slice(0, 5)" :key="line.id">
          <span>{{ line.title }}</span>
          <b>{{ line.count }} of {{ line.total }}</b>
        </li>
        <li v-if="perLot.length > 5" class="lot-expire__more">and {{ countText(perLot.length - 5, 'more lot', 'more lots') }}</li>
      </ul>
    </div>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { attempt, saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import { dollars } from '@/money'
import { useDeskStore } from '@/stores/desk'
import { countText, LEAVING, lotTitle, minutesText, removalOf, type AgeSegment, type LotStats } from './stockView'

const props = defineProps<{
  lots: LotStats[]
  segments: AgeSegment[]
  horizonMinutes: number
  now: number
}>()

const emit = defineEmits<{
  close: []
  done: [removed: number]
}>()

const desk = useDeskStore()
const leavingFrom = computed(() => props.segments.find((segment) => segment.id === LEAVING)?.fromMinutes ?? props.horizonMinutes - 360)
const hours = ref(String(Math.round(leavingFrom.value / 60)))
const error = ref('')
const maxHours = computed(() => Math.max(1, Math.floor(props.horizonMinutes / 60) - 1))

const choices = computed(() => {
  const list = [{ hours: Math.round(leavingFrom.value / 60), title: `Leaving soon (${minutesText(leavingFrom.value)}+)` }]
  if (maxHours.value > 24) list.push({ hours: 24, title: 'Older than a day' })
  const expired = props.segments.find((segment) => segment.id === 'expired')
  if (expired && expired.fromMinutes >= 60) list.push({ hours: Math.round(expired.fromMinutes / 60), title: `All Expired (${minutesText(expired.fromMinutes)}+)` })
  return list.filter((item, index, all) => all.findIndex((other) => other.hours === item.hours) === index)
})

const olderThan = computed(() => {
  const value = Number(hours.value)
  return Number.isFinite(value) && value >= 1 ? value * 60 : null
})

const total = computed(() => props.lots.reduce((sum, item) => sum + item.count, 0))

const perLot = computed(() => props.lots
  .map((item) => ({
    id: item.lot.id,
    title: lotTitle(item.lot),
    total: item.count,
    ...(olderThan.value === null ? { count: 0, valueCents: 0 } : removalOf(item.lot, props.segments, olderThan.value, props.now)),
  }))
  .filter((line) => line.count > 0)
  .sort((left, right) => right.count - left.count))

const removal = computed(() => perLot.value.reduce((sum, line) => ({ count: sum.count + line.count, valueCents: sum.valueCents + line.valueCents }), { count: 0, valueCents: 0 }))

const hint = computed(() => {
  if (props.lots.length === 1) {
    const item = props.lots[0]
    return `${lotTitle(item.lot)} from ${desk.account(item.lot.buyerId)?.name ?? 'the supplier'} · ${countText(item.count, 'lead', 'leads')}. Leads leave stock by themselves at ${minutesText(props.horizonMinutes)}; this removes them now.`
  }
  return `${countText(props.lots.length, 'lot', 'lots')} · ${countText(total.value, 'lead', 'leads')}. Leads leave stock by themselves at ${minutesText(props.horizonMinutes)}; this removes them now.`
})

watch(() => props.lots, (lots) => {
  if (lots.length) {
    hours.value = String(Math.round(leavingFrom.value / 60))
    error.value = ''
  }
})

watch(hours, () => {
  error.value = ''
})

async function submit(): Promise<void> {
  const value = Number(hours.value)
  if (!Number.isInteger(value) || value < 1 || value > maxHours.value) {
    error.value = `Enter whole hours from 1 to ${maxHours.value}.`
    return
  }
  if (removal.value.count === 0) {
    error.value = 'No leads are that old. Pick fewer hours.'
    return
  }
  let removed = 0
  const done = await attempt(async () => {
    removed = await desk.expireLots(props.lots.map((item) => item.lot.id), value)
  }, 'Nothing was removed')
  if (!done) return
  emit('done', removed)
}
</script>

<style scoped>
.lot-expire__quick {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: -6px;
}

.lot-expire__quick button {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 12.5px;
  font-weight: 600;
  padding: 5px 12px;
}

.lot-expire__quick button:hover,
.lot-expire__quick button[aria-pressed='true'] {
  background: var(--lm-lavender);
  border-color: var(--lm-primary);
}

.lot-expire__preview {
  background: #fff0f3;
  border: 1px solid #f7c6d1;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px 14px;
}

.lot-expire__preview[data-empty='true'] {
  background: #f8f7ff;
  border-color: var(--lm-border);
}

.lot-expire__preview strong {
  color: #b82732;
  font-size: 15px;
}

.lot-expire__preview[data-empty='true'] strong {
  color: var(--lm-foreground);
}

.lot-expire__preview span {
  color: var(--lm-foreground);
  font-size: 13px;
  line-height: 1.45;
}

.lot-expire__lots {
  border-top: 1px solid #f7c6d1;
  display: flex;
  flex-direction: column;
  gap: 4px;
  list-style: none;
  margin: 8px 0 0;
  padding: 8px 0 0;
}

.lot-expire__lots li {
  display: flex;
  font-size: 13px;
  gap: 12px;
  justify-content: space-between;
}

.lot-expire__lots b {
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.lot-expire__more {
  color: var(--lm-muted);
}
</style>
