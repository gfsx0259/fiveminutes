<template>
  <Teleport to="body">
    <div class="crm-overlay" @click.self="emit('close')">
      <aside class="crm-panel" role="dialog" aria-modal="true" :aria-label="draft.id ? 'Edit CRM connection' : 'New CRM connection'" data-inspect="crm.panel">
        <header class="crm-head">
          <span class="crm-head__icon">
            <CrmLogo :slug="choice?.slug ?? ''" :size="36" />
          </span>
          <div class="crm-head__title">
            <small>{{ choice?.name ?? 'CRM' }}</small>
            <input v-model="draft.name" class="crm-head__name" placeholder="Name this connection" maxlength="80" aria-label="Connection name">
          </div>
          <label class="crm-toggle" :title="draft.active ? 'Active' : 'Paused'">
            <input v-model="draft.active" type="checkbox">
            <span />
          </label>
          <button type="button" class="crm-icon-btn" aria-label="Close" @click="emit('close')">
            <v-icon icon="mdi-close" size="20" />
          </button>
        </header>

        <nav class="crm-tabs" role="tablist">
          <button
            v-for="item in tabs"
            :key="item.id"
            type="button"
            role="tab"
            class="crm-tab"
            :class="{ 'crm-tab--on': tab === item.id }"
            :aria-selected="tab === item.id"
            :disabled="item.id !== 'setup' && !draft.id"
            @click="tab = item.id"
          >
            <v-icon :icon="item.icon" size="16" />
            {{ item.title }}
          </button>
        </nav>

        <div class="crm-body">
          <div v-show="tab === 'setup'" class="crm-stack">
            <div class="crm-steps">
              <CrmStep :n="1" title="Choose your CRM" :state="stateOf(1)">
                <template v-if="choice" #aside>
                  <CrmLogo :slug="choice.slug" :size="32" />
                </template>
                <UiSelect
                  v-model="draft.adapterId"
                  :items="choices"
                  item-title="name"
                  item-value="id"
                  placeholder="Pick your CRM"
                  :disabled="!!draft.id"
                  searchable
                  search-placeholder="Search CRM"
                  @update:model-value="onPick"
                />
                <p v-if="draft.id" class="crm-hint">The CRM of a connection cannot be changed. Connect again to use another one.</p>
              </CrmStep>

              <CrmStep :n="2" title="Choose the payment model to set up" :state="stateOf(2)" :locked="!choice">
                <UiSegmented v-model="draft.scope" :items="SCOPES" class="crm-scope" @click="modelSeen = true" />
              </CrmStep>

              <CrmStep :n="3" title="Enter the connection details" :state="stateOf(3)" last>
                <p v-if="!choice" class="crm-hint">Pick a CRM to see what it needs from you.</p>
                <div v-else class="crm-details" @input="modelSeen = true">
                  <CrmFieldRow
                    v-for="field in required"
                    :key="field.key"
                    :field="field"
                    :value="draft.values[field.key] ?? ''"
                    :revealed="revealed.has(field.key)"
                    @update="(value: string) => draft.values[field.key] = value"
                    @reveal="toggleReveal(field.key)"
                  />
                  <button
                    v-if="optional.length"
                    type="button"
                    class="crm-more"
                    :aria-expanded="optionalOpen"
                    @click="optionalOpen = !optionalOpen"
                  >
                    <v-icon :icon="optionalOpen ? 'mdi-chevron-down' : 'mdi-chevron-right'" size="18" />
                    Optional settings
                    <span class="crm-more__count">{{ optional.length }}</span>
                  </button>
                  <div v-show="optionalOpen && optional.length" class="crm-optional">
                    <CrmFieldRow
                      v-for="field in optional"
                      :key="field.key"
                      :field="field"
                      :value="draft.values[field.key] ?? ''"
                      :revealed="revealed.has(field.key)"
                      @update="(value: string) => draft.values[field.key] = value"
                      @reveal="toggleReveal(field.key)"
                    />
                  </div>
                  <p v-if="!choice.fields.length" class="crm-hint">This CRM needs nothing from you.</p>
                </div>
              </CrmStep>
            </div>

            <p v-if="choice && !choice.canPull" class="crm-note">
              <v-icon icon="mdi-information-outline" size="16" />
              Leads are pushed to this CRM, but it cannot report deposits back, so CPA orders will not be charged through it.
            </p>
          </div>

          <div v-if="tab === 'test'" class="crm-stack">
            <section class="crm-block">
              <h3>Check the connection</h3>
              <p class="crm-hint">
                <b>Preview request</b> shows the request your CRM would get for a sample lead and sends nothing.
                <b>Push lead</b> really sends that sample (Ada Lovelace, ada@example.com) to your CRM, so it may appear there. Unsaved edits are saved first.
              </p>
              <div class="crm-actions">
                <UiButton variant="outline" icon="mdi-eye-outline" :loading="busy === 'dry'" :disabled="!!blocker || busy !== ''" @click="run(true)">Preview request</UiButton>
                <UiButton icon="mdi-send-outline" :loading="busy === 'send'" :disabled="!!blocker || busy !== ''" @click="run(false)">Push lead</UiButton>
              </div>
              <p v-if="blocker" class="crm-warn"><v-icon icon="mdi-alert-outline" size="16" /> {{ blocker }}</p>
            </section>

            <section v-if="result" class="crm-block" data-inspect="crm.test-result">
              <h3>
                {{ result.sent ? 'Result' : 'Preview' }}
                <span v-if="result.sent" class="crm-badge" :class="verdictClass">{{ verdict }}</span>
                <span v-if="result.sent && result.durationMs" class="crm-opt">{{ result.durationMs }} ms</span>
              </h3>

              <div class="crm-code">
                <div class="crm-code__title">Request</div>
                <HttpText :request="result.request" />
              </div>

              <template v-if="result.sent">
                <div class="crm-code">
                  <div class="crm-code__title">
                    Response <em v-if="result.status !== null">{{ result.status }}</em>
                  </div>
                  <pre v-if="result.error" class="crm-code__error">{{ result.error }}</pre>
                  <HttpText v-if="result.body" :text="result.body" />
                  <pre v-if="!result.error && !result.body" class="crm-code__muted">Empty body</pre>
                </div>

                <dl v-if="result.answer" class="crm-answer">
                  <div>
                    <dt>Lead in CRM</dt>
                    <dd>{{ result.answer.accepted ? 'accepted' : 'not accepted' }}</dd>
                  </div>
                  <div v-if="result.answer.externalId">
                    <dt>CRM lead id</dt>
                    <dd>{{ result.answer.externalId }}</dd>
                  </div>
                  <div v-if="result.answer.error">
                    <dt>CRM said</dt>
                    <dd>{{ result.answer.error }}</dd>
                  </div>
                </dl>
              </template>
            </section>
          </div>

          <CrmLog
            v-if="tab === 'log'"
            :entries="entries"
            :can-pull="!!draft.id && !!choice?.canPull && draft.scope !== 'cpl'"
            :pulling="pulling"
            :outcome="pullOutcome"
            :outcome-bad="pullBad"
            @pull="checkNow"
          />
        </div>

        <div v-if="notice" class="crm-notice ui-notice ui-notice--error" role="alert">
          <v-icon icon="mdi-alert-outline" size="16" />
          <span>{{ notice }}</span>
        </div>

        <footer class="crm-foot">
          <UiButton v-if="draft.id" variant="ghost" icon="mdi-delete-outline" class="crm-danger" @click="emit('remove')">Delete</UiButton>
          <span class="crm-spacer" />
          <UiButton variant="outline" @click="emit('close')">Close</UiButton>
          <UiButton :loading="saving" :disabled="!!blocker" icon="mdi-content-save-outline" @click="emit('save')">Save</UiButton>
        </footer>
      </aside>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import CrmFieldRow from '@/components/integration/CrmFieldRow.vue'
