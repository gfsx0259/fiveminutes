<template>
  <div class="adapters-page" data-inspect="adapters.page">
    <div class="page-head">
      <div>
        <h1>Adapters</h1>
        <p>Recipes for the CRMs partners connect: how to push a lead, how to read the answer, how to see a deposit.</p>
      </div>
      <UiButton icon="mdi-puzzle-outline" @click="startNew">New adapter</UiButton>
    </div>

    <p v-if="store.error" class="adapters-error" role="alert">{{ store.error }}</p>

    <div class="adapters-grid">
      <aside class="list" aria-label="Adapters">
        <UiInput v-model="search" placeholder="Search adapters" aria-label="Search adapters" />
        <ul>
          <li v-for="adapter in shown" :key="adapter.id">
            <button
              type="button"
              class="item"
              :class="{ 'item--on': draft?.id === adapter.id, 'item--off': !adapter.active }"
              @click="open(adapter)"
            >
              <CrmLogo :slug="adapter.slug" :size="32" />
              <span class="item__text">
                <b>{{ adapter.name }}</b>
                <small>{{ summary(adapter) }}</small>
              </span>
            </button>
          </li>
        </ul>
        <p v-if="!store.loading && shown.length === 0" class="list__none">Nothing found.</p>
      </aside>

      <section v-if="draft" class="editor" data-inspect="adapters.editor">
        <header class="editor__head">
          <CrmLogo class="editor__logo" :slug="draft.slug" :size="40" />
          <div class="editor__names">
            <UiLabeledField label="Name"><UiInput v-model="draft.name" placeholder="Trackbox" aria-label="Name" /></UiLabeledField>
            <UiLabeledField label="Slug"><UiInput v-model="draft.slug" placeholder="trackbox" aria-label="Slug" /></UiLabeledField>
          </div>
          <div class="editor__actions">
            <span v-if="!draft.active" class="editor__paused">Paused</span>
            <UiButton icon="mdi-content-save-outline" :loading="saving" :disabled="Boolean(problem)" @click="save">Save</UiButton>
            <v-menu location="bottom end" content-class="adapter-menu">
              <template #activator="{ props: menuProps }">
                <button
                  type="button"
                  class="editor__more"
                  v-bind="menuProps"
                  aria-label="More actions"
                  title="More"
                >
                  <v-icon icon="mdi-dots-horizontal" size="20" />
                </button>
              </template>
              <div class="adapter-menu__list">
                <button type="button" @click="draft.active = !draft.active">
                  <v-icon :icon="draft.active ? 'mdi-pause-circle-outline' : 'mdi-play-circle-outline'" size="16" />
                  {{ draft.active ? 'Deactivate' : 'Activate' }}
                </button>
                <button
                  v-if="draft.id"
                  type="button"
                  class="adapter-menu__danger"
                  @click="remove"
                >
                  <v-icon icon="mdi-trash-can-outline" size="16" />
                  Delete
                </button>
              </div>
            </v-menu>
          </div>
        </header>

        <p v-if="problem" class="adapters-error" role="alert"><v-icon icon="mdi-alert-circle-outline" size="16" /> {{ problem }}</p>
        <p v-else-if="saveError" class="adapters-error" role="alert"><v-icon icon="mdi-alert-circle-outline" size="16" /> {{ saveError }}</p>

        <UiSegmented v-model="tab" :items="tabs" class="editor__tabs" />

        <div v-show="tab === 'flow'" class="editor__body">
          <p class="schema-note">The schema diagram is not available on this screen.</p>
          <AdapterFlow class="schema" :fields="fields.value" :push="push.value" :pull="pull.value" :pull-text="draft.pull" />
        </div>

        <div v-show="tab === 'push'" class="editor__body">
          <p class="hint">How a lead is sent and how the answer is read. Macros: <code v-pre>{{lead.*}}</code>, <code v-pre>{{static.KEY}}</code>, filters: <code v-pre>{{lead.phone | digits}}</code>.</p>
          <JsonEditor v-model="draft.push" label="Push schema" class="big" />
        </div>

        <div v-show="tab === 'pull'" class="editor__body">
          <p class="hint">How a deposit is read back. Empty means the adapter only pushes. Poll macros: <code v-pre>{{poll.from}}</code>, <code v-pre>{{poll.to}}</code>, <code v-pre>{{poll.page}}</code>.</p>
          <JsonEditor v-model="draft.pull" label="Pull schema" placeholder="Empty: this adapter only pushes" class="big" />
        </div>

        <div v-show="tab === 'fields'" class="editor__body">
          <p class="hint">What the partner fills in when connecting. A value with a lead macro in <code>default</code> is calculated for every lead.</p>
          <JsonEditor v-model="draft.fields" label="Fields" class="big" />
        </div>

        <div v-if="tab === 'try'" class="editor__body">
          <p class="hint">
            Fill the fields as a partner would, then <b>Send</b> pushes a sample lead (Ada Lovelace, ada@example.com) to the CRM.
            It may create a real lead there. The request preview below updates as you type and sends nothing.
          </p>
          <div class="try">
            <div class="try__values">
              <UiLabeledField
                v-for="field in requiredFields"
                :key="field.key"
                :label="field.key"
                required
              >
                <UiInput v-model="values[field.key]" :placeholder="field.default ?? ''" :aria-label="field.key" :aria-required="true" />
              </UiLabeledField>
              <template v-if="showOptional || !requiredFields.length">
                <UiLabeledField v-for="field in optionalFields" :key="field.key" :label="field.key">
                  <UiInput v-model="values[field.key]" :placeholder="field.default ?? ''" :aria-label="field.key" />
                </UiLabeledField>
              </template>
            </div>
            <button
              v-if="optionalFields.length && requiredFields.length"
              type="button"
              class="try__more"
              :aria-expanded="showOptional"
              @click="showOptional = !showOptional"
            >
              <v-icon :icon="showOptional ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="18" />
              {{ showOptional ? 'Hide optional fields' : `Show ${optionalFields.length} optional fields` }}
            </button>

            <div class="try__actions">
              <UiButton icon="mdi-send-outline" :loading="sending" :disabled="!!problem || sending" @click="sendTest">Send</UiButton>
            </div>

            <p v-if="previewError" class="adapters-error" role="alert">{{ previewError }}</p>
            <p v-if="sendError" class="adapters-error" role="alert">{{ sendError }}</p>

            <template v-if="preview">
              <h4>Push request</h4>
              <div class="out"><HttpText :request="preview.push" /></div>
              <template v-if="preview.pull">
                <h4>Pull request</h4>
                <div class="out"><HttpText :request="preview.pull" /></div>
              </template>
            </template>

            <span
              v-if="sending || testResult"
              class="try__wire"
              :class="{ 'try__wire--live': sending, 'try__wire--ok': testResult?.answer?.accepted, 'try__wire--bad': testResult && !testResult.answer?.accepted }"
              aria-hidden="true"
            />

            <template v-if="testResult">
              <h4>
                Response
                <em v-if="testResult.status !== null" class="try__badge" :class="testResult.answer?.accepted ? 'try__badge--ok' : 'try__badge--bad'">{{ testResult.status }}</em>
                <span v-if="testResult.durationMs" class="try__ms">{{ testResult.durationMs }} ms</span>
              </h4>
              <div class="out">
                <pre v-if="testResult.error" class="out__error">{{ testResult.error }}</pre>
                <HttpText v-if="testResult.body" :text="testResult.body" />
                <pre v-if="!testResult.error && !testResult.body" class="out__muted">Empty body</pre>
              </div>
              <p v-if="testResult.answer" class="verdict" :class="testResult.answer.accepted ? 'verdict--ok' : 'verdict--bad'">
                <v-icon :icon="testResult.answer.accepted ? 'mdi-check-circle-outline' : 'mdi-close-circle-outline'" size="18" />
                {{ testResult.answer.accepted ? 'Accepted' : 'Not accepted' }}
                <span>CRM id: <code>{{ testResult.answer.externalId ?? '—' }}</code></span>
                <span>Autologin: <code>{{ testResult.answer.autologin ?? '—' }}</code></span>
                <span v-if="testResult.answer.error">Error: <code>{{ testResult.answer.error }}</code></span>
              </p>
            </template>
          </div>
        </div>
      </section>

      <section v-else class="editor editor--empty">
        <v-icon icon="mdi-puzzle-outline" size="34" />
        <p>Pick an adapter to see how it works, or create a new one.</p>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AdapterFlow from '@/components/adapters/AdapterFlow.vue'
