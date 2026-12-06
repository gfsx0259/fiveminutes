<template>
  <v-dialog
    :model-value="delivery !== null"
    class="dlv-sheet-dialog"
    transition="slide-x-reverse-transition"
    @update:model-value="!$event && emit('close')"
  >
    <v-card v-if="delivery" class="dlv-sheet" :aria-label="`Push of ${leadDisplayId(delivery.leadId)}`">
      <header class="dlv-sheet__head">
        <span class="dlv-sheet__badge" :data-tone="view.tone"><v-icon :icon="view.icon" size="24" /></span>
        <div class="dlv-sheet__heading">
          <span>{{ leadDisplayId(delivery.leadId) }} · pushed {{ stamp(delivery.at) }}</span>
          <strong>To {{ partner?.name ?? 'partner' }}</strong>
        </div>
        <StatusChip :status="delivery.status" :tone="view.tone" :label="view.label" />
        <button type="button" class="dlv-sheet__close" aria-label="Close" @click="emit('close')">
          <v-icon icon="mdi-close" size="20" />
        </button>
      </header>

      <div class="dlv-sheet__body">
        <div v-if="hint" class="dlv-sheet__alert" :data-tone="view.tone">
          <v-icon :icon="delivery.status === 'duplicate' ? 'mdi-information-outline' : 'mdi-alert-circle-outline'" size="20" />
          <div>
            <strong>{{ delivery.error ?? view.label }}</strong>
            <span>{{ hint }}</span>
          </div>
        </div>
        <div v-if="paused && resendable" class="dlv-sheet__alert" data-tone="default">
          <v-icon icon="mdi-pause-circle-outline" size="20" />
          <div>
            <strong>Deliveries to {{ partner?.name }} are paused</strong>
            <span>Resume them on this page before resending.</span>
          </div>
        </div>

        <dl class="dlv-sheet__facts">
          <div>
            <dt>Partner</dt>
            <dd><AccountLink :id="delivery.partnerId" /></dd>
          </div>
          <div>
            <dt>Affiliate</dt>
            <dd><AccountLink :id="delivery.buyerId" /></dd>
          </div>
          <div>
            <dt>Country</dt>
            <dd><CountryPick :code="delivery.country" label="name" /></dd>
          </div>
          <div>
            <dt>Offer</dt>
            <dd class="dlv-sheet__offer">{{ delivery.vertical }} <ModelTag :model="delivery.model.toLowerCase()" /></dd>
          </div>
          <div>
            <dt>Adapter</dt>
            <dd>{{ delivery.adapter }}</dd>
          </div>
          <div>
            <dt>CRM lead id</dt>
            <dd>
              <CopyableText v-if="delivery.crmLeadId" :text="delivery.crmLeadId" toast-label="CRM lead id copied" />
              <span v-else class="dlv-sheet__none">Not created</span>
            </dd>
          </div>
        </dl>

        <section class="dlv-sheet__section">
          <h3>{{ delivery.attempts.length === 1 ? 'One try' : `${delivery.attempts.length} tries` }}</h3>
          <ol class="dlv-steps">
            <li v-for="(attempt, index) in delivery.attempts" :key="`${attempt.at}-${index}`" :data-state="stateOf(attempt.status)" :class="{ 'dlv-steps__fresh': index === delivery.attempts.length - 1 && isFresh(attempt.at) }">
              <span class="dlv-steps__dot"><v-icon :icon="stateOf(attempt.status) === 'ok' ? 'mdi-check' : stateOf(attempt.status) === 'bad' ? 'mdi-close' : 'mdi-minus'" size="13" /></span>
              <div class="dlv-steps__text">
                <strong>{{ httpText(attempt.status) }}</strong>
                <small>{{ stamp(attempt.at) }} · {{ durationText(attempt.durationMs) }}{{ attempt.error ? ` · ${attempt.error}` : '' }}</small>
              </div>
            </li>
            <li v-if="delivery.status === 'retrying'" data-state="next">
              <span class="dlv-steps__dot" />
              <div class="dlv-steps__text">
                <strong>Next try is automatic</strong>
                <small>Rider pushes the lead again by itself. Resend now if you do not want to wait.</small>
              </div>
            </li>
          </ol>
        </section>

        <section class="dlv-code">
          <div class="dlv-code__head">
            <h3>Request</h3>
            <button type="button" class="dlv-code__copy" @click="copy(requestText(delivery.request), 'Request copied')">
              <v-icon icon="mdi-content-copy" size="15" />Copy
            </button>
          </div>
          <HttpText :request="{ method: delivery.request.method, url: delivery.request.url, headers: maskedHeaders(delivery.request.headers), body: delivery.request.body }" />
        </section>

        <section class="dlv-code">
          <div class="dlv-code__head">
            <h3>Response <em :data-tone="view.tone">{{ httpText(delivery.response.status) }}</em><em>{{ durationText(lastDuration) }}</em></h3>
            <button v-if="delivery.response.body" type="button" class="dlv-code__copy" @click="copy(delivery.response.body, 'Response copied')">
              <v-icon icon="mdi-content-copy" size="15" />Copy
            </button>
          </div>
          <HttpText v-if="delivery.response.body" :text="delivery.response.body" />
          <pre v-else class="dlv-code__muted">Empty body</pre>
        </section>
      </div>

      <footer class="dlv-sheet__foot">
        <UiButton v-if="resendable" icon="mdi-send-outline" :disabled="paused" @click="emit('resend', delivery)">Resend now</UiButton>
        <UiButton variant="outline" icon="mdi-card-account-details-outline" @click="go({ path: '/leads', query: { lid: leadDisplayId(delivery.leadId) } })">Open lead</UiButton>
        <UiButton v-if="partner" variant="outline" icon="mdi-open-in-new" @click="go(accountPath(partner))">Open partner</UiButton>
      </footer>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import { accountPath, type DemoDelivery } from '@/adminDemo'
