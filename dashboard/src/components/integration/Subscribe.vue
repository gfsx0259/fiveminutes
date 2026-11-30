<template>
  <div class="postbacks-page" data-inspect="postbacks.page">
    <Teleport v-if="actionsReady" to="#integration-actions">
      <UiButton icon="mdi-plus" @click="startNew(firstEvent)">New postback</UiButton>
    </Teleport>

    <p v-if="store.error" class="pb-error" role="alert">{{ store.error }}</p>

    <section class="canvas" aria-label="Lead journey">
      <div class="start">
        <v-icon icon="mdi-lightning-bolt" size="18" />
        {{ startLabel }}
      </div>

      <div
        v-for="item in lanes"
        :key="item.info.event"
        class="lane"
        :class="[`tone-${item.style.tone}`, { 'lane--empty': item.postbacks.length === 0 }]"
      >
        <article class="event" :data-inspect="`postbacks.event.${item.info.event}`">
          <span class="event__icon"><v-icon :icon="item.style.icon" size="22" /></span>
          <div class="event__text">
            <h2>{{ item.info.label }}</h2>
            <p>{{ item.info.description }}</p>
            <div class="event__stats">
              <span>{{ item.postbacks.length }} {{ item.postbacks.length === 1 ? 'postback' : 'postbacks' }}</span>
              <span v-if="item.rate !== null" class="rate" :class="{ 'rate--bad': item.rate < 90 }">
                {{ item.rate }}% delivered · 24h
              </span>
            </div>
          </div>
        </article>

        <div class="wire" :class="{ 'wire--live': item.postbacks.some((postback) => postback.active) }" aria-hidden="true" />

        <div class="targets" :class="{ 'targets--empty': item.postbacks.length === 0 }">
          <button
            v-for="postback in item.postbacks"
            :key="postback.id"
            type="button"
            class="target"
            :class="{ 'target--off': !postback.active }"
            :data-inspect="`postbacks.target.${postback.id}`"
            @click="edit(postback)"
          >
            <span class="target__top">
              <b class="method" :class="`method--${postback.method.toLowerCase()}`">{{ postback.method }}</b>
              <span class="target__name">{{ postback.name }}</span>
              <span v-if="!postback.active" class="paused">paused</span>
            </span>
            <code class="target__url">{{ postback.url }}</code>
            <span class="target__foot">
              <span class="pb-dot" :class="`pb-dot--${postback.last?.status ?? 'idle'}`" />
              <span v-if="postback.last">
                {{ postback.last.responseCode ?? (postback.last.status === 'pending' ? 'queued' : 'error') }}
                · {{ ago(postback.last.createdAt) }}
              </span>
              <span v-else>No deliveries yet</span>
              <span v-if="postback.filters.length" class="chip"><v-icon icon="mdi-filter-outline" size="13" /> {{ postback.filters.length }}</span>
              <span v-if="postback.failed" class="chip chip--bad">{{ postback.failed }} failed</span>
            </span>
          </button>

          <button type="button" class="target target--add" @click="startNew(item.info.event)">
            <v-icon icon="mdi-plus" size="20" />
            <span>{{ item.postbacks.length ? 'Add another' : 'Add a postback' }}</span>
          </button>
        </div>
      </div>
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
const actionsReady = ref(false)

