<template>
  <div class="flow">
    <section class="flow__block">
      <h3><v-icon icon="mdi-arrow-right-bold-circle-outline" size="18" /> Push <small>a lead is sold to the partner</small></h3>
      <div v-if="push" class="flow__row">
        <div class="step step--start"><v-icon icon="mdi-lightning-bolt" size="18" /> Lead sold</div>
        <span class="wire" />
        <AdapterRequestCard :request="push" />
        <span class="wire" />
        <div class="step step--crm"><v-icon icon="mdi-server-outline" size="18" /> CRM answers</div>
        <span class="wire" />
        <article class="read">
          <p class="read__title">Lead is accepted when</p>
          <p class="read__line">HTTP <b>2xx</b><template v-if="push.response?.ok"> and <code>{{ describe(push.response.ok) }}</code></template></p>
          <p class="read__title">Then Rider reads</p>
          <dl class="read__grid">
            <dt>CRM lead id</dt><dd><code v-if="push.response?.external_id">{{ push.response.external_id }}</code><span v-else class="none">not read</span></dd>
            <dt>Autologin</dt><dd><code v-if="push.response?.autologin">{{ push.response.autologin }}</code><span v-else class="none">not read</span></dd>
            <dt>Error text</dt><dd><code v-if="push.response?.error">{{ push.response.error }}</code><span v-else class="none">not read</span></dd>
          </dl>
        </article>
      </div>
      <p v-else class="flow__empty">Push schema is not valid JSON yet.</p>
    </section>

    <section class="flow__block">
      <h3><v-icon icon="mdi-arrow-left-bold-circle-outline" size="18" /> Pull <small>did the lead make a deposit</small></h3>
      <div v-if="pull" class="flow__row">
        <div class="step step--start"><v-icon icon="mdi-timer-outline" size="18" /> Every 10 min<small>last {{ pull.window_days }} days</small></div>
        <span class="wire" />
        <AdapterRequestCard :request="pull">
          <template #tags>
            <span v-if="pull.paging" class="chip">{{ Object.keys(pull.paging)[0] }} paging</span>
          </template>
        </AdapterRequestCard>
        <span class="wire" />
        <article class="read">
          <p class="read__title">Rows are found at</p>
          <p class="read__line"><code>{{ pull.rows || 'the whole answer' }}</code></p>
          <p class="read__title">A row belongs to our lead when</p>
          <p class="read__line"><code>{{ pull.id }}</code> equals {{ pull.match === 'lead_id' ? 'our lead id (we sent it)' : 'the CRM lead id from push' }}</p>
        </article>
        <span class="wire" />
        <article class="read read--deposit">
          <p class="read__title">Deposit when any of</p>
          <ul v-if="pull.deposit?.rules?.length" class="read__rules">
            <li v-for="(rule, index) in pull.deposit.rules" :key="index"><code>{{ describe(rule) }}</code></li>
          </ul>
          <p v-if="pull.deposit?.request" class="read__line">the row is in the answer of a second request <span class="chip">{{ Object.keys(pull.deposit.request).join(', ') }} changed</span></p>
          <p v-if="!pull.deposit?.rules?.length && !pull.deposit?.request" class="read__warn"><v-icon icon="mdi-alert-outline" size="15" /> No way to see a deposit: CPA is not paid out automatically</p>
        </article>
      </div>
      <p v-else-if="pullText.trim() === ''" class="flow__empty">No pull. Rider only pushes leads to this CRM, so a deposit is never seen.</p>
      <p v-else class="flow__empty">Pull schema is not valid JSON yet.</p>
    </section>

    <section class="flow__block">
      <h3><v-icon icon="mdi-form-textbox" size="18" /> Fields <small>what the partner fills in</small></h3>
      <div v-if="fields" class="fields">
        <span v-for="field in fields" :key="field.key" class="field" :class="{ 'field--secret': field.secret }">
          <v-icon :icon="field.secret ? 'mdi-lock-outline' : 'mdi-text-box-outline'" size="14" />
          <b>{{ field.key }}</b>
          <em v-if="field.required">required</em>
          <small v-if="field.default">default <MacroText :text="field.default" /></small>
        </span>
        <span v-if="fields.length === 0" class="none">The partner fills nothing in.</span>
      </div>
      <p v-else class="flow__empty">Fields are not valid JSON yet.</p>
      <p v-if="unused.length" class="read__warn"><v-icon icon="mdi-alert-outline" size="15" /> Not used in any template: {{ unused.join(', ') }}</p>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import AdapterRequestCard from '@/components/adapters/AdapterRequestCard.vue'
