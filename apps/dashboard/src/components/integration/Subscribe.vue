<template>
  <div class="postbacks-page" data-inspect="postbacks.page">
    <Teleport v-if="actionsReady" :to="`#${props.actions}`">
      <UiButton icon="mdi-code-json" @click="startNew(firstEvent)">New postback</UiButton>
    </Teleport>

    <p v-if="store.error" class="pb-error" role="alert">{{ store.error }}</p>

    <section class="routes" aria-label="What you hear about">
      <h2>When we call you</h2>
      <p class="routes__hint">{{ startLabel }}. Each event calls every postback you add to it.</p>
      <div class="routes__rows">
        <div
          v-for="item in lanes"
          :key="item.info.event"
          class="route"
          :class="[`tone-${item.style.tone}`, { 'route--none': item.postbacks.length === 0 }]"
          :data-inspect="`postbacks.event.${item.info.event}`"
        >
          <span class="route__from" :title="item.info.description">
            <v-icon :icon="item.style.icon" size="16" />
            {{ item.info.label }}
          </span>
          <span class="route__wire" :class="{ 'route__wire--live': item.postbacks.some((postback) => postback.active) }" aria-hidden="true" />
          <div class="route__targets">
            <button v-for="postback in item.postbacks" :key="postback.id" type="button" class="route__to" :class="{ 'route__to--off': !postback.active }" @click="edit(postback)">
              <v-icon :icon="item.style.icon" size="16" />
              {{ postback.name }}
            </button>
            <button type="button" class="route__to route__to--none" @click="startNew(item.info.event)">
              <v-icon icon="mdi-plus" size="16" />
              {{ item.postbacks.length ? 'Add another' : 'Add a postback' }}
            </button>
          </div>
          <span v-if="item.rate !== null" class="rate" :class="{ 'rate--bad': item.rate < 90 }">{{ item.rate }}% delivered · 24h</span>
        </div>
      </div>
    </section>

    <section v-if="cards.length" class="grid" aria-label="Postbacks">
      <button
        v-for="card in cards"
        :key="card.postback.id"
        type="button"
        class="card"
        :class="[`tone-${card.style.tone}`, { 'card--off': !card.postback.active }]"
        :data-inspect="`postbacks.target.${card.postback.id}`"
        @click="edit(card.postback)"
      >
        <span class="card__top">
          <b class="method" :class="`method--${card.postback.method.toLowerCase()}`">{{ card.postback.method }}</b>
          <span class="card__name">{{ card.postback.name }}</span>
          <span v-if="!card.postback.active" class="paused">paused</span>
        </span>
        <span class="card__tags">
          <span class="tag"><v-icon :icon="card.style.icon" size="13" /> {{ card.label }}</span>
        </span>
        <code class="card__url">{{ card.postback.url }}</code>
        <span class="card__foot">
          <span class="pb-dot" :class="`pb-dot--${card.postback.last?.status ?? 'idle'}`" />
          <span v-if="card.postback.last">
            {{ card.postback.last.responseCode ?? (card.postback.last.status === 'pending' ? 'queued' : 'error') }}
            · {{ ago(card.postback.last.createdAt) }}
          </span>
          <span v-else>No deliveries yet</span>
          <span v-if="card.postback.filters.length" class="chip"><v-icon icon="mdi-filter-outline" size="13" /> {{ card.postback.filters.length }}</span>
          <span v-if="card.postback.failed" class="chip chip--bad">{{ card.postback.failed }} failed</span>
        </span>
      </button>

      <button type="button" class="card card--add" @click="startNew(firstEvent)">
        <v-icon icon="mdi-code-json" size="22" />
        <span>New postback</span>
      </button>
    </section>

    <PostbackPanel
      v-if="draft && store.catalog"
      v-model:draft="draft"
      :catalog="store.catalog"
      :deliveries="panelDeliveries"
      :saving="saving"
      :error="panelError"
      :persist="persist"
      :send="send"
      @close="close"
      @save="saveAndClose"
      @remove="remove"
      @resend="resend"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import UiButton from '@/components/ui/UiButton.vue'
import PostbackPanel from '@/components/postbacks/PostbackPanel.vue'
import { confirmAction } from '@/composables/useConfirm'
import { showErrorToast, showToast } from '@/composables/useToast'
import { EVENT_STYLE, draftOf, emptyDraft, type Delivery, type Postback, type PostbackDraft, type PostbackEventName } from '@/postbacks'
import { usePostbackStore } from '@/stores/postbacks'

const store = usePostbackStore()
const draft = ref<PostbackDraft | null>(null)
const saving = ref(false)
const panelError = ref('')
let timer: ReturnType<typeof setInterval> | undefined

