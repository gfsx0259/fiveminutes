<template>
  <div class="crm-page" data-inspect="crm.page">
    <Teleport v-if="actionsReady" :to="`#${props.actions}`">
      <UiButton icon="mdi-plus" :disabled="!store.choices.length" @click="startNew">New connection</UiButton>
    </Teleport>

    <p v-if="store.error" class="crm-error" role="alert">{{ store.error }}</p>

    <section class="routes" aria-label="Where your leads go">
      <h2>Where your leads go</h2>
      <p class="routes__hint">
        The acquired lead is transferred to your CRM system immediately after the purchase. The connection is selected based on the order type. You can use one for all or different ones.
      </p>
      <div class="routes__rows">
        <div v-for="route in routes" :key="route.model" class="route" :class="{ 'route--none': !route.connection }">
          <span class="route__from">{{ route.model.toUpperCase() }} orders</span>
          <span class="route__wire" :class="{ 'route__wire--live': route.connection?.active }" aria-hidden="true" />
          <button v-if="route.connection" type="button" class="route__to" @click="edit(route.connection)">
            <v-icon icon="mdi-lan-connect" size="16" />
            {{ route.connection.name }}
          </button>
          <span v-else class="route__to route__to--none">Not connected, nothing is sent</span>
        </div>
      </div>
    </section>

    <section v-if="store.loaded && !store.connections.length" class="empty">
      <v-icon icon="mdi-lan-connect" size="40" />
      <h2>Connect your CRM</h2>
      <p v-if="store.choices.length">Pick one of {{ store.choices.length }} supported CRMs, paste your keys and your leads start arriving there.</p>
      <p v-else>No CRM is available yet. Ask your manager to add one.</p>
      <UiButton v-if="store.choices.length" icon="mdi-plus" @click="startNew">New connection</UiButton>
    </section>

    <section v-else class="grid" aria-label="Connections">
      <article
        v-for="connection in store.connections"
        :key="connection.id"
        class="card"
        :class="{ 'card--off': !connection.active }"
        :data-inspect="`crm.connection.${connection.id}`"
        @click="edit(connection)"
      >
        <header class="card__top">
          <span class="card__icon"><v-icon icon="mdi-lan-connect" size="20" /></span>
          <div class="card__title">
            <b>{{ connection.name }}</b>
            <small>{{ connection.adapterName }}</small>
          </div>
          <span v-if="!connection.active" class="paused">paused</span>
        </header>
        <div class="card__tags">
          <span class="tag">{{ scopeLabel(connection.scope) }}</span>
          <span v-if="connection.canPull" class="tag tag--soft"><v-icon icon="mdi-cash-check" size="13" /> reads deposits</span>
          <span v-else class="tag tag--warn"><v-icon icon="mdi-cash-remove" size="13" /> no deposits</span>
        </div>
        <p v-if="healths[connection.id]" class="card__health" :class="`card__health--${healths[connection.id]?.status}`">
          <span class="card__dot" />
          {{ healths[connection.id]?.text }}
        </p>
        <footer class="card__foot">
          <button type="button" class="link" @click.stop="toggle(connection)">
            <v-icon :icon="connection.active ? 'mdi-pause' : 'mdi-play'" size="15" />
            {{ connection.active ? 'Pause' : 'Resume' }}
          </button>
          <span class="card__date">updated {{ ago(connection.updatedAt) }}</span>
        </footer>
      </article>

      <button v-if="store.choices.length" type="button" class="card card--add" @click="startNew">
        <v-icon icon="mdi-plus" size="22" />
        <span>New connection</span>
      </button>
    </section>

    <CrmPanel
      v-if="draft"
      v-model:draft="draft"
      :choices="store.choices"
      :saving="saving"
      :error="panelError"
      :persist="persist"
      :send="send"
      :entries="panelEntries"
      :pull="pull"
      @close="close"
      @save="saveAndClose"
      @remove="remove"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import CrmPanel from '@/components/integration/CrmPanel.vue'
