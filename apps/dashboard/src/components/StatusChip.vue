<template>
  <span
    v-if="status"
    class="status-chip"
    :class="{ 'status-chip--dot': dot }"
    :data-tone="chipTone"
    :title="title || undefined"
  >
    <i v-if="dot" class="status-chip__dot" />
    {{ label }}
  </span>
  <span v-else class="text-medium-emphasis">—</span>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(defineProps<{
  status?: string | null
  title?: string | null
  label?: string
  tone?: string
  dot?: boolean
}>(), {
  status: null,
  title: null,
  label: '',
  tone: '',
  dot: true,
})

const toneMap: Record<string, string> = {
  lead: 'lavender',
  reject: 'error',
  sold: 'success',
  completed: 'success',
  approved: 'success',
  in_stock: 'lavender',
  removed: 'default',
  test: 'warning',
  in_delivery: 'orange',
  reserved: 'warning',
  scheduled: 'warning',
  published: 'primary',
  failed: 'error',
  skipped: 'default',
  in_progress: 'primary',
  running: 'primary',
  paused: 'warning',
  finished: 'success',
  done: 'success',
  cancelled: 'default',
  expired: 'default',
  rejected: 'error',
  declined: 'error',
  delivered: 'success',
  pushed: 'primary',
  pushing: 'warning',
  pending: 'warning',
  sending: 'warning',
  undelivered: 'error',
  abandoned: 'error',
  success: 'success',
  fail: 'error',
  direct: 'success',
  unavailable: 'error',
  not_interested: 'error',
  invalid_data: 'error',
  invalid: 'error',
  fraud: 'error',
  ftd: 'success',
  'lead-pushed': 'primary',
  'lead-declined': 'error',
  new: 'warning',
  open: 'primary',
  taken: 'success',
  closed: 'default',
  'Call Back': 'primary',
  'No Answer': 'warning',
  'No Interest': 'error',
  'Wrong Info': 'error',
}

const labelMap: Record<string, string> = {
  in_progress: 'In progress',
  running: 'Running',
  paused: 'Paused',
  finished: 'Finished',
  done: 'Done',
  cancelled: 'Cancelled',
  completed: 'Completed',
  sold: 'Sold',
  approved: 'Approved',
  pending: 'Pending',
  rejected: 'Rejected',
  in_stock: 'In stock',
  removed: 'Removed',
  in_delivery: 'In delivery',
  reserved: 'Reserved',
  scheduled: 'Scheduled',
  published: 'Published',
  failed: 'Failed',
  skipped: 'Skipped',
  declined: 'Declined',
  not_interested: 'Not interested',
  invalid_data: 'Invalid data',
  invalid: 'Invalid',
  fraud: 'Fraud',
}

function sentenceLabel(status: string): string {
  const plain = status.replace(/[_-]+/g, ' ').trim()
  if (!plain) return status
  return plain.charAt(0).toUpperCase() + plain.slice(1)
}

const chipTone = computed(() => props.tone || toneMap[props.status || ''] || 'default')

const label = computed(() => {
  if (props.label) return props.label
  const status = props.status || ''
  return labelMap[status] || sentenceLabel(status)
})
</script>

<style scoped>
/* Palette and sizing follow the buyer prototype (demands status badges). */
.status-chip {
  align-items: center;
  border-radius: 12px;
  box-sizing: border-box;
  display: inline-flex;
  font-size: 11px;
  font-weight: 500;
  line-height: 1.25;
  padding: 4px 8px;
  white-space: nowrap;
}

.status-chip__dot {
  background: currentColor;
  border-radius: 50%;
  flex: 0 0 auto;
  height: 6px;
  margin-right: 6px;
  width: 6px;
}

.status-chip--dot {
  font-size: 12px;
  padding: 4px 10px;
}

.status-chip[data-tone='primary'] {
  background: #e8efff;
  color: #345caa;
}

.status-chip[data-tone='lavender'] {
  background: var(--lavender-soft);
  color: var(--lavender-strong);
}

.status-chip[data-tone='orange'] {
  background: #ffeadb;
  color: #b4501a;
}

.status-chip[data-tone='success'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.status-chip[data-tone='error'] {
  background: #ffe7eb;
  color: #b82732;
}

.status-chip[data-tone='warning'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.status-chip[data-tone='default'] {
  background: #eeedf8;
  color: #65648a;
}
</style>