const lanes = computed(() => (store.catalog?.events ?? []).map((info) => {
  const postbacks = store.postbacks.filter((postback) => postback.event === info.event)
  const dayAgo = Date.now() - 86_400_000
  const recent = store.deliveries.filter((delivery) => delivery.event === info.event
    && !delivery.isTest
    && delivery.status !== 'pending'
    && new Date(delivery.createdAt).getTime() > dayAgo)
  const sent = recent.filter((delivery) => delivery.status === 'sent').length

  return {
    info,
    style: EVENT_STYLE[info.event],
    postbacks,
    rate: recent.length ? Math.round((sent / recent.length) * 100) : null,
  }
}))

const cards = computed(() => lanes.value.flatMap((item) => item.postbacks.map((postback) => ({
  postback,
  style: item.style,
  label: item.info.label,
}))))

const panelDeliveries = computed((): Delivery[] => {
  const id = draft.value?.id
  return id ? store.deliveries.filter((delivery) => delivery.postbackId === id) : []
})

// A partner owns a lead only once it is bought, so the journey of a partner starts at the sale.
const firstEvent = computed<PostbackEventName>(() => store.catalog?.events[0]?.event ?? 'lead.accepted')
const startLabel = computed(() => (firstEvent.value === 'lead.sold' ? 'You buy a lead' : 'A lead comes in through the API'))

function startNew(event: PostbackEventName): void {
  panelError.value = ''
  draft.value = { ...emptyDraft(event), name: eventLabel(event) }
}

function eventLabel(event: PostbackEventName): string {
  return store.catalog?.events.find((info) => info.event === event)?.label ?? ''
}

function edit(postback: Postback): void {
  panelError.value = ''
  draft.value = draftOf(postback)
}

function close(): void {
  draft.value = null
}

/** Saves the draft and keeps the panel open; the panel needs the id to test a postback. */
async function persist(): Promise<string | null> {
  if (!draft.value) return null
  panelError.value = ''
  if (draft.value.name.trim() === '') draft.value.name = eventLabel(draft.value.event)
  try {
    const saved = await store.save(draft.value)
    draft.value.id = saved.id
    return saved.id
  } catch (error) {
    panelError.value = error instanceof Error ? error.message : 'Could not save'
    return null
  }
}

async function saveAndClose(): Promise<void> {
  saving.value = true
  try {
    if (await persist() !== null) {
      showToast('Postback saved')
      draft.value = null
    }
  } finally {
    saving.value = false
  }
}

async function remove(): Promise<void> {
  const id = draft.value?.id
  if (!id) return
  const sure = await confirmAction({
    title: 'Delete this postback?',
    text: 'It stops firing and its delivery log is removed.',
    confirmLabel: 'Delete',
    danger: true,
  })
  if (!sure) return
  try {
    await store.remove(id)
    draft.value = null
    showToast('Postback deleted')
  } catch (error) {
    showErrorToast(error instanceof Error ? error.message : 'Could not delete')
  }
}

async function send(id: string, leadUuid: string): Promise<Delivery> {
  try {
    return await store.test(id, leadUuid)
  } catch (error) {
    panelError.value = error instanceof Error ? error.message : 'Test failed'
    throw error
  }
}

async function resend(deliveryId: string): Promise<void> {
  try {
    await store.resend(deliveryId)
    showToast('Queued again')
  } catch (error) {
    showErrorToast(error instanceof Error ? error.message : 'Could not queue')
  }
}

function ago(at: string): string {
  const seconds = Math.max(0, Math.round((Date.now() - new Date(at).getTime()) / 1000))
  if (seconds < 60) return `${seconds}s ago`
  if (seconds < 3600) return `${Math.round(seconds / 60)}m ago`
  if (seconds < 86400) return `${Math.round(seconds / 3600)}h ago`
  return `${Math.round(seconds / 86400)}d ago`
}

/** The button lives in the page header, which the parent renders: wait until it is in the document. */
const props = withDefaults(defineProps<{ actions?: string }>(), { actions: 'integration-actions' })

const actionsReady = ref(false)

onMounted(() => {
  actionsReady.value = document.getElementById(props.actions) !== null
  void store.load()
  timer = setInterval(() => {
    if (!draft.value) void store.load()
  }, 15_000)
})

onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})
</script>

<style scoped>
.pb-error {
  background: #fde0e0;
  border-radius: 10px;
  color: #a1181d;
  margin: 0 0 16px;
  padding: 10px 14px;
}