import UiButton from '@/components/ui/UiButton.vue'
import { confirmAction } from '@/composables/useConfirm'
import { showErrorToast, showToast } from '@/composables/useToast'
import { draftOf, emptyDraft, scopeLabel, takenBy, type CrmConnection, type CrmDelivery, type CrmDraft, type CrmPullResult, type CrmTestResult } from '@/crmConnections'
import { useCrmConnectionStore } from '@/stores/crmConnections'

const store = useCrmConnectionStore()
const draft = ref<CrmDraft | null>(null)
const saving = ref(false)
const panelError = ref('')

const routes = computed(() => (['cpl', 'cpa'] as const).map((model) => ({
  model,
  connection: takenBy(store.connections, model),
})))

function startNew(): void {
  panelError.value = ''
  draft.value = emptyDraft(store.choices.length === 1 ? (store.choices[0] ?? null) : null)
}

function edit(connection: CrmConnection): void {
  panelError.value = ''
  draft.value = draftOf(connection)
}

function close(): void {
  draft.value = null
}

/** Saves the draft and keeps the panel open: a test needs a saved connection. */
async function persist(): Promise<string | null> {
  if (!draft.value) return null
  panelError.value = ''
  try {
    const saved = await store.save(draft.value)
    draft.value = draftOf(saved)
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
      showToast('Connection saved')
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
    title: 'Delete this connection?',
    text: 'Leads stop going to this CRM. Leads already sent stay there.',
    confirmLabel: 'Delete',
    danger: true,
  })
  if (!sure) return
  try {
    await store.remove(id)
    draft.value = null
    showToast('Connection deleted')
  } catch (error) {
    showErrorToast(error instanceof Error ? error.message : 'Could not delete')
  }
}

async function toggle(connection: CrmConnection): Promise<void> {
  try {
    await store.pause(connection.id, !connection.active)
  } catch (error) {
    showErrorToast(error instanceof Error ? error.message : 'Could not switch')
  }
}

async function send(id: string, dryRun: boolean): Promise<CrmTestResult> {
  const result = await store.test(id, dryRun)
  if (!dryRun) await store.load()
  return result
}

function pull(id: string): Promise<CrmPullResult> {
  return store.pull(id)
}

const panelEntries = computed(() => store.deliveries.filter((entry) => entry.connectionId === draft.value?.id))

/** What each card says about the health of its connection: the newest real entry, tests and found deposits aside. */
const healths = computed(() => {
  const found: Record<string, { status: string, text: string }> = {}
  for (const entry of store.deliveries) {
    if (entry.isTest || entry.kind === 'deposit' || found[entry.connectionId]) continue
    found[entry.connectionId] = { status: entry.status, text: `${health(entry)} · ${ago(entry.createdAt)}` }
  }
  return found
})

function ago(at: string): string {
  const seconds = Math.max(0, Math.round((Date.now() - new Date(at).getTime()) / 1000))
  if (seconds < 60) return 'just now'
  if (seconds < 3600) return `${Math.round(seconds / 60)}m ago`
  if (seconds < 86400) return `${Math.round(seconds / 3600)}h ago`
  return `${Math.round(seconds / 86400)}d ago`
}

function health(entry: CrmDelivery): string {
  if (entry.kind === 'pull') return entry.status === 'failed' ? 'deposit check failed' : 'deposits checked'
  if (entry.status === 'failed') return 'last push failed'
  return entry.status === 'retry' ? 'retrying a push' : 'last push ok'
}

/** The button lives in the page header, which the parent renders: wait until it is in the document. */
const props = withDefaults(defineProps<{ actions?: string }>(), { actions: 'integration-actions' })

const actionsReady = ref(false)

onMounted(() => {
  actionsReady.value = document.getElementById(props.actions) !== null
  void store.load()
})
</script>

