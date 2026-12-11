<template>
  <article class="cap-card" :data-level="request.risk.level">
    <div class="cap-card__main">
      <header class="cap-card__head">
        <div class="cap-card__who">
          <AccountLink :id="request.account.id" class="cap-card__name" />
          <small>{{ ROLE_TITLE[request.account.role] }} · with us {{ plural(Math.max(0, Math.floor((now - request.account.createdAt) / DAY)), 'day', 'days') }}</small>
        </div>
        <span class="cap-card__wait" :class="{ 'cap-card__wait--old': request.waitingMs > 4 * 3_600_000 }">
          <v-icon icon="mdi-clock-outline" size="14" />Waiting for {{ waitText(request.waitingMs) }}
        </span>
      </header>

      <p class="cap-card__offer">
        <span class="cap-card__tag">{{ cap.country }}</span>
        <span>{{ cap.vertical }}</span>
        <span class="cap-card__model" :data-model="cap.model">{{ cap.model }}</span>
      </p>

      <dl class="cap-card__facts">
        <div>
          <dt>Cap per day</dt>
          <dd>{{ cap.capPerDay }} <small>leads</small></dd>
        </div>
        <div>
          <dt>Price</dt>
          <dd>{{ dollars(cap.priceCents / 100) }}</dd>
        </div>
        <div>
          <dt>Declared CR</dt>
          <dd>{{ percent(cap.declaredCr) }}</dd>
          <small>preset {{ percent(cap.presetCr) }}<template v-if="real !== null"> · real {{ percent(real) }}</template></small>
        </div>
      </dl>

      <div class="cap-card__history">
        <span class="cap-card__history-label">Past caps · {{ fulfilmentText(request.account) }}</span>
        <span v-if="history.length" class="cap-card__bars">
          <i v-for="bar in history" :key="bar.key" :data-state="bar.state" :style="{ height: `${Math.round(bar.fill * 100)}%` }" :title="bar.title" />
        </span>
        <span v-else class="cap-card__none">Nothing to compare with</span>
      </div>
    </div>

    <aside class="cap-card__risk">
      <button type="button" class="cap-card__score" :aria-label="`Why ${request.risk.score}% risk`" @click="emit('explain', request)">
        <RiskGauge :score="request.risk.score" :level="request.risk.level" />
        <span class="cap-card__score-text">
          <strong>{{ riskLabel(request.risk.level) }}</strong>
          <small>A hint, not a verdict</small>
          <em>Why {{ request.risk.score }}%?<v-icon icon="mdi-chevron-right" size="16" /></em>
        </span>
      </button>
      <ul class="cap-card__lines">
        <li v-for="line in lines" :key="line.text" :data-good="line.good">
          <v-icon :icon="line.good ? 'mdi-check-circle-outline' : 'mdi-alert-circle-outline'" size="16" />
          <span>{{ line.text }}</span>
        </li>
      </ul>
    </aside>

    <footer class="cap-card__actions">
      <ResponsibleLine kind="caps" :owner-email="request.account.manager" class="cap-card__deciders" />
      <UiButton variant="outline" icon="mdi-close" @click="emit('reject', request)">Reject</UiButton>
      <UiButton icon="mdi-check" @click="emit('approve', request)">Approve</UiButton>
    </footer>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { DAY, ROLE_TITLE } from '@/desk'
import AccountLink from '@/components/admin/AccountLink.vue'
import ResponsibleLine from '@/components/admin/approvals/ResponsibleLine.vue'
import RiskGauge from '@/components/admin/approvals/RiskGauge.vue'
import {
  fulfilmentText,
  historyOf,
  percent,
  realCrOf,
  riskLabel,
  riskLines,
  type CapRequest,
} from '@/components/admin/approvals/approvalsModel'
import { plural, waitText } from '@/components/admin/wallets/walletModel'
import UiButton from '@/components/ui/UiButton.vue'
import { dollars } from '@/money'

const props = defineProps<{
  request: CapRequest
  now: number
}>()

const emit = defineEmits<{
  approve: [request: CapRequest]
  reject: [request: CapRequest]
  explain: [request: CapRequest]
}>()

const cap = computed(() => props.request.cap)
const history = computed(() => historyOf(props.request.account))
const real = computed(() => realCrOf(props.request.account))
const lines = computed(() => riskLines(props.request.risk).slice(0, 5))
</script>