import HttpText from '@/components/HttpText.vue'
import CrmLog from '@/components/integration/CrmLog.vue'
import CrmLogo from '@/components/integration/CrmLogo.vue'
import CrmStep from '@/components/integration/CrmStep.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import { SCOPES, labelOf, missing, type CrmChoice, type CrmDelivery, type CrmDraft, type CrmField, type CrmPullResult, type CrmTestResult } from '@/crmConnections'

const props = defineProps<{
  choices: CrmChoice[]
  saving: boolean
  error: string
  persist: () => Promise<string | null>
  send: (id: string, dryRun: boolean) => Promise<CrmTestResult>
  entries: CrmDelivery[]
  pull: (id: string) => Promise<CrmPullResult>
}>()

const emit = defineEmits<{
  close: []
  save: []
  remove: []
}>()

const draft = defineModel<CrmDraft>('draft', { required: true })

const tab = ref<'setup' | 'test' | 'log'>('setup')
const busy = ref<'' | 'dry' | 'send'>('')
const result = ref<CrmTestResult | null>(null)
const testError = ref('')
const pulling = ref(false)
const pullOutcome = ref('')
const pullBad = ref(false)

const tabs = [
  { id: 'setup' as const, title: 'Setup', icon: 'mdi-tune-variant' },
  { id: 'test' as const, title: 'Test', icon: 'mdi-flask-outline' },
  { id: 'log' as const, title: 'Log', icon: 'mdi-format-list-bulleted' },
]