import MacroText from '@/components/adapters/MacroText.vue'
import type { CrmCondition, CrmField, CrmPullSchema, CrmPushSchema } from '@/crmAdapters'

const props = defineProps<{
  fields: CrmField[] | null
  push: CrmPushSchema | null
  pull: CrmPullSchema | null
  pullText: string
}>()

function describe(rule: CrmCondition): string {
  if (rule.not_empty) return `${rule.path} is not empty`
  if (Array.isArray(rule.in)) return `${rule.path} is one of ${rule.in.join(', ')}`
  return `${rule.path} = ${String(rule.eq)}`
}

const unused = computed((): string[] => {
  const text = JSON.stringify([props.push, props.pull, props.fields?.map((field) => field.default)])
  return (props.fields ?? []).filter((field) => !text.includes(`static.${field.key}`)).map((field) => field.key)
})
</script>

<style scoped>
.flow {
  display: grid;
  gap: 22px;
}

.flow__block h3 {
  align-items: center;
  display: flex;
  font-size: 14px;
  gap: 7px;
  letter-spacing: -0.2px;
  margin: 0 0 10px;
}

.flow__block h3 small {
  color: var(--lm-muted);
  font-size: 12.5px;
  font-weight: 500;
}

.flow__row {
  align-items: center;
  display: grid;
  gap: 0;
  grid-auto-flow: column;
  grid-auto-columns: minmax(0, max-content);
  overflow-x: auto;
  padding-bottom: 6px;
}

.flow__row > .req {
  max-width: 420px;
  min-width: 300px;
}

.flow__empty {
  background: #faf9ff;
  border: 1px dashed var(--lm-border);
  border-radius: 12px;
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
  padding: 12px 14px;
}

.step {
  align-items: center;
  background: #f1f0ff;
  border-radius: 12px;
  color: var(--lm-primary-deep);
  display: flex;
  flex-direction: column;
  font-size: 13px;
  font-weight: 700;
  gap: 2px;
  min-width: 96px;
  padding: 10px 12px;
  text-align: center;
}

.step small {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 500;
}

.step--crm {
  background: #fff3df;
  color: #8a5300;
}

.wire {
  align-self: center;
  animation: flow 0.9s linear infinite;
  background: repeating-linear-gradient(to right, var(--lm-primary) 0 6px, transparent 6px 10px);
  background-size: 10px 2px;
  height: 2px;
  margin: 0 4px;
  opacity: 0.75;
  position: relative;
  width: 26px;
}

.wire::after {
  border-bottom: 4px solid transparent;
  border-left: 7px solid var(--lm-primary);
  border-top: 4px solid transparent;
  content: '';
  position: absolute;
  right: -2px;
  top: -3px;
}

@keyframes flow {
  to { background-position: 10px 0; }
}

.read {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: var(--lm-shadow);
  max-width: 340px;
  min-width: 230px;
  padding: 12px 14px;
}

.read--deposit {
  border-color: #b9e6c9;
}

.read__title {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.4px;
  margin: 8px 0 4px;
  text-transform: uppercase;
}

.read__title:first-child {
  margin-top: 0;
}

.read__line {
  font-size: 12.5px;
  margin: 0;
}

.read__grid {
  display: grid;
  font-size: 12.5px;
  gap: 4px 10px;
  grid-template-columns: auto 1fr;
  margin: 0;
}

.read__grid dt {
  color: var(--lm-muted);
}

.read__grid dd {
  margin: 0;
}

.read__rules {
  display: grid;
  font-size: 12.5px;
  gap: 4px;
  list-style: none;
  margin: 0 0 6px;
  padding: 0;
}

.read__warn {
  align-items: center;
  color: #b06a00;
  display: flex;
  font-size: 12.5px;
  gap: 5px;
  margin: 6px 0 0;
}

code {
  background: #f4f3ff;
  border-radius: 5px;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  padding: 1px 5px;
}

.none {
  color: var(--lm-muted);
  font-size: 12.5px;
}

.chip {
  background: #f1f0ff;
  border-radius: 6px;
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 600;
  padding: 2px 7px;
}

.fields {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.field {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 10px;
  display: inline-flex;
  font-size: 12.5px;
  gap: 6px;
  padding: 5px 10px;
}

.field--secret {
  background: #fbf9ff;
}

.field em {
  color: #d6393f;
  font-size: 11px;
  font-style: normal;
  font-weight: 700;
}

.field small {
  color: var(--lm-muted);
}
</style>
