<template>
  <section v-if="problems.length" class="crm-problems" aria-label="Connections with problems">
    <header class="crm-problems__head">
      <span class="crm-problems__icon"><v-icon icon="mdi-lan-disconnect" size="22" /></span>
      <div class="crm-problems__heading">
        <h2>Connections with problems</h2>
        <p>{{ subtitle }}</p>
      </div>
    </header>

    <ul class="crm-problems__list">
      <li v-for="problem in problems" :key="problem.partner.id" class="crm-problem" :data-kind="problem.kind">
        <div class="crm-problem__main">
          <div class="crm-problem__title">
            <AccountLink :id="problem.partner.id" class="crm-problem__name" />
            <span class="crm-problem__chip" :data-kind="problem.kind">{{ KIND_LABEL[problem.kind] }}</span>
          </div>
          <span class="crm-problem__where">{{ [problem.partner.crm?.adapter, hostOf(problem.partner.crm?.endpoint ?? '')].filter(Boolean).join(' · ') }}</span>
          <span class="crm-problem__manager">
            <v-icon icon="mdi-account-tie-outline" size="15" />
            <template v-if="problem.manager">Manager <RouterLink :to="{ path: '/companies', query: { manager: problem.manager.email } }">{{ problem.manager.name }}</RouterLink></template>
            <template v-else>No manager yet · <RouterLink :to="cardLink(problem)">assign one</RouterLink></template>
          </span>

          <div class="crm-problem__facts">
            <span v-if="problem.kind === 'paused'" class="crm-problem__fact">
              <v-icon icon="mdi-pause-circle-outline" size="16" />
              <span>Paused {{ problem.since ? agoText(problem.since, now) : '' }}{{ problem.sinceBy ? ` by ${problem.sinceBy}` : '' }}. New leads are not pushed.</span>
            </span>
            <span v-else-if="problem.pushes > 0" class="crm-problem__fact">
              <span class="crm-problem__meter" aria-hidden="true"><i :style="{ width: `${(problem.bad / problem.pushes) * 100}%` }" /></span>
              <span><b>{{ percentText(problem.bad, problem.pushes) }}</b> failed · {{ problem.bad }} of {{ countText(problem.pushes, 'push', 'pushes') }}</span>
            </span>
            <span v-else class="crm-problem__fact">No pushes {{ windowPhrase }}</span>

            <span v-if="problem.kind !== 'paused' && problem.since" class="crm-problem__fact" :title="stamp(problem.since)">
              <v-icon icon="mdi-clock-alert-outline" size="16" />
              <span>{{ problem.kind === 'failing' ? 'Failing for' : 'First failure' }} {{ problem.kind === 'failing' ? spanText(now - problem.since) : agoText(problem.since, now) }}</span>
            </span>
            <span v-if="problem.kind === 'paused' && problem.bad > 0" class="crm-problem__fact">
              <v-icon icon="mdi-tray-alert" size="16" />
              <span>{{ countText(problem.bad, 'failed push waits', 'failed pushes wait') }} for a resend</span>
            </span>

            <span class="crm-problem__fact" :class="{ 'crm-problem__fact--money': problem.stakeLeads > 0 }">
              <v-icon icon="mdi-cash-clock" size="16" />
              <span>{{ stakeText(problem) }}</span>
            </span>

            <span class="crm-problem__fact" :title="problem.lastDeliveredAt ? stamp(problem.lastDeliveredAt) : undefined">
              <v-icon icon="mdi-check-circle-outline" size="16" />
              <span>{{ problem.lastDeliveredAt ? `Last delivered ${agoText(problem.lastDeliveredAt, now)}` : 'Nothing delivered in 3 days' }}</span>
            </span>
          </div>

          <p v-if="problem.lastFailure" class="crm-problem__error">
            <b>{{ httpText(problem.lastFailure.status) }}</b>
            <span>{{ problem.lastFailure.error }}</span>
            <small>{{ agoText(problem.lastFailure.at, now) }}</small>
          </p>
        </div>

        <div class="crm-problem__actions">
          <UiButton
            v-if="problem.kind === 'paused'"
            icon="mdi-play"
            @click="emit('resume', problem)"
          >
            Resume deliveries
          </UiButton>
          <UiButton
            v-else
            icon="mdi-send-outline"
            :disabled="problem.resendable.length === 0"
            @click="emit('resend', problem)"
          >
            {{ problem.resendable.length ? `Resend ${problem.resendable.length} failed` : 'Nothing to resend' }}
          </UiButton>
          <UiButton
            v-if="problem.kind !== 'paused'"
            variant="outline"
            icon="mdi-pause"
            @click="emit('pause', problem)"
          >
            Pause deliveries
          </UiButton>
          <UiButton variant="ghost" icon="mdi-filter-outline" @click="emit('show', problem)">Show pushes</UiButton>
          <UiButton variant="outline" icon="mdi-message-text-outline" class="crm-problem__message" @click="writeToPartner(problem)">Message to the partner</UiButton>
          <UiButton variant="ghost" icon="mdi-open-in-new" :to="cardLink(problem)">CRM settings</UiButton>
        </div>
      </li>
    </ul>
  </section>

  <div v-else-if="connections > 0" class="crm-healthy" role="status">
    <span class="crm-healthy__icon"><v-icon icon="mdi-lan-check" size="18" /></span>
    <span>
      <strong>{{ connections === 1 ? 'The partner CRM is taking leads.' : `All ${connections} partner CRMs are taking leads.` }}</strong>
      {{ healthyLine }}
    </span>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import AccountLink from '@/components/admin/AccountLink.vue'