<style scoped>
.cap-card {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-left: 4px solid var(--success-strong);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  container-type: inline-size;
  display: grid;
  gap: 16px 24px;
  grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
  padding: 18px 20px;
}

.cap-card[data-level='medium'] {
  border-left-color: #e3a21a;
}

.cap-card[data-level='high'] {
  border-left-color: #d6324f;
}

.cap-card__main {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
}

.cap-card__head {
  align-items: flex-start;
  display: flex;
  gap: 12px;
  justify-content: space-between;
}

.cap-card__who {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.cap-card__name {
  font-size: 16px;
  font-weight: 700;
}

.cap-card__who small,
.cap-card__facts small,
.cap-card__score small {
  color: var(--lm-muted);
  font-size: 12px;
}

.cap-card__wait {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-muted);
  display: inline-flex;
  flex: none;
  font-size: 12px;
  font-weight: 600;
  gap: 4px;
  height: 24px;
  padding: 0 9px;
}

.cap-card__wait--old {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.cap-card__offer {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-size: 14px;
  gap: 8px;
  margin: 0;
}

.cap-card__tag,
.cap-card__model {
  border-radius: 6px;
  font-size: 12px;
  font-weight: 700;
  padding: 2px 8px;
}

.cap-card__tag {
  background: var(--lm-navy);
  color: #fff;
}

.cap-card__model[data-model='CPL'] {
  background: var(--lavender-soft);
  color: var(--lavender-strong);
}

.cap-card__model[data-model='CPA'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.cap-card__facts {
  display: grid;
  gap: 8px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  margin: 0;
}

.cap-card__facts div {
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  padding: 9px 12px;
}

.cap-card__facts dt {
  color: var(--lm-muted);
  font-size: 12px;
}

.cap-card__facts dd {
  font-size: 18px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  margin: 0;
}

.cap-card__facts dd small {
  font-size: 12px;
  font-weight: 500;
}

.cap-card__history {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 6px 14px;
}

.cap-card__history-label,
.cap-card__none {
  color: var(--lm-muted);
  font-size: 12px;
}

.cap-card__bars {
  align-items: flex-end;
  display: inline-flex;
  gap: 3px;
  height: 22px;
}

.cap-card__bars i {
  background: var(--success-strong);
  border-radius: 2px;
  display: block;
  width: 7px;
}

.cap-card__bars i[data-state='part'] {
  background: #e3a21a;
}

.cap-card__bars i[data-state='low'] {
  background: #d6324f;
}

.cap-card__risk {
  background: #fafaff;
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 14px 16px;
}

.cap-card__score {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 12px;
  color: inherit;
  cursor: pointer;
  display: flex;
  font: inherit;
  gap: 14px;
  margin: -4px;
  padding: 4px;
  text-align: left;
}

.cap-card__score:hover {
  background: var(--lm-lavender);
}

.cap-card__score-text {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.cap-card__score em {
  align-items: center;
  color: var(--lm-primary);
  display: inline-flex;
  font-size: 12.5px;
  font-style: normal;
  font-weight: 600;
}

.cap-card__score strong {
  font-size: 15px;
}

.cap-card__lines {
  display: flex;
  flex-direction: column;
  gap: 7px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.cap-card__lines li {
  align-items: flex-start;
  color: var(--lm-foreground);
  display: flex;
  font-size: 13px;
  gap: 8px;
  line-height: 1.4;
}

.cap-card__lines .v-icon {
  color: var(--yellow-strong);
  flex: none;
  margin-top: 1px;
}

.cap-card__lines li[data-good='true'] .v-icon {
  color: var(--success-strong);
}

.cap-card__actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  grid-column: 1 / -1;
  justify-content: flex-end;
}

.cap-card__deciders {
  flex: 1 1 260px;
  margin-right: auto;
}

@container (max-width: 640px) {
  .cap-card__facts {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .cap-card__facts div:last-child {
    grid-column: 1 / -1;
  }
}

@media (max-width: 900px) {
  .cap-card {
    grid-template-columns: minmax(0, 1fr);
    padding: 14px;
  }

  .cap-card__actions > .ui-btn {
    flex: 1 1 0;
  }
}
</style>
