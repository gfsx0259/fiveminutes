<template>
  <Teleport to="body">
    <div class="pb-overlay" @click.self="emit('close')">
      <aside class="pb-panel" role="dialog" aria-modal="true" :aria-label="draft.id ? 'Edit postback' : 'New postback'" data-inspect="postback.panel">
        <header class="pb-panel__head" :class="`tone-${style.tone}`">
          <span class="pb-panel__icon"><v-icon :icon="style.icon" size="28" /></span>
          <div class="pb-panel__title">
            <small>{{ eventInfo?.label }}</small>
            <input v-model="draft.name" class="pb-panel__name" placeholder="Name this postback" maxlength="80" aria-label="Postback name">
          </div>
          <label class="pb-toggle" :title="draft.active ? 'Active' : 'Paused'">
            <input v-model="draft.active" type="checkbox">
            <span />
          </label>
          <button type="button" class="pb-icon-btn" aria-label="Close" @click="emit('close')">
            <v-icon icon="mdi-close" size="20" />
          </button>
        </header>

        <nav class="pb-tabs" role="tablist">
          <button
            v-for="item in tabs"
            :key="item.id"
            type="button"
            role="tab"
            class="pb-tab"
            :class="{ 'pb-tab--on': tab === item.id }"
            :aria-selected="tab === item.id"
            :disabled="item.id !== 'request' && !draft.id"
            @click="tab = item.id"
          >
            <v-icon :icon="item.icon" size="16" />
            {{ item.title }}
            <span v-if="item.id === 'log' && failedCount > 0" class="pb-tab__dot" />
          </button>
        </nav>

        <div class="pb-panel__body">
          <!-- REQUEST -->
          <div v-show="tab === 'request'" class="pb-section-stack">
            <section v-if="!draft.id" class="pb-block">
              <h3>Start from</h3>
              <div class="pb-templates">
                <button v-for="template in TEMPLATES" :key="template.id" type="button" class="pb-template" @click="useTemplate(template)">
                  <b>{{ template.title }}</b>
                  <span>{{ template.hint }}</span>
                </button>
              </div>
            </section>

            <section class="pb-block">
              <h3>Choose event</h3>
              <div class="pb-events">
                <button
                  v-for="item in catalog.events"
                  :key="item.event"
                  type="button"
                  class="pb-event-pick"
                  :class="[`tone-${EVENT_STYLE[item.event].tone}`, { 'pb-event-pick--on': draft.event === item.event }]"
                  @click="draft.event = item.event"
                >
                  <v-icon :icon="EVENT_STYLE[item.event].icon" size="16" />
                  {{ item.label }}
                </button>
              </div>
              <p class="pb-hint">{{ eventInfo?.description }}</p>
            </section>

            <section class="pb-block" @focusin="trackFocus">
              <h3>Configure request</h3>
              <div class="pb-url-row">
                <div class="pb-body">
                  <span class="pb-label">HTTP method</span>
                  <UiSegmented v-model="draft.method" :items="methodItems" />
                </div>
                <div class="pb-body pb-url-field">
                  <span class="pb-label">Your URL</span>
                  <UiInput
                    v-model="draft.url"
                    class="pb-url"
                    placeholder="https://tracker.example.com/postback?id={{lead.uuid}}"
                    aria-label="Your URL"
                  />
                </div>
              </div>

              <div class="pb-macros" aria-label="Macros">
                <span class="pb-macros__label">Click to insert</span>
                <button
                  v-for="macro in eventInfo?.macros ?? []"
                  :key="macro.name"
                  type="button"
                  class="pb-macro"
                  :title="macro.sample ? `e.g. ${macro.sample}` : 'empty for this event'"
                  @mousedown.prevent
                  @click="insert(macro.name)"
                >{{ macro.name }}</button>
              </div>

              <div v-if="draft.method === 'POST'" class="pb-body">
                <label for="pb-body">Body</label>
                <JsonEditor
                  id="pb-body"
                  ref="bodyEditor"
                  v-model="draft.body"
                  label="Body"
                  placeholder='Empty sends every field of the event as JSON. Or write your own:&#10;{ "email": "{{lead.email}}", "status": "{{lead.status}}" }'
                />
              </div>

              <div class="pb-body">
                <span class="pb-label">Headers <span v-if="draft.headers.length" class="pb-count">{{ draft.headers.length }}</span></span>
                <div v-for="(header, index) in draft.headers" :key="index" class="pb-pair">
                  <UiInput v-model="header.name" placeholder="Header" aria-label="Header name" />
                  <UiInput v-model="header.value" placeholder="Value" aria-label="Header value" />
                  <button type="button" class="pb-icon-btn" aria-label="Remove header" @click="draft.headers.splice(index, 1)">
                    <v-icon icon="mdi-close" size="18" />
                  </button>
                </div>
                <UiButton variant="outline" icon="mdi-plus" class="pb-wide" @click="draft.headers.push({ name: '', value: '' })">Add header</UiButton>
              </div>
            </section>

            <section class="pb-block pb-block--field">
              <h3 class="pb-h3--field">Conditions</h3>
              <div v-for="(filter, index) in draft.filters" :key="index" class="pb-filter">
                <UiSelect v-model="filter.field" :items="fieldItems" placeholder="Field" />
                <UiSelect v-model="filter.operator" :items="operatorItems" />
                <UiInput v-model="filter.value" :placeholder="filterPlaceholder(filter)" aria-label="Filter value" />
                <button type="button" class="pb-icon-btn" aria-label="Remove filter" @click="draft.filters.splice(index, 1)">
                  <v-icon icon="mdi-close" size="18" />
                </button>
              </div>
              <UiButton variant="outline" icon="mdi-filter-plus-outline" class="pb-wide" @click="addFilter">Add condition</UiButton>
            </section>

            <section class="pb-block pb-preview" aria-label="Preview">
              <h3>
                Preview <span class="pb-opt">with sample lead</span>
                <v-tooltip v-if="bodyState" location="top" max-width="280" :text="bodyState.text">
                  <template #activator="{ props: tipProps }">
                    <span
                      class="pb-verdict"
                      :class="`pb-verdict--${bodyState.tone}`"
                      v-bind="tipProps"
                      tabindex="0"
                      role="img"
                      :aria-label="bodyState.text"
                    >
                      <v-icon :icon="bodyIcon" size="16" />
                    </span>
                  </template>
                </v-tooltip>
              </h3>
              <div class="pb-code" data-inspect="postback.preview">
                <div class="pb-code__line"><b>{{ draft.method }}</b> <span v-html="renderedUrl" /></div>
                <template v-if="draft.method === 'POST'">
                  <pre v-if="renderedBody" v-html="renderedBody" />
                </template>
              </div>
            </section>
          </div>

          <!-- TEST -->
          <div v-if="tab === 'test'" class="pb-section-stack">
            <section class="pb-block">
              <h3>Send a test</h3>
              <p class="pb-hint">Fires this postback now with real values and shows what your server answered. Unsaved edits are saved first.</p>
              <UiSelect v-model="testLead" :items="leadItems" placeholder="Sample lead" />
              <div class="pb-actions">
                <UiButton icon="mdi-send-outline" :loading="testing" :disabled="!!blocker" @click="runTest">Send test</UiButton>
              </div>
              <p v-if="blocker && !notice" class="pb-warn"><v-icon icon="mdi-alert-outline" size="16" /> {{ blocker }}</p>
            </section>

            <section v-if="testResult" class="pb-block" data-inspect="postback.test-result">
              <h3>
                Result
                <span class="pb-status" :class="`pb-status--${testResult.status}`">
                  {{ testResult.responseCode ?? 'no answer' }}
                </span>
                <span v-if="testResult.durationMs !== null" class="pb-opt">{{ testResult.durationMs }} ms</span>
              </h3>
              <DeliveryDetails :delivery="testResult" />
            </section>
          </div>

          <!-- LOG -->
          <div v-if="tab === 'log'" class="pb-section-stack">
            <section class="pb-block">
              <h3>Deliveries <span class="pb-opt">latest {{ deliveries.length }}</span></h3>
              <p v-if="!deliveries.length" class="pb-hint">Nothing sent yet. Send a test, or wait for the first {{ eventInfo?.label.toLowerCase() }} event.</p>
              <ul v-else class="pb-log">
                <li v-for="delivery in deliveries" :key="delivery.id">
                  <button type="button" class="pb-log__row" @click="toggleOpen(delivery.id)">
                    <StatusIcon :tone="toneOf(delivery.status)" :label="delivery.status" />
                    <b>{{ delivery.responseCode ?? (delivery.status === 'pending' ? 'queued' : 'error') }}</b>
                    <span class="pb-log__what">
                      {{ delivery.isTest ? 'test' : (delivery.leadUuid ? delivery.leadUuid.slice(0, 8) : 'event') }}
                      <em v-if="delivery.attempt > 1">· try {{ delivery.attempt }}</em>
                    </span>
                    <span class="pb-log__time">{{ ago(delivery.createdAt) }}</span>
                    <v-icon :icon="opened === delivery.id ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="18" />
                  </button>
                  <div v-if="opened === delivery.id" class="pb-log__more">
                    <DeliveryDetails :delivery="delivery" />
                    <UiButton v-if="delivery.status === 'failed'" variant="outline" icon="mdi-refresh" @click="emit('resend', delivery.id)">Send again</UiButton>
                  </div>
                </li>
              </ul>
            </section>
          </div>
        </div>

        <div v-if="notice" class="pb-notice ui-notice ui-notice--error" role="alert">
          <v-icon icon="mdi-alert-outline" size="16" />
          <span>{{ notice }}</span>
        </div>

        <footer class="pb-panel__foot">
          <UiButton v-if="draft.id" variant="ghost" icon="mdi-delete-outline" class="pb-danger" @click="emit('remove')">Delete</UiButton>
          <span class="pb-spacer" />
          <UiButton variant="outline" @click="emit('close')">Close</UiButton>
          <UiButton :loading="saving" :disabled="!!blocker" icon="mdi-content-save-outline" @click="save">Save</UiButton>
        </footer>
      </aside>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import StatusIcon from '@/components/StatusIcon.vue'