import AccountLink from '@/components/admin/AccountLink.vue'
import CopyableText from '@/components/CopyableText.vue'
import CountryPick from '@/components/CountryPick.vue'
import HttpText from '@/components/HttpText.vue'
import ModelTag from '@/components/ModelTag.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import { showToast } from '@/composables/useToast'
import { copyText } from '@/copyText'
import { stamp } from '@/dates'
import { leadDisplayId } from '@/orderDisplay'
import { useAdminDemoStore } from '@/stores/adminDemo'
import {
  durationText,
  errorHint,
  httpText,
  isResendable,
  maskedHeaders,
  requestText,
  STATUS_VIEW,
} from './deliveryView'

const props = defineProps<{
  delivery: DemoDelivery | null
  now: number
}>()

const emit = defineEmits<{
  close: []
  resend: [delivery: DemoDelivery]
}>()

const router = useRouter()
const demo = useAdminDemoStore()

const view = computed(() => STATUS_VIEW[props.delivery?.status ?? 'delivered'])
const partner = computed(() => demo.account(props.delivery?.partnerId))
const paused = computed(() => partner.value?.crm?.state === 'paused')
const resendable = computed(() => (props.delivery ? isResendable(props.delivery) : false))
const hint = computed(() => (props.delivery ? errorHint(props.delivery) : ''))
const lastDuration = computed(() => props.delivery?.attempts.at(-1)?.durationMs ?? props.delivery?.durationMs ?? 0)

function stateOf(status: number): 'ok' | 'bad' | 'dup' {
  if (status < 300) return 'ok'
  if (status === 409) return 'dup'
  return 'bad'
}

const openedAt = Date.now()

function isFresh(at: number): boolean {
  return at > openedAt && props.now - at < 120_000
}

async function copy(text: string, done: string): Promise<void> {
  showToast(await copyText(text) ? done : 'Copy unavailable')
}