<style scoped>
.crm-error {
  background: #fde0e0;
  border-radius: 10px;
  color: #a1181d;
  margin: 0 0 16px;
  padding: 10px 14px;
}

.routes,
.empty {
  background-color: #fbfbff;
  background-image: radial-gradient(#d9d6f5 1.2px, transparent 1.2px);
  background-size: 22px 22px;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  margin-bottom: 18px;
  padding: 20px 24px 22px;
}

.routes h2,
.empty h2 {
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
  background: var(--lm-navy);
  border-radius: 999px;
  color: #fff;
  flex-shrink: 0;
  font-size: 13px;
  font-weight: 600;
  padding: 7px 16px;
  text-align: center;
  width: 120px;
}

.route__wire {
  background: repeating-linear-gradient(to right, var(--lm-primary) 0 7px, transparent 7px 12px);
  flex-shrink: 0;
  height: 2px;
  opacity: 0.8;
  position: relative;
  width: 72px;
}

.route__wire::after {
  border-bottom: 5px solid transparent;
  border-left: 8px solid var(--lm-primary);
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

.route__to {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  box-shadow: var(--lm-shadow);
  color: var(--lm-foreground);
  display: inline-flex;
  font: inherit;
  font-size: 14px;
  font-weight: 700;
  gap: 8px;
  padding: 8px 14px;
}

button.route__to {
  cursor: pointer;
}

button.route__to:hover {
  border-color: var(--lm-primary);
}

.route__to--none {
  background: transparent;
  border-style: dashed;
  box-shadow: none;
  color: var(--lm-muted);
  font-weight: 500;
}

.empty {
  align-items: center;
  color: var(--lm-primary);
  display: grid;
  justify-items: center;
  padding: 40px 24px;
  text-align: center;
}

.empty h2 {
  color: var(--lm-foreground);
  margin-top: 8px;
}

.empty p {
  color: var(--lm-muted);
  font-size: 14px;
  margin: 4px 0 16px;
  max-width: 420px;
}

.grid {
  display: grid;
  gap: 14px;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
}

.card {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: var(--lm-shadow);
  cursor: pointer;
  display: grid;
  gap: 12px;
  padding: 14px 16px;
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
  font: inherit;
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
  gap: 12px;
}

.card__icon {
  background: var(--lm-lavender);
  border-radius: 10px;
  color: var(--lm-primary);
  display: grid;
  flex-shrink: 0;
  height: 36px;
  place-items: center;
  width: 36px;
}

.card__title {
  display: grid;
  flex: 1;
  min-width: 0;
}

.card__title b {
  font-size: 15px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card__title small {
  color: var(--lm-muted);
  font-size: 12px;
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

.card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.tag {
  align-items: center;
  background: var(--lm-navy);
  border-radius: 999px;
  color: #fff;
  display: inline-flex;
  font-size: 12px;
  font-weight: 600;
  gap: 4px;
  padding: 2px 10px;
}

.tag--soft {
  background: #e6f8ee;
  color: #0b6b34;
}

.tag--warn {
  background: #fff3cd;
  color: #7a5b00;
}

.card__health {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  gap: 6px;
  margin: 0;
}

.card__dot {
  background: #1fb86a;
  border-radius: 50%;
  height: 8px;
  width: 8px;
}

.card__health--retry .card__dot { background: #f2a516; }
.card__health--failed .card__dot { background: #d6393f; }
.card__health--failed { color: #b42318; }

.card__foot {
  align-items: center;
  display: flex;
  justify-content: space-between;
}

.card__date {
  color: var(--lm-muted);
  font-size: 12px;
}

.link {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 4px;
  margin: -4px -6px;
  padding: 4px 6px;
}

.link:hover {
  background: rgb(91 69 232 / 10%);
}

@media (max-width: 700px) {
  .route__wire {
    width: 36px;
  }

  .route__from {
    width: 96px;
  }
}
</style>