/** Secret fields the partner chose to see as plain text. */
const revealed = ref(new Set<string>())

const choice = computed(() => props.choices.find((item) => item.id === draft.value.adapterId) ?? null)
/** What a partner has to fill goes on top; the rest waits behind "Optional settings". */
const required = computed(() => (choice.value?.fields ?? []).filter(mustFill))
const optional = computed(() => (choice.value?.fields ?? []).filter((field) => !mustFill(field)))
/** An edit opens the list when the partner already set something in it. */
const optionalOpen = ref(optional.value.some((field) => (draft.value.values[field.key] ?? '') !== ''))
/** A new connection has the default model; the step counts as done once the partner touches it or the details. */
const modelSeen = ref(Boolean(draft.value.id))
const stepsDone = computed(() => [
  choice.value !== null,
  choice.value !== null && modelSeen.value,
  choice.value !== null && blocker.value === '',
])

/** Done steps are green; the first one still open is the current one, the rest wait. */
function stateOf(step: 1 | 2 | 3): 'done' | 'current' | 'todo' {
  if (stepsDone.value[step - 1]) return 'done'
  return stepsDone.value.findIndex((done) => !done) === step - 1 ? 'current' : 'todo'
}

const notice = computed(() => testError.value || props.error)

const blocker = computed(() => {
  if (!choice.value) return 'Pick your CRM first'
  const empty = missing(choice.value, draft.value)
  return empty.length ? `Fill in: ${empty.map(labelOf).join(', ')}` : ''
})

const verdict = computed(() => {
  const current = result.value
  if (!current) return ''
  if (current.status === null) return 'no answer'
  return current.answer?.accepted ? `${current.status} accepted` : `${current.status} not accepted`
})
const verdictClass = computed(() => (result.value?.answer?.accepted ? 'crm-badge--ok' : 'crm-badge--bad'))

/** A required field with no default: the connection is not saved without a value. */
function mustFill(field: CrmField): boolean {
  return field.required && field.default === null
}

function toggleReveal(key: string): void {
  if (!revealed.value.delete(key)) revealed.value.add(key)
}

/** Picking a CRM names the connection after it, unless the partner already typed a name. */
function onPick(id: string): void {
  const picked = props.choices.find((item) => item.id === id)
  if (!picked) return
  const known = props.choices.some((item) => item.name === draft.value.name)
  if (draft.value.name.trim() === '' || known) draft.value.name = picked.name
  draft.value.values = {}
  optionalOpen.value = false
  modelSeen.value = false
}