import DeliveryDetails from '@/components/postbacks/DeliveryDetails.vue'
import JsonEditor from '@/components/postbacks/JsonEditor.vue'
import { useLeadStore } from '@/stores/leads'
import {
  EVENT_STYLE,
  FILTER_LABELS,
  TEMPLATES,
  macroNames,
  markedHtml,
  renderMacros,
  renderMarked,
  sampleBody,
  sampleValues,
  type Catalog,
  type Delivery,
  type PostbackDraft,
  type Template,
} from '@/postbacks'

function toneOf(status: 'pending' | 'sent' | 'failed'): 'ok' | 'bad' | 'wait' {
  return status === 'sent' ? 'ok' : status === 'failed' ? 'bad' : 'wait'
}

const props = defineProps<{
  catalog: Catalog
  deliveries: Delivery[]
  saving: boolean
  error: string
  /** Saves the draft and gives back the postback id (used before a test of an unsaved edit). */
  persist: () => Promise<string | null>
  send: (id: string, leadUuid: string) => Promise<Delivery>
}>()

const emit = defineEmits<{
  close: []
  save: []
  remove: []
  resend: [deliveryId: string]
}>()

const draft = defineModel<PostbackDraft>('draft', { required: true })

const leadStore = useLeadStore()
const tab = ref<'request' | 'test' | 'log'>('request')
const opened = ref('')
const testLead = ref('')
const testing = ref(false)
const testResult = ref<Delivery | null>(null)