import HttpText from '@/components/HttpText.vue'
import CrmLogo from '@/components/integration/CrmLogo.vue'
import JsonEditor from '@/components/postbacks/JsonEditor.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import { confirmAction } from '@/composables/useConfirm'
import { showErrorToast, showToast } from '@/composables/useToast'
import {
  draftOf,
  emptyDraft,
  parseJson,
  summary,
  type CrmAdapter,
  type CrmAdapterTestResult,
  type CrmDraft,
  type CrmField,
  type CrmPreview,
  type CrmPullSchema,
  type CrmPushSchema,
} from '@/crmAdapters'
import { useCrmAdapterStore } from '@/stores/crmAdapters'

const store = useCrmAdapterStore()
const draft = ref<CrmDraft | null>(null)
const search = ref('')
const tab = ref('flow')
const saving = ref(false)
const saveError = ref('')
const values = reactive<Record<string, string>>({})
const preview = ref<CrmPreview | null>(null)
const previewError = ref('')
const sending = ref(false)
const sendError = ref('')
const testResult = ref<CrmAdapterTestResult | null>(null)

const tabs = [
  { title: 'Flow', value: 'flow' },
  { title: 'Push', value: 'push' },
  { title: 'Pull', value: 'pull' },
  { title: 'Fields', value: 'fields' },
  { title: 'Try it', value: 'try' },
]

