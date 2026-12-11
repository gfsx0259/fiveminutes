<template>
  <v-dialog :model-value="request !== null" max-width="520" scrollable @update:model-value="!$event && emit('close')">
    <v-card v-if="request" class="funds-sheet" rounded="xl">
      <header class="funds-sheet__head">
        <span class="funds-sheet__badge" :data-kind="request.kind"><v-icon :icon="kindIcon(request.kind)" size="24" /></span>
        <div class="funds-sheet__heading">
          <span>{{ kindLabel(request.kind) }} · {{ request.methodLabel }}</span>
          <strong>{{ money(request.settledCents ?? request.amountCents) }}</strong>
        </div>
        <StatusChip :status="request.status" :label="statusLabel(request)" />
        <button type="button" class="funds-sheet__close" aria-label="Close" @click="emit('close')">
          <v-icon icon="mdi-close" size="20" />
        </button>
      </header>

      <ol class="funds-sheet__steps">
        <li v-for="step in steps" :key="step.title" :data-state="step.state">
          <span class="funds-sheet__dot"><v-icon v-if="step.icon" :icon="step.icon" size="14" /></span>
          <div>
            <strong>{{ step.title }}</strong>
            <small>{{ step.text }}</small>
          </div>
        </li>
      </ol>

      <dl class="funds-sheet__facts">
        <div v-if="request.reference">
          <dt>{{ referenceLabel(request.method) }}</dt>
          <dd><CopyableText :text="request.reference" truncate max-width="100%" toast-label="Reference" /></dd>
        </div>
        <div v-if="request.destination">
          <dt>{{ destinationLabel(request.method) }}</dt>
          <dd><CopyableText :text="request.destination" truncate max-width="100%" toast-label="Payout details" /></dd>
        </div>
        <div v-if="walletNote(request)">
          <dt>Payout address</dt>
          <dd>{{ walletNote(request) }}</dd>
        </div>
        <div v-if="request.sender">
          <dt>Sent from</dt>
          <dd><CopyableText :text="request.sender" truncate max-width="100%" toast-label="Wallet address" /></dd>
        </div>
        <div v-if="request.payoutReference">
          <dt>Payout reference</dt>
          <dd><CopyableText :text="request.payoutReference" truncate max-width="100%" toast-label="Payout reference" /></dd>
        </div>
        <div v-if="amountNote(request)">
          <dt>Amount</dt>
          <dd>{{ amountNote(request) }}</dd>
        </div>
        <div v-if="request.comment">
          <dt>Your comment</dt>
          <dd>“{{ request.comment }}”</dd>
        </div>
        <div v-if="request.note">
          <dt>{{ request.status === 'rejected' ? 'Reason' : 'Note from the manager' }}</dt>
          <dd :class="{ 'funds-sheet__bad': request.status === 'rejected' }">{{ request.note }}</dd>
        </div>
        <div>
          <dt>Sent by</dt>
          <dd>{{ request.requestedBy }}</dd>
        </div>
      </dl>

      <footer class="funds-sheet__foot">
        <UiButton v-if="cancellable" variant="outline" icon="mdi-close-circle-outline" class="funds-sheet__cancel" @click="emit('cancel', request)">
          Cancel request
        </UiButton>
        <UiButton v-if="retryable" variant="outline" icon="mdi-restart" class="funds-sheet__retry" @click="emit('retry', request)">
          {{ request.kind === 'deposit' ? 'Send again' : 'Withdraw again' }}
        </UiButton>
        <UiButton @click="emit('close')">Close</UiButton>
      </footer>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import CopyableText from '@/components/CopyableText.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import {
  amountNote,
  dateTime,
  destinationLabel,
  walletNote,
  kindIcon,
  kindLabel,
  money,
  referenceLabel,
  statusLabel,
  type FundsRequest,
} from '@/funds'

interface Step {
  title: string
  text: string
  state: 'done' | 'now' | 'bad' | 'next'
  icon: string
}

const props = defineProps<{
  request: FundsRequest | null
  canCancel: boolean
}>()

const emit = defineEmits<{
  close: []
  cancel: [request: FundsRequest]
  retry: [request: FundsRequest]
}>()

const cancellable = computed(() => props.canCancel && props.request?.status === 'pending')
const retryable = computed(() => props.canCancel && props.request?.status === 'rejected')