.routes {
  background-color: #fbfbff;
  background-image: radial-gradient(#d9d6f5 1.2px, transparent 1.2px);
  background-size: 22px 22px;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  margin-bottom: 18px;
  padding: 20px 24px 22px;
}

.routes h2 {
  font-size: 16px;
  letter-spacing: -0.3px;
  margin: 0;
}

.routes__hint {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 2px 0 14px;
  max-width: 640px;
}

.routes__rows {
  display: grid;
  gap: 10px;
}

.route {
  align-items: center;
  display: flex;
  gap: 0;
}

.route__from {
  align-items: center;
  background: var(--lm-navy);
  border-radius: 999px;
  color: #fff;
  display: inline-flex;
  flex-shrink: 0;
  font-size: 13px;
  font-weight: 600;
  gap: 6px;
  justify-content: center;
  padding: 7px 16px;
  text-align: center;
  width: 200px;
}

.route__wire {
  background: repeating-linear-gradient(to right, var(--pb-strong) 0 7px, transparent 7px 12px);
  flex-shrink: 0;
  height: 2px;
  opacity: 0.8;
  position: relative;
  width: 72px;
}

.route__wire::after {
  border-bottom: 5px solid transparent;
  border-left: 8px solid var(--pb-strong);
  border-top: 5px solid transparent;
  content: '';
  position: absolute;
  right: -2px;
  top: -4px;
}

.route__wire--live {
  animation: flow 0.9s linear infinite;
  background-size: 12px 2px;
  opacity: 1;
}

@keyframes flow {
  to { background-position: 12px 0; }
}

.route--none .route__wire {
  animation: none;
  background: repeating-linear-gradient(to right, #c9ccdf 0 7px, transparent 7px 12px);
}

.route--none .route__wire::after {
  border-left-color: #c9ccdf;
}

.route__targets {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.route__to {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  box-shadow: var(--lm-shadow);
  color: var(--lm-foreground);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 14px;
  font-weight: 700;
  gap: 8px;
  padding: 8px 14px;
}

.route__to:hover {
  border-color: var(--pb-strong);
}

.route__to--off {
  opacity: 0.6;
}

.route__to--none {
  background: transparent;
  border-style: dashed;
  box-shadow: none;
  color: var(--lm-muted);
  font-weight: 500;
}

.route__to--none:hover {
  background: var(--pb-soft);
  color: var(--pb-strong);
}

.rate {
  color: #17924d;
  font-size: 12px;
  font-weight: 600;
  margin-left: 14px;
}

.rate--bad {
  color: #d6393f;
}

.grid {
  display: grid;
  gap: 14px;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
}

.card {
  align-items: stretch;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: var(--lm-shadow);
  cursor: pointer;
  display: grid;
  font: inherit;
  gap: 10px;
  padding: 14px 16px;
  text-align: left;
  transition: border-color 0.15s, box-shadow 0.15s, transform 0.15s;
}

.card:hover {
  border-color: var(--lm-primary);
  box-shadow: 0 8px 22px rgb(39 32 100 / 12%);
  transform: translateY(-1px);
}

.card--off {
  opacity: 0.65;
}

.card--add {
  align-content: center;
  background: transparent;
  border: 1.5px dashed var(--lm-primary);
  box-shadow: none;
  color: var(--lm-primary);
  font-size: 13px;
  font-weight: 600;
  justify-items: center;
  min-height: 112px;
}

.card--add:hover {
  background: var(--lm-lavender);
  box-shadow: none;
}

.card__top {
  align-items: center;
  display: flex;
  gap: 8px;
}

.card__name {
  flex: 1;
  font-size: 14px;
  font-weight: 700;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.tag {
  align-items: center;
  background: var(--pb-soft);
  border-radius: 999px;
  color: var(--pb-strong);
  display: inline-flex;
  font-size: 12px;
  font-weight: 600;
  gap: 4px;
  padding: 2px 10px;
}

.card__url {
  color: var(--lm-muted);
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card__foot {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12px;
  gap: 6px 8px;
}

.paused {
  background: #eceef8;
  border-radius: 999px;
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 700;
  padding: 1px 8px;
}

.method {
  border-radius: 6px;
  font-size: 11px;
  letter-spacing: 0.4px;
  padding: 2px 7px;
}

.method--post {
  background: #e6f8ee;
  color: #0b6b34;
}

.method--get {
  background: #eaf3ff;
  color: #1b57b8;
}

.chip {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-weight: 600;
  gap: 3px;
  padding: 1px 8px;
}

.chip--bad {
  background: #fde0e0;
  color: #a1181d;
}

.pb-dot {
  border-radius: 50%;
  display: inline-block;
  height: 9px;
  width: 9px;
}

.pb-dot--sent { background: #1fa95b; }
.pb-dot--failed { background: #e5484d; }
.pb-dot--pending { background: #f5a524; }
.pb-dot--idle { background: #c9ccdf; }

.tone-red { --pb-soft: #fff0f0; --pb-strong: #d6393f; --pb-line: #f3c4c6; }
.tone-blue { --pb-soft: #eaf3ff; --pb-strong: #2a73e8; --pb-line: #bcd6fa; }
.tone-green { --pb-soft: #e6f8ee; --pb-strong: #17924d; --pb-line: #b5e6cb; }
.tone-violet { --pb-soft: #f0ebff; --pb-strong: #5b45e8; --pb-line: #cfc6fa; }

@media (max-width: 1000px) {
  .route {
    align-items: flex-start;
    flex-direction: column;
    gap: 8px;
  }

  .route__wire {
    display: none;
  }

  .rate {
    margin-left: 0;
  }
}
</style>