const shown = computed(() => {
  const needle = search.value.trim().toLowerCase()
  return store.adapters.filter((adapter) => needle === '' || `${adapter.name} ${adapter.slug}`.toLowerCase().includes(needle))
})

const fields = computed(() => parseJson<CrmField[]>(draft.value?.fields ?? '', 'Fields'))
const push = computed(() => parseJson<CrmPushSchema>(draft.value?.push ?? '', 'Push schema'))
const pull = computed(() => parseJson<CrmPullSchema>(draft.value?.pull ?? '', 'Pull schema', true))
const requiredFields = computed(() => (fields.value.value ?? []).filter((field) => field.required))
const optionalFields = computed(() => (fields.value.value ?? []).filter((field) => !field.required))
const showOptional = ref(false)

/** What stops a save before the server is even asked: broken JSON. The server checks the rest. */
const problem = computed(() => fields.value.error || push.value.error || pull.value.error)

let timer: ReturnType<typeof setTimeout> | undefined

function open(adapter: CrmAdapter): void {
  draft.value = draftOf(adapter)
  saveError.value = ''
  preview.value = null
  testResult.value = null
  sendError.value = ''
  showOptional.value = false
}

function startNew(): void {
  draft.value = emptyDraft()
  tab.value = 'push'
  saveError.value = ''
  preview.value = null
  testResult.value = null
  sendError.value = ''
  showOptional.value = false
}

async function save(): Promise<void> {
  if (!draft.value) return
  saving.value = true
  saveError.value = ''
  try {
    const saved = await store.save(draft.value)
    draft.value = draftOf(saved)
    showToast('Adapter saved')
  } catch (error) {
    saveError.value = error instanceof Error ? error.message : 'Could not save'
  } finally {
    saving.value = false
  }
}

async function remove(): Promise<void> {
  const id = draft.value?.id
  if (!id) return
  const sure = await confirmAction({
    title: 'Delete this adapter?',
    text: 'Partners can no longer connect this CRM.',
    confirmLabel: 'Delete',
    danger: true,
  })
  if (!sure) return
  try {
    await store.remove(id)
    draft.value = null
    showToast('Adapter deleted')
  } catch (error) {
    showErrorToast(error instanceof Error ? error.message : 'Could not delete')
  }
}

async function refreshPreview(): Promise<void> {
  if (!draft.value || tab.value !== 'try' || problem.value) return
  previewError.value = ''
  try {
    preview.value = await store.preview(draft.value, { ...values })
  } catch (error) {
    preview.value = null
    previewError.value = error instanceof Error ? error.message : 'Could not render'
  }
}