const steps = computed((): Step[] => {
  const request = props.request
  if (!request) return []
  const deposit = request.kind === 'deposit'
  const first: Step = {
    title: deposit ? 'Request sent' : 'Request sent, money held',
    text: `${dateTime(request.createdAt)} · ${request.requestedBy}`,
    state: 'done',
    icon: 'mdi-check',
  }
  const resolved = request.resolvedAt ? `${dateTime(request.resolvedAt)}${request.resolvedBy ? ` · ${request.resolvedBy}` : ''}` : ''
  if (request.status === 'pending') {
    return [
      first,
      {
        title: deposit ? 'Payment check' : 'Manager check',
        text: deposit ? 'We check that the payment arrived. Nothing to do on your side.' : `${money(request.amountCents)} is held from your balance until the payout.`,
        state: 'now',
        icon: '',
      },
      {
        title: deposit ? 'Credited to your balance' : 'Paid out',
        text: deposit ? 'The money is free for orders right after that.' : 'You get the payout reference here.',
        state: 'next',
        icon: '',
      },
    ]
  }
  if (request.status === 'completed') {
    return [
      first,
      {
        title: deposit ? 'Credited to your balance' : 'Paid out',
        text: resolved,
        state: 'done',
        icon: 'mdi-check',
      },
    ]
  }
  return [
    first,
    {
      title: request.status === 'rejected' ? 'Rejected' : 'Cancelled',
      text: [resolved, deposit ? '' : 'The held money is back on your balance'].filter(Boolean).join(' · '),
      state: 'bad',
      icon: 'mdi-close',
    },
  ]
})
</script>

<style scoped>
.funds-sheet {
  padding: 22px 22px 20px !important;
}

.funds-sheet__head {
  align-items: center;
  display: flex;
  gap: 14px;
}

.funds-sheet__badge {
  align-items: center;
  background: var(--success-soft);
  border-radius: 14px;
  color: var(--success-strong);
  display: inline-flex;
  flex: 0 0 50px;
  height: 50px;
  justify-content: center;
}

.funds-sheet__badge[data-kind='withdrawal'] {
  background: var(--lm-lavender);
  color: var(--lm-primary);
}

.funds-sheet__heading {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.funds-sheet__heading span {
  color: var(--lm-muted);
  font-size: 13px;
}

.funds-sheet__heading strong {
  font-size: 24px;
  font-variant-numeric: tabular-nums;
  letter-spacing: -0.5px;
}

.funds-sheet__close {
  align-items: center;
  align-self: flex-start;
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  height: 36px;
  justify-content: center;
  width: 36px;
}

.funds-sheet__close:hover {
  background: var(--lm-lavender);
  color: var(--lm-primary);
}

.funds-sheet__steps {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 22px 0 6px;
  padding: 0;
}

.funds-sheet__steps li {
  display: flex;
  gap: 12px;
  padding-bottom: 16px;
  position: relative;
}

.funds-sheet__steps li:not(:last-child)::before {
  background: var(--lm-border);
  bottom: 0;
  content: '';
  left: 11px;
  position: absolute;
  top: 26px;
  width: 2px;
}

.funds-sheet__steps li[data-state='done']:not(:last-child)::before {
  background: #9fd8b0;
}

.funds-sheet__dot {
  align-items: center;
  background: #fff;
  border: 2px solid var(--lm-border);
  border-radius: 50%;
  color: #fff;
  display: inline-flex;
  flex: 0 0 24px;
  height: 24px;
  justify-content: center;
  position: relative;
}

.funds-sheet__steps li[data-state='done'] .funds-sheet__dot {
  background: var(--success-strong);
  border-color: var(--success-strong);
}

.funds-sheet__steps li[data-state='bad'] .funds-sheet__dot {
  background: #c42f50;
  border-color: #c42f50;
}

.funds-sheet__steps li[data-state='now'] .funds-sheet__dot {
  border-color: var(--lm-primary);
  box-shadow: 0 0 0 4px #5b45e824;
}

.funds-sheet__steps li[data-state='now'] .funds-sheet__dot::after {
  background: var(--lm-primary);
  border-radius: 50%;
  content: '';
  height: 8px;
  width: 8px;
}

.funds-sheet__steps strong {
  display: block;
  font-size: 14px;
}

.funds-sheet__steps li[data-state='next'] strong {
  color: var(--lm-muted);
}

.funds-sheet__steps small {
  color: var(--lm-muted);
  display: block;
  font-size: 12.5px;
  margin-top: 2px;
}

.funds-sheet__facts {
  background: #f8f7ff;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
  padding: 14px 16px;
}

.funds-sheet__facts > div {
  display: grid;
  gap: 12px;
  grid-template-columns: 150px minmax(0, 1fr);
}

.funds-sheet__facts dt {
  color: var(--lm-muted);
  font-size: 13px;
}

.funds-sheet__facts dd {
  font-size: 13px;
  font-weight: 600;
  margin: 0;
  min-width: 0;
  overflow: hidden;
  overflow-wrap: anywhere;
}

.funds-sheet__bad {
  color: #b82732;
}

.funds-sheet__foot {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
  margin-top: 18px;
}

.funds-sheet__retry {
  margin-right: auto;
}

.funds-sheet__cancel {
  color: #c2405f !important;
  margin-right: auto;
}

@media (max-width: 560px) {
  .funds-sheet__facts > div {
    gap: 2px;
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