function go(to: RouteLocationRaw): void {
  emit('close')
  void router.push(to)
}
</script>

<style scoped>
.dlv-sheet {
  display: flex;
  flex-direction: column;
  height: 100%;
}

.dlv-sheet__head {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  flex: 0 0 auto;
  gap: 14px;
  padding: 18px 20px 16px 22px;
}

.dlv-sheet__badge {
  align-items: center;
  background: var(--success-soft);
  border-radius: 14px;
  color: var(--success-strong);
  display: inline-flex;
  flex: 0 0 48px;
  height: 48px;
  justify-content: center;
}

.dlv-sheet__badge[data-tone='error'] {
  background: #ffe7eb;
  color: #c42f50;
}

.dlv-sheet__badge[data-tone='warning'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.dlv-sheet__badge[data-tone='default'] {
  background: #eeedf8;
  color: #65648a;
}

.dlv-sheet__heading {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.dlv-sheet__heading span {
  color: var(--lm-muted);
  font-size: 13px;
}

.dlv-sheet__heading strong {
  font-size: 21px;
  letter-spacing: -0.4px;
  line-height: 1.25;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dlv-sheet__close {
  align-items: center;
  align-self: flex-start;
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  flex: 0 0 36px;
  height: 36px;
  justify-content: center;
}

.dlv-sheet__close:hover {
  background: var(--lm-lavender);
  color: var(--lm-primary);
}

.dlv-sheet__body {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 18px;
  min-height: 0;
  overflow-y: auto;
  padding: 18px 22px 22px;
}

.dlv-sheet__alert {
  align-items: flex-start;
  background: #fff0f3;
  border: 1px solid #f7c6d1;
  border-radius: 12px;
  color: #b82732;
  display: flex;
  gap: 10px;
  padding: 12px 14px;
}

.dlv-sheet__alert[data-tone='warning'] {
  background: var(--yellow-soft);
  border-color: #f3d9a6;
  color: var(--yellow-strong);
}

.dlv-sheet__alert[data-tone='default'] {
  background: #f8f7ff;
  border-color: var(--lm-border);
  color: var(--lm-primary-deep);
}

.dlv-sheet__alert div {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.dlv-sheet__alert strong {
  font-size: 14px;
}

.dlv-sheet__alert span {
  color: var(--lm-foreground);
  font-size: 13px;
  line-height: 1.45;
}

.dlv-sheet__facts {
  background: #f8f7ff;
  border-radius: 12px;
  display: grid;
  gap: 12px 18px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  margin: 0;
  padding: 14px 16px;
}

.dlv-sheet__facts > div {
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}

.dlv-sheet__facts dt {
  color: var(--lm-muted);
  font-size: 12px;
}

.dlv-sheet__facts dd {
  font-size: 13px;
  font-weight: 600;
  margin: 0;
  min-width: 0;
  overflow: hidden;
}

.dlv-sheet__offer {
  align-items: center;
  display: flex;
  gap: 8px;
}

.dlv-sheet__none {
  color: var(--lm-muted);
  font-weight: 500;
}

.dlv-sheet__section h3,
.dlv-code__head h3 {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12px;
  font-weight: 700;
  gap: 6px;
  letter-spacing: 0.3px;
  margin: 0;
  text-transform: uppercase;
}

.dlv-steps {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 10px 0 0;
  padding: 0;
}

.dlv-steps li {
  border-radius: 10px;
  display: flex;
  gap: 12px;
  padding-bottom: 14px;
  position: relative;
}

.dlv-steps li:last-child {
  padding-bottom: 0;
}

.dlv-steps li:not(:last-child)::before {
  background: var(--lm-border);
  bottom: 0;
  content: '';
  left: 11px;
  position: absolute;
  top: 26px;
  width: 2px;
}

.dlv-steps__dot {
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

.dlv-steps li[data-state='ok'] .dlv-steps__dot {
  background: var(--success-strong);
  border-color: var(--success-strong);
}

.dlv-steps li[data-state='bad'] .dlv-steps__dot {
  background: #c42f50;
  border-color: #c42f50;
}

.dlv-steps li[data-state='dup'] .dlv-steps__dot {
  background: #9a98c4;
  border-color: #9a98c4;
}

.dlv-steps li[data-state='next'] .dlv-steps__dot {
  border-color: var(--lm-primary);
  box-shadow: 0 0 0 4px #5b45e824;
}

.dlv-steps__text {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.dlv-steps__text strong {
  font-size: 14px;
}

.dlv-steps li[data-state='next'] strong {
  color: var(--lm-muted);
}

.dlv-steps__text small {
  color: var(--lm-muted);
  font-size: 12.5px;
  overflow-wrap: anywhere;
}

.dlv-steps__fresh .dlv-steps__text strong::after {
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  content: 'Just now';
  font-size: 11px;
  margin-left: 8px;
  padding: 1px 8px;
}

.dlv-code {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.dlv-code__head {
  align-items: center;
  display: flex;
  gap: 10px;
  justify-content: space-between;
}

.dlv-code__head em {
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-foreground);
  font-style: normal;
  letter-spacing: 0;
  padding: 1px 8px;
  text-transform: none;
}

.dlv-code__head em[data-tone='error'] {
  background: #ffe7eb;
  color: #b82732;
}

.dlv-code__head em[data-tone='success'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.dlv-code__copy {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 12.5px;
  font-weight: 600;
  gap: 5px;
  padding: 4px 8px;
}

.dlv-code__copy:hover {
  background: var(--lm-lavender);
}

.dlv-code :deep(pre),
.dlv-code pre {
  background: var(--lm-foreground);
  border-radius: 10px;
  color: #d9dcff;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  line-height: 1.5;
  margin: 0;
  max-height: 260px;
  overflow: auto;
  padding: 12px 14px;
  white-space: pre-wrap;
  word-break: break-all;
}

.dlv-code__muted {
  color: #8e93c4 !important;
}

.dlv-sheet__foot {
  border-top: 1px solid var(--lm-lavender);
  display: flex;
  flex: 0 0 auto;
  flex-wrap: wrap;
  gap: 10px;
  padding: 14px 22px 18px;
}

@media (max-width: 560px) {
  .dlv-sheet__head {
    flex-wrap: wrap;
    padding: 14px 14px 12px 16px;
  }

  .dlv-sheet__heading {
    flex: 1 1 calc(100% - 120px);
  }

  .dlv-sheet__head :deep(.status-chip) {
    order: 3;
  }

  .dlv-sheet__body {
    padding: 14px 16px 18px;
  }

  .dlv-sheet__facts {
    gap: 10px 12px;
    padding: 12px 14px;
  }

  .dlv-sheet__foot {
    display: grid;
    gap: 8px;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    padding: 12px 16px 16px;
  }

  .dlv-sheet__foot > :only-child,
  .dlv-sheet__foot > :first-child:nth-last-child(odd) {
    grid-column: 1 / -1;
  }
}
</style>

<style>
.v-dialog.dlv-sheet-dialog {
  align-items: stretch;
  justify-content: flex-end;
}

.v-dialog.dlv-sheet-dialog > .v-overlay__content {
  height: calc(100dvh - 24px);
  margin: 12px;
  max-height: calc(100dvh - 24px);
  max-width: calc(100vw - 24px);
  width: 600px;
}

.v-dialog.dlv-sheet-dialog > .v-overlay__content > .v-card {
  padding: 0 !important;
}

@media (max-width: 600px) {
  .v-dialog.dlv-sheet-dialog > .v-overlay__content {
    height: 100dvh;
    margin: 0;
    max-height: 100dvh;
    max-width: 100vw;
    width: 100vw;
  }

  .v-dialog.dlv-sheet-dialog > .v-overlay__content > .v-card {
    border: 0 !important;
    border-radius: 0 !important;
  }
}
</style>