const tabs = [
  { id: 'request', title: 'Request', icon: 'mdi-code-json' },
  { id: 'test', title: 'Test', icon: 'mdi-flask-outline' },
  { id: 'log', title: 'Log', icon: 'mdi-history' },
] as const

const methodItems = [{ title: 'POST', value: 'POST' }, { title: 'GET', value: 'GET' }]
const operatorItems = [
  { title: 'is', value: 'eq' },
  { title: 'is not', value: 'ne' },
  { title: 'is one of', value: 'in' },
]
function filterPlaceholder(filter: { field: string, operator: string }): string {
  if (filter.field === 'lead.deposit') return 'yes'
  return filter.operator === 'in' ? 'DE, AT, CH' : 'value'
}

const fieldItems = computed(() => props.catalog.filterFields.map((field) => ({ title: FILTER_LABELS[field] ?? field, value: field })))

const eventInfo = computed(() => props.catalog.events.find((item) => item.event === draft.value.event))
const style = computed(() => EVENT_STYLE[draft.value.event])
/** While the name and body are still the event's starter ones, picking another event swaps them too. */
watch(
  () => [draft.value.id, draft.value.event] as const,
  ([id, event], [previousId, previousEvent]) => {
    if (id !== previousId) return
    const name = draft.value.name.trim()
    const previous = props.catalog.events.find((item) => item.event === previousEvent)?.label
    const next = props.catalog.events.find((item) => item.event === event)?.label
    if (next && (name === '' || name === previous)) draft.value.name = next
    if (previousEvent && draft.value.body === sampleBody(previousEvent)) draft.value.body = sampleBody(event)
  },
)