async function sendTest(): Promise<void> {
  if (!draft.value || problem.value) return
  sending.value = true
  sendError.value = ''
  try {
    testResult.value = await store.test(draft.value, { ...values })
  } catch (error) {
    testResult.value = null
    sendError.value = error instanceof Error ? error.message : 'Could not send'
  } finally {
    sending.value = false
  }
}

watch([tab, () => draft.value?.fields, () => draft.value?.push, () => draft.value?.pull, values], () => {
  testResult.value = null
  sendError.value = ''
  clearTimeout(timer)
  timer = setTimeout(refreshPreview, 350)
}, { deep: true })

onMounted(() => store.load())
</script>

<style scoped>
.page-head {
  align-items: flex-start;
  display: flex;
  gap: 16px;
  justify-content: space-between;
}

.adapters-error {
  align-items: center;
  background: #fff1f1;
  border: 1px solid #f3c4c4;
  border-radius: 10px;
  color: #b3262c;
  display: flex;
  font-size: 13px;
  gap: 6px;
  margin: 0 0 12px;
  padding: 8px 12px;
}

.adapters-grid {
  align-items: start;
  display: grid;
  gap: 18px;
  grid-template-columns: 280px minmax(0, 1fr);
}

.list {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 16px;
  box-shadow: var(--lm-shadow);
  display: grid;
  gap: 10px;
  grid-template-rows: auto minmax(0, 1fr);
  height: calc(100vh - 190px);
  padding: 12px;
}

.list ul {
  align-content: start;
  display: grid;
  gap: 4px;
  list-style: none;
  margin: 0;
  min-height: 0;
  overflow-y: auto;
  padding: 0;
}