async function run(dry: boolean): Promise<void> {
  testError.value = ''
  busy.value = dry ? 'dry' : 'send'
  try {
    const id = await props.persist()
    if (id === null) return
    result.value = await props.send(id, dry)
  } catch (error) {
    testError.value = error instanceof Error ? error.message : 'Test failed'
  } finally {
    busy.value = ''
  }
}

async function checkNow(): Promise<void> {
  const id = draft.value.id
  if (!id) return
  pulling.value = true
  pullOutcome.value = ''
  testError.value = ''
  try {
    const result = await props.pull(id)
    pullBad.value = result.error !== ''
    pullOutcome.value = result.error !== '' ? `Check failed: ${result.error}` : result.summary
  } catch (error) {
    testError.value = error instanceof Error ? error.message : 'Check failed'
  } finally {
    pulling.value = false
  }
}
</script>

<style scoped>
.crm-overlay {
  animation: crm-fade 0.15s ease;
  background: rgb(25 30 58 / 38%);
  inset: 0;
  position: fixed;
  z-index: 2400;
}

.crm-panel {
  animation: crm-slide 0.2s ease;
  background: #fff;
  bottom: 0;
  box-shadow: -12px 0 40px rgb(39 32 100 / 18%);
  display: flex;
  flex-direction: column;
  max-width: 100vw;
  position: absolute;
  right: 0;
  top: 0;
  width: 620px;
}

@keyframes crm-slide {
  from { transform: translateX(40px); opacity: 0; }
  to { transform: none; opacity: 1; }
}

@keyframes crm-fade {
  from { opacity: 0; }
  to { opacity: 1; }
}

.crm-head {
  align-items: center;
  border-bottom: 1px solid var(--lm-border);
  display: flex;
  gap: 12px;
  padding: 16px 20px;
}

.crm-head__icon {
  color: var(--lm-primary);
  display: grid;
  flex-shrink: 0;
  height: 36px;
  place-items: center;
  width: 36px;
}

.crm-head__title {
  display: grid;
  flex: 1;
  min-width: 0;
}

.crm-head__title small {
  color: var(--lm-primary);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.4px;
  text-transform: uppercase;
}

.crm-head__name {
  background: transparent;
  border: 0;
  color: var(--lm-foreground);
  font: inherit;
  font-size: 19px;
  font-weight: 700;
  letter-spacing: -0.3px;
  outline: none;
  padding: 0;
  width: 100%;
}

.crm-head__name::placeholder {
  color: #9a9cc0;
}

.crm-tabs {
  border-bottom: 1px solid var(--lm-border);
  display: flex;
  gap: 4px;
  padding: 0 14px;
}

.crm-tab {
  align-items: center;
  background: none;
  border: 0;
  border-bottom: 2px solid transparent;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 6px;
  padding: 12px 12px 10px;
}

.crm-tab:disabled {
  cursor: not-allowed;
  opacity: 0.45;
}

.crm-tab--on {
  border-bottom-color: var(--lm-primary);
  color: var(--lm-primary-deep);
}

.crm-body {
  flex: 1;
  overflow-y: auto;
  padding: 18px 20px 24px;
}

.crm-stack {
  display: grid;
  gap: 22px;
}

.crm-details {
  display: grid;
  gap: 10px;
}

.crm-block {
  display: grid;
  gap: 12px;
}

.crm-block h3 {
  align-items: center;
  display: flex;
  font-size: 14px;
  font-weight: 700;
  gap: 8px;
  line-height: 28px;
  margin: 0;
}

.crm-opt {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
}

.crm-hint {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.crm-scope.ui-segmented {
  display: flex;
  width: 100%;
}

.crm-scope :deep(.ui-segmented__item) {
  flex: 1 1 0;
  min-width: 0;
}

.crm-more {
  align-items: center;
  align-self: start;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 4px;
  margin-left: -6px;
  padding: 4px 8px 4px 2px;
}

.crm-more:hover {
  background: #f7f4ff;
}

.crm-more:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 1px;
}