const failedCount = computed(() => props.deliveries.filter((delivery) => delivery.status === 'failed').length)

const leadItems = computed(() => [
  { title: 'Sample lead', value: '' },
  ...leadStore.leads.slice(0, 30).map((lead) => ({
    title: `${lead.email || lead.phone || lead.uuid.slice(0, 8)} · ${lead.country} · ${lead.status ?? ''}`,
    value: lead.uuid,
  })),
])

watch(tab, (value) => {
  if (value === 'test' && leadStore.leads.length === 0) void leadStore.load()
})

const values = computed(() => sampleValues(eventInfo.value))
const allText = computed(() => [draft.value.url, draft.value.method === 'POST' ? draft.value.body : '', ...draft.value.headers.map((header) => header.value)].join('\n'))
const unknownMacros = computed(() => macroNames(allText.value).filter((name) => !(name in values.value)))
const unknownText = computed(() => unknownMacros.value.map((name) => '{{' + name + '}}').join(', '))
const renderedUrl = computed(() => markedHtml(renderMarked(draft.value.url || 'https://…', values.value, 'url')))
const renderedBody = computed(() => {
  if (draft.value.body.trim() === '') return ''
  return markedHtml(renderMarked(draft.value.body, values.value, 'json'))
})
const plainBody = computed(() => (draft.value.body.trim() === '' ? '' : renderMacros(draft.value.body, values.value, 'json')))

const bodyState = computed((): { text: string, tone: 'ok' | 'bad' | 'info' } | null => {
  if (draft.value.method !== 'POST') return null
  if (plainBody.value === '') return { text: 'Default body: every field of the event as JSON', tone: 'info' }
  try {
    JSON.parse(plainBody.value)
    return { text: 'Valid JSON', tone: 'ok' }
  } catch {
    return { text: 'Not valid JSON yet', tone: 'bad' }
  }
})

const bodyIcon = computed(() => {
  const tone = bodyState.value?.tone
  if (tone === 'ok') return 'mdi-check-circle-outline'
  if (tone === 'bad') return 'mdi-alert-circle-outline'
  return 'mdi-information-outline'
})

const blocker = computed((): string => {
  if (!/^https?:\/\/\S+/i.test(draft.value.url.trim())) return 'URL must start with http:// or https://'
  if (unknownMacros.value.length) return 'Remove macros this event does not have'
  return ''
})

/** What to tell the user: a server error, or a mistake in what they typed. An untouched empty URL stays quiet. */
const notice = computed((): string => {
  if (props.error) return props.error
  if (unknownMacros.value.length) return `${blocker.value}: ${unknownText.value}`
  if (draft.value.url.trim() !== '') return blocker.value
  return ''
})

let lastField: HTMLInputElement | HTMLTextAreaElement | null = null
let bodyFocused = false
const bodyEditor = ref<InstanceType<typeof JsonEditor> | null>(null)

/** Remember where the caret last was, so a clicked macro lands there: the body editor or a plain field. */
function trackFocus(event: FocusEvent): void {
  const target = event.target as HTMLElement
  if (target.closest('.json-editor')) {
    lastField = null
    bodyFocused = true
  } else if (target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement) {
    lastField = target
    bodyFocused = false
  }
}

function insert(name: string): void {
  const token = `{{${name}}}`
  if (bodyFocused && bodyEditor.value) {
    bodyEditor.value.insertAtCursor(token)
    return
  }
  const field = lastField
  if (field && document.body.contains(field)) {
    const start = field.selectionStart ?? field.value.length
    const end = field.selectionEnd ?? start
    field.focus()
    field.setRangeText(token, start, end, 'end')
    field.dispatchEvent(new Event('input', { bubbles: true }))
    return
  }
  draft.value.url += token
}

function useTemplate(template: Template): void {
  draft.value.method = template.method
  draft.value.url = template.url
  draft.value.body = template.body
  draft.value.headers = template.headers.map((header) => ({ ...header }))
  if (draft.value.name.trim() === '') draft.value.name = template.title
}

function addFilter(): void {
  draft.value.filters.push({ field: props.catalog.filterFields[0] ?? 'lead.country_code', operator: 'eq', value: '' })
}

function toggleOpen(id: string): void {
  opened.value = opened.value === id ? '' : id
}

function save(): void {
  emit('save')
}

async function runTest(): Promise<void> {
  testing.value = true
  try {
    const id = await props.persist()
    if (id === null) return
    testResult.value = await props.send(id, testLead.value)
  } finally {
    testing.value = false
  }
}