onMounted(() => {
  actionsReady.value = document.getElementById('integration-actions') !== null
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

.canvas {
  background-color: #fbfbff;
  background-image: radial-gradient(#d9d6f5 1.2px, transparent 1.2px);
  background-size: 22px 22px;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  display: grid;
  gap: 18px;
  padding: 28px 28px 32px;
  position: relative;
}

.start {
  align-items: center;
  background: var(--lm-navy);
  border-radius: 999px;
  color: #fff;
  display: inline-flex;
  font-size: 13px;
  font-weight: 600;
  gap: 8px;
  justify-self: start;
  padding: 8px 16px;
}

.lane {
  align-items: start;
  display: grid;
  gap: 0;
  grid-template-columns: 340px 72px minmax(0, 1fr);
  position: relative;
}

/* spine that joins the events into one journey */
.lane::before {
  background: repeating-linear-gradient(to bottom, var(--lm-border) 0 6px, transparent 6px 11px);
  content: '';
  height: 18px;
  left: 35px;
  position: absolute;
  top: -18px;
  width: 2px;
}

.event {
  align-items: flex-start;
  background: #fff;
  border: 1px solid var(--pb-line);
  border-radius: 16px;
  box-shadow: var(--lm-shadow);
  display: flex;
  gap: 14px;
  padding: 16px;
  position: relative;
  z-index: 1;
}

.event__icon {
  background: var(--pb-strong);
  border-radius: 12px;
  color: #fff;
  display: grid;
  flex-shrink: 0;
  height: 44px;
  place-items: center;
  width: 44px;
}

.event h2 {
  font-size: 16px;
  letter-spacing: -0.3px;
  margin: 0;
}

.event p {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 2px 0 8px;
}

.event__stats {
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12px;
  font-weight: 600;
  gap: 6px 12px;
}

.rate {
  color: #17924d;
}

.rate--bad {
  color: #d6393f;
}

.wire {
  align-self: start;
  background: repeating-linear-gradient(to right, var(--pb-strong) 0 7px, transparent 7px 12px);
  height: 2px;
  margin-top: 36px;
  opacity: 0.35;
  position: relative;
}

.wire::after {
  border-bottom: 5px solid transparent;
  border-left: 8px solid var(--pb-strong);
  border-top: 5px solid transparent;
  content: '';
  position: absolute;
  right: -2px;
  top: -4px;
}

.wire--live {
  animation: flow 0.9s linear infinite;
  background-size: 12px 2px;
  opacity: 1;
}

@keyframes flow {
  to { background-position: 12px 0; }
}

.targets {
  --add-height: 34px;
  display: grid;
  gap: 12px;
  margin-top: 36px;
  padding-left: 24px;
  position: relative;
}

/* nothing to branch to yet: arrow and button sit at the middle of the event, the button right at the arrow's tip */
.lane--empty {
  align-items: center;
}

.lane--empty .wire {
  align-self: center;
  margin-top: 0;
}

.targets--empty {
  margin-top: 0;
  padding-left: 6px;
}

.targets--empty::before {
  display: none;
}

/* the bus drops from the arrow and bends into the last target ("add"), so nothing hangs below it */
.targets::before {
  border-bottom: 2px solid var(--pb-line);
  border-bottom-left-radius: 12px;
  border-left: 2px solid var(--pb-line);
  bottom: calc(var(--add-height) / 2 - 1px);
  box-sizing: border-box;
  content: '';
  left: 0;
  position: absolute;
  top: 0;
  width: 24px;
}

.target {
  align-items: stretch;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: var(--lm-shadow);
  cursor: pointer;
  display: grid;
  font: inherit;
  gap: 6px;
  max-width: 560px;
  padding: 12px 14px;
  position: relative;
  text-align: left;
  transition: border-color 0.15s, box-shadow 0.15s, transform 0.15s;
}

/* stub from the vertical bus to each target */
.target::before {
  background: var(--pb-line);
  content: '';
  height: 2px;
  left: -23px;
  position: absolute;
  top: 24px;
  width: 22px;
}

.target:hover {
  border-color: var(--pb-strong);
  box-shadow: 0 8px 22px rgb(39 32 100 / 12%);
  transform: translateY(-1px);
}

.target--off {
  opacity: 0.62;
}

.target--add {
  align-items: center;
  background: transparent;
  border: 1.5px dashed var(--pb-strong);
  box-shadow: none;
  color: var(--pb-strong);
  border-radius: 10px;
  display: flex;
  font-size: 13px;
  font-weight: 600;
  gap: 4px;
  justify-content: center;
  height: var(--add-height);
  justify-self: start;
  padding: 0 14px;
}

.target--add::before {
  display: none;
}

.target--add:hover {
  background: var(--pb-soft);
}

.target__top {
  align-items: center;
  display: flex;
  gap: 8px;
}

.target__name {
  font-size: 14px;
  font-weight: 700;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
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

.target__url {
  color: var(--lm-muted);
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.target__foot {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12px;
  gap: 6px 8px;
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
  .lane {
    grid-template-columns: 1fr;
    gap: 10px;
  }

  .wire,
  .lane::before {
    display: none;
  }

  .targets {
    margin-top: 0;
  }
}
</style>