import UiButton from '@/components/ui/UiButton.vue'
import { showToast } from '@/composables/useToast'
import { copyText } from '@/copyText'
import { stamp } from '@/dates'
import {
  agoText,
  countText,
  hostOf,
  httpText,
  partnerMessage,
  percentText,
  spanText,
  stakeText,
  type CrmProblem,
  type ProblemKind,
} from './deliveryView'

const KIND_LABEL: Record<ProblemKind, string> = {
  failing: 'Failing',
  unstable: 'Unstable',
  paused: 'Paused',
}

const props = defineProps<{
  problems: CrmProblem[]
  connections: number
  pushes: number
  delivered: number
  windowPhrase: string
  now: number
}>()

const emit = defineEmits<{
  resend: [problem: CrmProblem]
  pause: [problem: CrmProblem]
  resume: [problem: CrmProblem]
  show: [problem: CrmProblem]
}>()


function cardLink(problem: CrmProblem): { path: string, query: Record<string, string> } {
  return { path: '/companies', query: { account: problem.partner.id, tab: 'integration' } }
}

async function writeToPartner(problem: CrmProblem): Promise<void> {
  const ok = await copyText(partnerMessage(problem, props.now, props.windowPhrase))
  showToast(ok ? { title: 'Message copied', lines: [`Paste it into the chat with ${problem.partner.name}`] } : 'Copy unavailable')
}

const subtitle = computed(() => {
  const count = props.problems.length
  const failing = props.problems.filter((problem) => problem.kind !== 'paused').length
  if (failing === 0) return `${countText(count, 'partner CRM is', 'partner CRMs are')} paused. New leads are not pushed there until you resume.`
  return `${countText(failing, 'partner CRM does', 'partner CRMs do')} not take leads well ${props.windowPhrase}. Leads that failed reach the partner only after a resend.`
})

const healthyLine = computed(() => {
  if (props.pushes === 0) return `No pushes ${props.windowPhrase}.`
  return `${percentText(props.delivered, props.pushes)} of ${countText(props.pushes, 'push', 'pushes')} delivered ${props.windowPhrase}.`
})
</script>

<style scoped>
.crm-problems {
  background: #fff;
  border: 1px solid #f7c6d1;
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  container-type: inline-size;
  margin-bottom: 16px;
  min-width: 0;
  padding: 16px 18px 6px;
}

.crm-problems__head {
  align-items: center;
  display: flex;
  gap: 14px;
}

.crm-problems__icon {
  align-items: center;
  background: #ffe7eb;
  border-radius: 12px;
  color: #c42f50;
  display: inline-flex;
  flex: 0 0 42px;
  height: 42px;
  justify-content: center;
}