.crm-more__count {
  background: #ece8ff;
  border-radius: 999px;
  font-size: 11px;
  padding: 0 7px;
}

.crm-optional {
  display: grid;
  gap: 10px;
}

.crm-note {
  align-items: flex-start;
  background: #fff7d6;
  border: 1px solid #f0d77a;
  border-radius: 10px;
  color: #6b5200;
  display: flex;
  font-size: 13px;
  gap: 8px;
  margin: 0;
  padding: 10px 12px;
}

.crm-actions {
  display: flex;
  gap: 10px;
  margin-top: 4px;
}

.crm-warn {
  align-items: center;
  color: #b42318;
  display: flex;
  font-size: 13px;
  gap: 6px;
  margin: 0;
}

.crm-badge {
  border-radius: 999px;
  font-size: 12px;
  letter-spacing: 0;
  padding: 2px 10px;
  text-transform: none;
}

.crm-badge--ok { background: var(--success-soft); color: var(--success-strong); font-weight: 600; }
.crm-badge--bad { background: #fde8ed; color: #b3203f; font-weight: 600; }

.crm-code {
  background: #10132d;
  border-radius: 10px;
  color: #abb2bf;
  display: grid;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12.5px;
  gap: 6px;
  line-height: 1.5;
  padding: 10px 14px;
}

.crm-code__title {
  color: #8d93b8;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.3px;
  text-transform: uppercase;
}

.crm-code__title em {
  background: rgb(255 255 255 / 10%);
  border-radius: 999px;
  font-style: normal;
  margin-left: 6px;
  padding: 1px 8px;
}

.crm-code pre {
  margin: 0;
  overflow-x: auto;
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}

.crm-code pre b {
  color: #8ff0b6;
}

.crm-code__error {
  color: #ffb3b3;
}

.crm-code__muted {
  color: #6f759c;
}

.crm-answer {
  background: var(--lm-lavender);
  border-radius: 10px;
  display: grid;
  gap: 6px;
  margin: 0;
  padding: 10px 14px;
}

.crm-answer div {
  display: flex;
  font-size: 13px;
  gap: 10px;
}

.crm-answer dt {
  color: var(--lm-muted);
  min-width: 100px;
}

.crm-answer dd {
  font-weight: 600;
  margin: 0;
  overflow-wrap: anywhere;
}

.crm-notice {
  align-items: center;
  border-radius: 10px;
  display: flex;
  flex-shrink: 0;
  gap: 8px;
  margin: 0 20px 12px;
}

.crm-foot {
  align-items: center;
  border-top: 1px solid var(--lm-border);
  display: flex;
  gap: 10px;
  padding: 14px 20px;
}

.crm-spacer {
  flex: 1;
}

.crm-danger {
  color: #b42318;
}

.crm-icon-btn {
  align-items: center;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  height: 32px;
  justify-content: center;
  width: 32px;
}

.crm-icon-btn:hover {
  background: rgb(91 69 232 / 10%);
  color: var(--lm-primary-deep);
}

.crm-toggle {
  cursor: pointer;
  display: inline-block;
  height: 22px;
  position: relative;
  width: 40px;
}

.crm-toggle input {
  height: 0;
  opacity: 0;
  position: absolute;
  width: 0;
}

.crm-toggle span {
  background: #c9ccdf;
  border-radius: 999px;
  inset: 0;
  position: absolute;
  transition: background 0.15s;
}

.crm-toggle span::after {
  background: #fff;
  border-radius: 50%;
  content: '';
  height: 16px;
  left: 3px;
  position: absolute;
  top: 3px;
  transition: transform 0.15s;
  width: 16px;
}

.crm-toggle input:checked + span {
  background: var(--lm-primary);
}

.crm-toggle input:checked + span::after {
  transform: translateX(18px);
}

@media (max-width: 700px) {
  .crm-panel { width: 100vw; }
}
</style>
