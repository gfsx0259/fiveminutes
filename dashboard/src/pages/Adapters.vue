<template>
  <div class="adapters-page" data-inspect="adapters.page">
    <div class="page-head">
      <div>
        <h1>Adapters</h1>
        <p>Recipes for the CRMs partners connect: how to push a lead, how to read the answer, how to see a deposit.</p>
      </div>
      <UiButton icon="mdi-plus" @click="startNew">New adapter</UiButton>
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
              <span class="item__mark">{{ adapter.name.charAt(0).toUpperCase() }}</span>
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
          <div class="editor__names">
            <UiLabeledField label="Name"><UiInput v-model="draft.name" placeholder="Trackbox" aria-label="Name" /></UiLabeledField>
            <UiLabeledField label="Slug"><UiInput v-model="draft.slug" placeholder="trackbox" aria-label="Slug" /></UiLabeledField>
          </div>
          <UiLabeledField label="Active" class="editor__active">
            <v-switch v-model="draft.active" density="compact" hide-details color="primary" aria-label="Active" />
          </UiLabeledField>
          <UiButton v-if="draft.id" variant="outline" icon="mdi-trash-can-outline" @click="remove">Delete</UiButton>
          <UiButton icon="mdi-content-save-outline" :loading="saving" :disabled="Boolean(problem)" @click="save">Save</UiButton>
        </header>

        <p v-if="problem" class="adapters-error" role="alert"><v-icon icon="mdi-alert-circle-outline" size="16" /> {{ problem }}</p>
        <p v-else-if="saveError" class="adapters-error" role="alert"><v-icon icon="mdi-alert-circle-outline" size="16" /> {{ saveError }}</p>

        <UiSegmented v-model="tab" :items="tabs" class="editor__tabs" />

        <div v-show="tab === 'flow'" class="editor__body">
          <AdapterFlow :fields="fields.value" :push="push.value" :pull="pull.value" :pull-text="draft.pull" />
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
          <p class="hint">What a sample lead would send. Nothing is sent to the CRM.</p>
          <div class="try">
            <div class="try__values">
              <UiLabeledField v-for="field in fields.value ?? []" :key="field.key" :label="field.key">
                <UiInput v-model="values[field.key]" :placeholder="field.default ?? ''" :aria-label="field.key" />
              </UiLabeledField>
            </div>

            <p v-if="previewError" class="adapters-error" role="alert">{{ previewError }}</p>

            <template v-if="preview">
              <h4>Push request</h4>
              <pre class="out">{{ show(preview.push) }}</pre>
              <template v-if="preview.pull">
                <h4>Pull request</h4>
                <pre class="out">{{ show(preview.pull) }}</pre>
              </template>
            </template>

            <h4>Read a CRM answer</h4>
            <div class="try__answer">
              <UiLabeledField label="HTTP status"><UiInput v-model="answerStatus" aria-label="HTTP status" /></UiLabeledField>
              <UiLabeledField label="Body"><JsonEditor v-model="answerBody" label="CRM answer" placeholder="Paste what the CRM returned" class="short" /></UiLabeledField>
            </div>
            <p v-if="preview?.answer" class="verdict" :class="preview.answer.accepted ? 'verdict--ok' : 'verdict--bad'">
              <v-icon :icon="preview.answer.accepted ? 'mdi-check-circle-outline' : 'mdi-close-circle-outline'" size="18" />
              {{ preview.answer.accepted ? 'Accepted' : 'Not accepted' }}
              <span>CRM id: <code>{{ preview.answer.externalId ?? '—' }}</code></span>
              <span>Autologin: <code>{{ preview.answer.autologin ?? '—' }}</code></span>
              <span v-if="preview.answer.error">Error: <code>{{ preview.answer.error }}</code></span>
            </p>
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
  type CrmDraft,
  type CrmField,
  type CrmPreview,
  type CrmPullSchema,
  type CrmPushSchema,
  type RenderedRequest,
} from '@/crmAdapters'
import { useCrmAdapterStore } from '@/stores/crmAdapters'

const store = useCrmAdapterStore()
const draft = ref<CrmDraft | null>(null)
const search = ref('')
const tab = ref('flow')
const saving = ref(false)
const saveError = ref('')
const values = reactive<Record<string, string>>({})
const answerStatus = ref('200')
const answerBody = ref('')
const preview = ref<CrmPreview | null>(null)
const previewError = ref('')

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

/** What stops a save before the server is even asked: broken JSON. The server checks the rest. */
const problem = computed(() => fields.value.error || push.value.error || pull.value.error)

let timer: ReturnType<typeof setTimeout> | undefined

function open(adapter: CrmAdapter): void {
  draft.value = draftOf(adapter)
  saveError.value = ''
  preview.value = null
}

function startNew(): void {
  draft.value = emptyDraft()
  tab.value = 'push'
  saveError.value = ''
  preview.value = null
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

function show(request: RenderedRequest): string {
  const headers = Object.entries(request.headers).map(([name, value]) => `${name}: ${value}`).join('\n')
  return `${request.method} ${request.url}\n${headers}${request.body ? `\n\n${request.body}` : ''}`
}

async function refreshPreview(): Promise<void> {
  if (!draft.value || tab.value !== 'try' || problem.value) return
  previewError.value = ''
  try {
    const answer = answerBody.value.trim() === '' ? null : { status: Number(answerStatus.value) || 200, body: answerBody.value }
    preview.value = await store.preview(draft.value, { ...values }, answer)
  } catch (error) {
    preview.value = null
    previewError.value = error instanceof Error ? error.message : 'Could not render'
  }
}

watch([tab, () => draft.value?.fields, () => draft.value?.push, () => draft.value?.pull, answerStatus, answerBody, values], () => {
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

.item__mark {
  background: var(--lm-primary);
  border-radius: 9px;
  color: #fff;
  display: grid;
  flex-shrink: 0;
  font-weight: 800;
  height: 32px;
  place-items: center;
  width: 32px;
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

.editor__names {
  display: grid;
  flex: 1;
  gap: 12px;
  grid-template-columns: 1fr 1fr;
  min-width: 260px;
}

.editor__active {
  align-items: flex-start;
}

.editor__active :deep(.v-switch) {
  flex: none;
  margin-inline: 4px;
}

.editor__active :deep(.v-selection-control) {
  min-height: 40px;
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
  font-size: 13px;
  margin: 4px 0 0;
}

.try__values {
  display: grid;
  gap: 10px;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
}

.try__answer {
  display: grid;
  gap: 10px;
  grid-template-columns: 120px minmax(0, 1fr);
}

.out {
  background: #10132d;
  border-radius: 10px;
  color: #d7dafc;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12.5px;
  margin: 0;
  max-height: 340px;
  overflow: auto;
  padding: 12px 14px;
  white-space: pre-wrap;
  word-break: break-all;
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
</style>