.list__none {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.item {
  align-items: center;
  background: none;
  border: 1px solid transparent;
  border-radius: 11px;
  cursor: pointer;
  display: flex;
  gap: 10px;
  padding: 8px;
  text-align: left;
  width: 100%;
}

.item:hover {
  background: #f7f7ff;
}

.item--on {
  background: #f1f0ff;
  border-color: var(--lm-border);
}

.item--off {
  opacity: 0.55;
}

.item__text {
  display: grid;
  min-width: 0;
}

.item__text b {
  font-size: 13.5px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.item__text small {
  color: var(--lm-muted);
  font-size: 11.5px;
}

.editor {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 16px;
  box-shadow: var(--lm-shadow);
  display: grid;
  gap: 14px;
  min-width: 0;
  padding: 16px 18px 20px;
}

.editor--empty {
  color: var(--lm-muted);
  justify-items: center;
  padding: 60px 20px;
}

.editor__head {
  align-items: end;
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.editor__logo {
  align-self: center;
  margin-bottom: 2px;
}

.editor__names {
  display: grid;
  flex: 1;
  gap: 12px;
  grid-template-columns: 1fr 1fr;
  min-width: 260px;
}

.editor__actions {
  align-items: center;
  display: flex;
  gap: 8px;
  margin-bottom: 1px;
}

.editor__paused {
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  padding: 4px 10px;
}

.editor__more {
  align-items: center;
  appearance: none;
  background: transparent;
  border: 1px solid var(--lm-border);
  border-radius: 10px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: inline-flex;
  height: var(--lm-control-height);
  justify-content: center;
  width: var(--lm-control-height);
}

.editor__more:hover,
.editor__more:focus-visible {
  background: var(--lm-lavender);
  outline: none;
}

.adapter-menu__list {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  box-shadow: 0 8px 24px #27206414;
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 160px;
  padding: 6px;
}

.adapter-menu__list > button {
  align-items: center;
  appearance: none;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: var(--lm-foreground);
  cursor: pointer;
  display: flex;
  font: inherit;
  font-size: 13px;
  gap: 9px;
  line-height: 20px;
  min-height: 36px;
  padding: 7px 9px;
  text-align: left;
  width: 100%;
}

.adapter-menu__list > button:hover,
.adapter-menu__list > button:focus-visible {
  background: var(--lm-lavender);
  color: var(--lm-primary-deep);
  font-weight: 600;
  outline: none;
}

.adapter-menu__list > button.adapter-menu__danger:hover,
.adapter-menu__list > button.adapter-menu__danger:focus-visible {
  background: #fde8ec;
  color: #c42f50;
}

.editor__tabs {
  justify-self: start;
}

.editor__body {
  min-width: 0;
}

.hint {
  color: var(--lm-muted);
  font-size: 12.5px;
  margin: 0 0 10px;
}

code {
  background: #f4f3ff;
  border-radius: 5px;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  padding: 1px 5px;
}

.editor__body .big {
  height: calc(100vh - 380px);
  min-height: 300px;
}

.editor__body .short {
  height: 150px;
}

.try {
  display: grid;
  gap: 12px;
}

.try h4 {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 8px;
  margin: 4px 0 0;
}

.try__values {
  display: grid;
  gap: 10px;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
}

.try__more {
  align-items: center;
  background: none;
  border: 0;
  color: var(--lm-primary);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 4px;
  padding: 0;
  width: fit-content;
}

.try__more:hover {
  color: var(--lm-primary-deep);
}

.try__more:focus-visible {
  border-radius: 4px;
  outline: 2px solid var(--lm-primary);
  outline-offset: 2px;
}

.try__actions {
  display: flex;
  gap: 8px;
}

.try__wire {
  background: repeating-linear-gradient(to bottom, var(--lm-primary) 0 7px, transparent 7px 12px);
  background-size: 2px 12px;
  height: 40px;
  justify-self: center;
  margin: 2px 0;
  opacity: 0.85;
  position: relative;
  width: 2px;
}

.try__wire::after {
  border-left: 5px solid transparent;
  border-right: 5px solid transparent;
  border-top: 8px solid var(--lm-primary);
  bottom: -2px;
  content: '';
  left: 50%;
  position: absolute;
  transform: translateX(-50%);
}

.try__wire--live {
  animation: try-flow 0.9s linear infinite;
  opacity: 1;
}

.try__wire--ok {
  background: repeating-linear-gradient(to bottom, #17924d 0 7px, transparent 7px 12px);
  background-size: 2px 12px;
}

.try__wire--ok::after {
  border-top-color: #17924d;
}

.try__wire--bad {
  background: repeating-linear-gradient(to bottom, #b3262c 0 7px, transparent 7px 12px);
  background-size: 2px 12px;
}

.try__wire--bad::after {
  border-top-color: #b3262c;
}

@keyframes try-flow {
  to { background-position: 0 12px; }
}

.try__badge {
  background: #fff1f1;
  border-radius: 999px;
  color: #b3262c;
  font-style: normal;
  font-weight: 700;
  padding: 1px 8px;
}

.try__badge--ok {
  background: #e8f8ee;
  color: #17924d;
}

.try__badge--bad {
  background: #fff1f1;
  color: #b3262c;
}

.try__ms {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
}

.out {
  background: #10132d;
  border-radius: 10px;
  color: #d9dcff;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12.5px;
  margin: 0;
  max-height: 340px;
  overflow: auto;
  padding: 12px 14px;
}

.out__error {
  color: #ffb3b3;
  margin: 0;
  white-space: pre-wrap;
  word-break: break-all;
}

.out__muted {
  color: #8e93c4;
  margin: 0;
}

.verdict {
  align-items: center;
  border-radius: 10px;
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  font-weight: 600;
  gap: 6px 14px;
  margin: 0;
  padding: 9px 12px;
}

.verdict span {
  color: var(--lm-muted);
  font-weight: 500;
}

.verdict--ok {
  background: #e8f8ee;
  color: #17924d;
}

.verdict--bad {
  background: #fff1f1;
  color: #b3262c;
}

.schema-note {
  display: none;
}

@media (max-width: 800px) {
  .page-head {
    flex-direction: column;
  }

  .adapters-grid {
    grid-template-columns: 1fr;
  }

  .list {
    height: auto;
    max-height: 280px;
  }

  .editor__head {
    align-items: stretch;
    flex-direction: column;
  }

  .editor__names {
    grid-template-columns: 1fr;
    min-width: 0;
    width: 100%;
  }

  .editor__actions {
    margin-bottom: 0;
  }

  .schema {
    display: none;
  }

  .schema-note {
    color: var(--lm-muted);
    display: block;
    font-size: 13px;
    margin: 0;
  }
}
</style>

<style>
.adapter-menu.v-overlay__content {
  background: transparent;
  box-shadow: none;
}
</style>
