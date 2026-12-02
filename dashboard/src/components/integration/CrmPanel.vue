<template>
  <Teleport to="body">
    <div class="crm-overlay" @click.self="emit('close')">
      <aside class="crm-panel" role="dialog" aria-modal="true" :aria-label="draft.id ? 'Edit CRM connection' : 'New CRM connection'" data-inspect="crm.panel">
        <header class="crm-head">
          <span class="crm-head__icon"><v-icon icon="mdi-lan-connect" size="28" /></span>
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
            <section class="crm-block">
              <h3>CRM</h3>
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
            </section>

            <section class="crm-block">
              <h3>Payment model</h3>
              <UiSegmented v-model="draft.scope" :items="SCOPES" class="crm-scope" />
            </section>

            <section v-if="choice" class="crm-block">
              <h3>Connection details</h3>
              <label v-for="field in fields" :key="field.key" class="crm-field">
                <span class="crm-label">
                  {{ labelOf(field.key) }}
                  <i v-if="mustFill(field)" class="crm-req" title="Required">*</i>
                </span>
                <span class="crm-control" :class="{ 'crm-control--secret': field.secret }">
                  <UiInput
                    :model-value="draft.values[field.key] ?? ''"
                    :placeholder="placeholderOf(field)"
                    :type="field.secret && !revealed.has(field.key) ? 'password' : 'text'"
                    :aria-label="labelOf(field.key)"
                    autocomplete="off"
                    @update:model-value="(value: string) => draft.values[field.key] = value"
                  />
                  <button
                    v-if="field.secret"
                    type="button"
                    class="crm-reveal"
                    :aria-label="revealed.has(field.key) ? `Hide ${labelOf(field.key)}` : `Show ${labelOf(field.key)}`"
                    :aria-pressed="revealed.has(field.key)"
                    @click="toggleReveal(field.key)"
                  >
                    <v-icon :icon="revealed.has(field.key) ? 'mdi-eye-off' : 'mdi-eye'" size="19" />
                  </button>
                </span>
                <span v-if="field.secret && isMasked(draft.values[field.key])" class="crm-sub">Saved. Type a new value to replace it.</span>
              </label>
              <p v-if="!choice.fields.length" class="crm-hint">This CRM needs nothing from you.</p>
            </section>

            <p v-if="choice && !choice.canPull" class="crm-note">
              <v-icon icon="mdi-information-outline" size="16" />
              Leads are pushed to this CRM, but it cannot report deposits back, so CPA orders will not be charged through it.
            </p>
          </div>

          <div v-if="tab === 'test'" class="crm-stack">
            <section class="crm-block">
              <h3>Check the connection</h3>
              <p class="crm-hint">
                <b>Preview</b> shows the request your CRM would get for a sample lead and sends nothing.
                <b>Send test lead</b> really sends that sample (Ada Lovelace, ada@example.com) to your CRM, so it may appear there. Unsaved edits are saved first.
              </p>
              <div class="crm-actions">
                <UiButton variant="outline" icon="mdi-eye-outline" :loading="busy === 'dry'" :disabled="!!blocker || busy !== ''" @click="run(true)">Preview</UiButton>
                <UiButton icon="mdi-send-outline" :loading="busy === 'send'" :disabled="!!blocker || busy !== ''" @click="run(false)">Send test lead</UiButton>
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
                <pre><b>{{ result.request.method }}</b> {{ result.request.url }}<template v-for="(value, name) in result.request.headers" :key="name">
{{ name }}: {{ value }}</template><template v-if="result.request.body">

{{ result.request.body }}</template></pre>
              </div>

              <template v-if="result.sent">
                <div class="crm-code">
                  <div class="crm-code__title">
                    Response <em v-if="result.status !== null">{{ result.status }}</em>
                  </div>
                  <pre v-if="result.error" class="crm-code__error">{{ result.error }}</pre>
                  <pre v-if="result.body">{{ result.body }}</pre>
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
import CrmLog from '@/components/integration/CrmLog.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import { MASK, SCOPES, labelOf, missing, type CrmChoice, type CrmDelivery, type CrmDraft, type CrmField, type CrmPullResult, type CrmTestResult } from '@/crmConnections'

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
/** The fields a partner has to fill go first; inside each group the order of the adapter stays. */
const fields = computed(() => {
  const all = choice.value?.fields ?? []
  return [...all.filter(mustFill), ...all.filter((field) => !mustFill(field))]
})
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

function isMasked(value: string | undefined): boolean {
  return (value ?? '').startsWith(MASK)
}

function placeholderOf(field: CrmField): string {
  if (field.default !== null && field.default !== '') return field.default.includes('{{') ? 'Filled from the lead' : `Default: ${field.default}`
  return field.required ? 'Required' : 'Optional'
}

/** Picking a CRM names the connection after it, unless the partner already typed a name. */
function onPick(id: string): void {
  const picked = props.choices.find((item) => item.id === id)
  if (!picked) return
  const known = props.choices.some((item) => item.name === draft.value.name)
  if (draft.value.name.trim() === '' || known) draft.value.name = picked.name
  draft.value.values = {}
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
  height: 32px;
  place-items: center;
  width: 32px;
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

.crm-block {
  display: grid;
  gap: 10px;
}

.crm-block h3 {
  align-items: center;
  display: flex;
  font-size: 13px;
  font-weight: 700;
  gap: 8px;
  letter-spacing: 0.3px;
  margin: 0;
  text-transform: uppercase;
}

.crm-opt {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
  letter-spacing: 0;
  text-transform: none;
}

.crm-hint {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.crm-field {
  display: grid;
  gap: 5px;
}

.crm-label {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  font-weight: 600;
  gap: 4px;
}

.crm-req {
  font-style: normal;
}

.crm-scope.ui-segmented {
  display: flex;
  width: 100%;
}

.crm-scope :deep(.ui-segmented__item) {
  flex: 1 1 0;
  min-width: 0;
}

.crm-control {
  display: block;
  position: relative;
}

.crm-control--secret :deep(.ui-input) {
  padding-right: 40px;
}

.crm-reveal {
  align-items: center;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: #2a1e62;
  cursor: pointer;
  display: flex;
  height: 34px;
  justify-content: center;
  padding: 0;
  position: absolute;
  right: 2px;
  top: 50%;
  transform: translateY(-50%);
  width: 34px;
}

.crm-reveal:hover {
  background: #f7f4ff;
}

.crm-reveal:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 1px;
}

.crm-sub {
  color: var(--lm-muted);
  font-size: 12px;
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

.crm-badge--ok { background: #d9f7e5; color: #0b6b34; }
.crm-badge--bad { background: #fde0e0; color: #a1181d; }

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