.crm-problems__heading {
  min-width: 0;
}

.crm-problems__heading h2 {
  color: var(--lm-foreground);
  font-size: 18px;
  font-weight: 700;
  letter-spacing: -0.4px;
  margin: 0;
}

.crm-problems__heading p {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 2px 0 0;
}

.crm-problems__list {
  list-style: none;
  margin: 10px 0 0;
  padding: 0;
}

.crm-problem {
  align-items: center;
  border-top: 1px solid var(--lm-lavender);
  display: grid;
  gap: 12px 20px;
  grid-template-columns: minmax(0, 1fr) auto;
  padding: 14px 0;
}

.crm-problem__main {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.crm-problem__title {
  align-items: center;
  display: flex;
  gap: 10px;
  min-width: 0;
}

.crm-problem__name {
  font-size: 15px;
  font-weight: 700;
}

.crm-problem__chip {
  background: #ffe7eb;
  border-radius: 999px;
  color: #b82732;
  flex: 0 0 auto;
  font-size: 11.5px;
  font-weight: 700;
  padding: 2px 9px;
}

.crm-problem__chip[data-kind='unstable'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.crm-problem__chip[data-kind='paused'] {
  background: var(--lm-lavender);
  color: var(--lm-primary-deep);
}

.crm-problem__where {
  color: var(--lm-muted);
  font-size: 12.5px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.crm-problem__manager {
  align-items: center;
  color: var(--lm-muted);
  display: inline-flex;
  font-size: 12.5px;
  gap: 5px;
}

.crm-problem__manager a {
  color: var(--lm-primary-deep);
  font-weight: 600;
  text-decoration: none;
}

.crm-problem__manager a:hover {
  text-decoration: underline;
}

.crm-problem__fact--money,
.crm-problem__fact--money .v-icon {
  color: #b82732;
  font-weight: 600;
}

.crm-problem__facts {
  color: var(--lm-foreground);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 4px 18px;
  margin-top: 4px;
}

.crm-problem__fact {
  align-items: center;
  display: inline-flex;
  gap: 6px;
  min-width: 0;
}

.crm-problem__fact .v-icon {
  color: var(--lm-muted);
}

.crm-problem__meter {
  background: var(--lm-lavender);
  border-radius: 999px;
  display: inline-flex;
  flex: 0 0 52px;
  height: 6px;
  overflow: hidden;
}

.crm-problem__meter i {
  background: #e0607e;
  border-radius: 999px;
  display: block;
  height: 100%;
}

.crm-problem__error {
  align-items: baseline;
  background: #fff0f3;
  border-radius: 9px;
  color: #b82732;
  display: flex;
  flex-wrap: wrap;
  font-size: 12.5px;
  gap: 2px 8px;
  margin: 6px 0 0;
  padding: 6px 10px;
  width: fit-content;
  max-width: 100%;
}

.crm-problem__error span {
  min-width: 0;
  overflow-wrap: anywhere;
}

.crm-problem__error small {
  color: var(--lm-muted);
  font-size: 12px;
}

.crm-problem__actions {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: flex-end;
}

.crm-healthy {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: var(--lm-shadow);
  color: var(--lm-muted);
  display: flex;
  font-size: 13px;
  gap: 12px;
  margin-bottom: 16px;
  padding: 10px 14px;
}

.crm-healthy strong {
  color: var(--lm-foreground);
}

.crm-healthy__icon {
  align-items: center;
  background: var(--success-soft);
  border-radius: 10px;
  color: var(--success-strong);
  display: inline-flex;
  flex: 0 0 34px;
  height: 34px;
  justify-content: center;
}

@container (max-width: 1280px) {
  .crm-problem {
    grid-template-columns: minmax(0, 1fr);
  }

  .crm-problem__actions {
    justify-content: flex-start;
  }
}

@container (max-width: 560px) {
  .crm-problem__actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .crm-problem__actions :deep(.ui-btn) {
    min-width: 0;
    width: 100%;
  }

  .crm-problem__actions :deep(.crm-problem__message) {
    grid-column: 1 / -1;
  }

  .crm-problem__error {
    width: 100%;
  }
}
</style>