function ago(at: string): string {
  const seconds = Math.max(0, Math.round((Date.now() - new Date(at).getTime()) / 1000))
  if (seconds < 60) return `${seconds}s ago`
  if (seconds < 3600) return `${Math.round(seconds / 60)}m ago`
  if (seconds < 86400) return `${Math.round(seconds / 3600)}h ago`
  return `${Math.round(seconds / 86400)}d ago`
}
</script>

<style scoped>
.pb-overlay {
  background: rgb(25 30 58 / 38%);
  inset: 0;
  position: fixed;
  z-index: 2400;
  animation: pb-fade 0.15s ease;
}

.pb-panel {
  animation: pb-slide 0.2s ease;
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

@keyframes pb-slide {
  from { transform: translateX(40px); opacity: 0; }
  to { transform: none; opacity: 1; }
}

@keyframes pb-fade {
  from { opacity: 0; }
  to { opacity: 1; }
}

.pb-panel__head {
  align-items: center;
  background: #fff;
  border-bottom: 1px solid var(--lm-border);
  display: flex;
  gap: 12px;
  padding: 16px 20px;
}

.pb-panel__icon {
  color: var(--pb-strong);
  display: grid;
  flex-shrink: 0;
  height: 32px;
  place-items: center;
  width: 32px;
}

.pb-panel__title {
  display: grid;
  flex: 1;
  min-width: 0;
}

.pb-panel__title small {
  color: var(--pb-strong);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.4px;
  text-transform: uppercase;
}

.pb-panel__name {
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

.pb-panel__name::placeholder {
  color: #9a9cc0;
}

.pb-tabs {
  border-bottom: 1px solid var(--lm-border);
  display: flex;
  gap: 4px;
  padding: 0 14px;
}

.pb-tab {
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
  position: relative;
}

.pb-tab:disabled {
  cursor: not-allowed;
  opacity: 0.45;
}

.pb-tab--on {
  border-bottom-color: var(--lm-primary);
  color: var(--lm-primary-deep);
}

.pb-tab__dot {
  background: #e5484d;
  border-radius: 50%;
  height: 7px;
  width: 7px;
}

.pb-panel__body {
  flex: 1;
  overflow-y: auto;
  padding: 18px 20px 24px;
}

.pb-section-stack {
  display: grid;
  gap: 22px;
}

.pb-block {
  display: grid;
  gap: 10px;
}

.pb-block h3 {
  align-items: center;
  display: flex;
  font-size: 13px;
  font-weight: 700;
  gap: 8px;
  letter-spacing: 0.3px;
  margin: 0;
  text-transform: uppercase;
}

.pb-block--field {
  gap: 6px;
  margin-top: -8px;
}

.pb-block .pb-h3--field {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0;
  text-transform: none;
}

.pb-opt {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
  letter-spacing: 0;
  text-transform: none;
}

.pb-hint {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.pb-templates {
  display: grid;
  gap: 8px;
  grid-template-columns: repeat(2, 1fr);
}

.pb-template {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  cursor: pointer;
  display: grid;
  gap: 2px;
  padding: 10px 12px;
  text-align: left;
  transition: border-color 0.15s, box-shadow 0.15s;
}

.pb-template:hover {
  border-color: var(--lm-primary);
  box-shadow: var(--lm-shadow);
}

.pb-template b {
  font-size: 13px;
}

.pb-template span {
  color: var(--lm-muted);
  font-size: 12px;
}

.pb-events {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.pb-event-pick {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 6px;
  padding: 6px 10px;
}

.pb-event-pick--on {
  background: var(--pb-soft);
  border-color: var(--pb-strong);
  color: var(--pb-strong);
}

.pb-url-row {
  align-items: flex-end;
  display: flex;
  gap: 10px;
}

.pb-url-field {
  flex: 1;
  min-width: 0;
}

.pb-url {
  flex: 1;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 13px;
}

.pb-macros {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.pb-macros__label {
  color: var(--lm-muted);
  font-size: 12px;
  margin-right: 4px;
}

.pb-macro {
  background: #fff7d6;
  border: 1px solid #f0d77a;
  border-radius: 7px;
  color: #6b5200;
  cursor: pointer;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  padding: 2px 7px;
}

.pb-macro:hover {
  background: #ffefaa;
}

.pb-pair,
.pb-filter {
  align-items: center;
  display: grid;
  gap: 8px;
  margin-bottom: 8px;
}

.pb-pair {
  grid-template-columns: 1fr 1.4fr 32px;
}

.pb-filter {
  grid-template-columns: 1.1fr 0.9fr 1.4fr 32px;
}

.pb-body {
  display: grid;
  gap: 6px;
}

.pb-body label,
.pb-label {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
}

.pb-count {
  background: var(--lm-lavender);
  border-radius: 999px;
  font-size: 11px;
  margin-left: 4px;
  padding: 1px 7px;
}

.pb-code {
  background: #10132d;
  border: 1px solid #10132d;
  border-radius: 9px;
  box-sizing: border-box;
  color: #abb2bf;
  display: grid;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 13.5px;
  gap: 4px;
  line-height: 1.5;
  padding: 10px 16px;
}

.pb-code__line {
  overflow-wrap: anywhere;
}

.pb-code__line b {
  color: #8ff0b6;
  margin-right: 6px;
}

.pb-code pre {
  margin: 0;
  overflow-x: auto;
  white-space: pre-wrap;
}

.pb-code :deep(mark) {
  background: rgb(255 214 64 / 22%);
  border-radius: 4px;
  color: #ffe58a;
  padding: 0 2px;
}

.pb-code :deep(mark.bad) {
  background: rgb(229 72 77 / 25%);
  color: #ffb3b3;
}

.pb-verdict {
  align-items: center;
  cursor: help;
  display: inline-flex;
  outline: none;
}

.pb-verdict--ok { color: #1f9d55; }
.pb-verdict--bad { color: #e5484d; }
.pb-verdict--info { color: var(--lm-muted); }

.pb-warn {
  align-items: center;
  color: #b42318;
  display: flex;
  font-size: 13px;
  gap: 6px;
  margin: 0;
}

.pb-wide {
  width: 100%;
}

.pb-notice {
  align-items: center;
  border-radius: 10px;
  display: flex;
  gap: 8px;
  flex-shrink: 0;
  margin: 0 20px 12px;
}

.pb-actions {
  display: flex;
  gap: 10px;
}

.pb-status {
  border-radius: 999px;
  font-size: 12px;
  padding: 2px 10px;
}

.pb-status--sent { background: var(--success-soft); color: var(--success-strong); font-weight: 600; }
.pb-status--failed { background: #fde8ed; color: #b3203f; font-weight: 600; }
.pb-status--pending { background: var(--yellow-soft); color: var(--yellow-strong); font-weight: 600; }

.pb-log {
  display: grid;
  gap: 6px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.pb-log__row {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 10px;
  cursor: pointer;
  display: flex;
  font: inherit;
  font-size: 13px;
  gap: 10px;
  padding: 8px 12px;
  text-align: left;
  width: 100%;
}

.pb-log__what {
  color: var(--lm-muted);
  flex: 1;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
}

.pb-log__what em {
  font-style: normal;
}

.pb-log__time {
  color: var(--lm-muted);
  font-size: 12px;
}

.pb-log__more {
  display: grid;
  gap: 10px;
  padding: 10px 4px 4px;
}

.pb-panel__foot {
  align-items: center;
  border-top: 1px solid var(--lm-border);
  display: flex;
  gap: 10px;
  padding: 14px 20px;
}

.pb-spacer {
  flex: 1;
}

.pb-danger {
  color: #b42318;
}

.pb-icon-btn {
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

.pb-icon-btn:hover {
  background: rgb(91 69 232 / 10%);
  color: var(--lm-primary-deep);
}

.pb-toggle {
  cursor: pointer;
  display: inline-block;
  height: 22px;
  position: relative;
  width: 40px;
}

.pb-toggle input {
  height: 0;
  opacity: 0;
  position: absolute;
  width: 0;
}

.pb-toggle span {
  background: #c9ccdf;
  border-radius: 999px;
  inset: 0;
  position: absolute;
  transition: background 0.15s;
}

.pb-toggle span::after {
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

.pb-toggle input:checked + span {
  background: var(--lm-primary);
}

.pb-toggle input:checked + span::after {
  transform: translateX(18px);
}

.tone-red { --pb-soft: #fff0f0; --pb-strong: #d6393f; }
.tone-blue { --pb-soft: #eaf3ff; --pb-strong: #2a73e8; }
.tone-green { --pb-soft: #e6f8ee; --pb-strong: #17924d; }
.tone-violet { --pb-soft: #f0ebff; --pb-strong: #5b45e8; }

@media (max-width: 700px) {
  .pb-panel { width: 100vw; }
  .pb-filter { grid-template-columns: 1fr 1fr; }
}
</style>
