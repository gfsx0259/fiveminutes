<template>
  <v-dialog v-model="open" max-width="600" location="top" @after-enter="focusInput">
    <div class="lm-ask" role="dialog" aria-label="Assistant">
      <header class="lm-ask__head">
        <span class="lm-ask__icon"><v-icon icon="mdi-message-text-outline" size="18" /></span>
        <div>
          <strong>Assistant</strong>
          <small>{{ pageTitle }}</small>
        </div>
        <button type="button" class="lm-ask__close" aria-label="Close assistant" @click="open = false">
          <kbd>Esc</kbd>
        </button>
      </header>
      <div ref="log" class="lm-ask__log">
        <p v-if="!messages.length" class="lm-ask__hint">
          Ask how something works, or how many leads came in today. The answer uses your session and the Rider guide. It does not change anything.
        </p>
        <article v-for="(message, index) in messages" :key="index" class="lm-ask__row" :class="`lm-ask__row--${message.role}`">
          <small v-if="message.role === 'assistant'">Assistant</small>
          <div class="lm-ask__bubble">
            <p>{{ message.text }}</p>
            <div v-if="message.links?.length" class="lm-ask__links">
              <button v-for="link in message.links" :key="link.to" type="button" @click="go(link.to)">
                {{ link.label }}
              </button>
            </div>
          </div>
        </article>
        <article v-if="pending" class="lm-ask__row lm-ask__row--assistant">
          <small>Assistant</small>
          <div class="lm-ask__bubble"><p>Looking that up…</p></div>
        </article>
      </div>
      <form class="lm-ask__form" @submit.prevent="send">
        <v-icon icon="mdi-message-text-outline" size="20" />
        <input ref="input" v-model="draft" type="text" placeholder="Ask about today or how a page works" aria-label="Question" :disabled="pending">
      </form>
    </div>
  </v-dialog>
</template>

<script setup lang="ts">
import { Centrifuge } from 'centrifuge'
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '@/api'
import { useAssistant } from '@/composables/useAssistant'

type Link = { label: string, to: string }
type Message = { role: 'user' | 'assistant', text: string, links?: Link[] }

const { open } = useAssistant()
const route = useRoute()
const router = useRouter()
const draft = ref('')
const pending = ref(false)
const messages = ref<Message[]>([])
const input = ref<HTMLInputElement | null>(null)
const log = ref<HTMLElement | null>(null)
let socket: Centrifuge | null = null
let channel = ''
let waiting = ''

const pageTitle = computed(() => `You are on ${route.path}`)

function socketUrl(): string {
  return `${location.protocol === 'https:' ? 'wss' : 'ws'}://${location.host}/centrifugo/connection/websocket`
}

async function connect(): Promise<void> {
  if (socket) return
  const response = await api('/assistant/socket')
  const data = await response.json() as { token?: string, channel?: string, detail?: string }
  if (!response.ok || !data.token || !data.channel) {
    throw new Error(data.detail || 'The assistant is not connected.')
  }
  channel = data.channel
  const client = new Centrifuge(socketUrl(), {
    token: data.token,
    getToken: async () => {
      const again = await api('/assistant/socket')
      const fresh = await again.json() as { token?: string }
      if (!again.ok || !fresh.token) throw new Error('The assistant is not connected.')
      return fresh.token
    },
  })
  client.on('publication', (ctx) => {
    if (ctx.channel !== channel) return
    const body = ctx.data as { id?: string, answer?: string, links?: Link[], error?: string }
    if (body.id && body.id !== waiting) return
    waiting = ''
    pending.value = false
    messages.value.push({
      role: 'assistant',
      text: body.error || body.answer || 'No answer.',
      links: body.links || [],
    })
  })
  await new Promise<void>((resolve, reject) => {
    client.once('connected', () => resolve())
    client.once('error', () => reject(new Error('The assistant is not connected.')))
    client.connect()
  })
  socket = client
}

watch(open, (value) => {
  if (value) void connect().catch(() => undefined)
})

onBeforeUnmount(() => {
  socket?.disconnect()
  socket = null
})

function focusInput(): void {
  void nextTick(() => input.value?.focus())
}

watch(messages, () => {
  void nextTick(() => {
    if (log.value) log.value.scrollTop = log.value.scrollHeight
  })
}, { deep: true })

function go(to: string) {
  open.value = false
  void router.push(to)
}

async function send() {
  const question = draft.value.trim()
  if (!question || pending.value) return
  const history = messages.value.slice(-8).map((message) => ({ role: message.role, text: message.text }))
  const id = crypto.randomUUID()
  draft.value = ''
  messages.value.push({ role: 'user', text: question })
  pending.value = true
  waiting = id
  try {
    await connect()
    const response = await api('/assistant', {
      method: 'POST',
      body: JSON.stringify({ id, question, page: route.path, history }),
    })
    if (!response.ok) {
      const data = await response.json() as { detail?: string }
      waiting = ''
      pending.value = false
      messages.value.push({ role: 'assistant', text: data.detail || 'The assistant could not answer.' })
    }
  } catch {
    waiting = ''
    pending.value = false
    messages.value.push({ role: 'assistant', text: 'The assistant could not answer.' })
  }
}
</script>

<style scoped>
.lm-ask {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 16px;
  box-shadow: 0 24px 60px #1a154a3d;
  display: flex;
  flex-direction: column;
  margin-top: 10vh;
  max-height: 70vh;
  min-height: 460px;
  overflow: hidden;
}

.lm-ask__head,
.lm-ask__form {
  align-items: center;
  display: flex;
  gap: 10px;
  padding: 14px 16px;
}

.lm-ask__head {
  border-bottom: 1px solid var(--lm-lavender);
}

.lm-ask__form {
  border-top: 1px solid var(--lm-lavender);
  color: var(--lm-primary);
}

.lm-ask__icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 9px;
  color: var(--lm-primary);
  display: inline-flex;
  flex: 0 0 32px;
  height: 32px;
  justify-content: center;
}

.lm-ask__head div {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-width: 0;
}

.lm-ask__head strong {
  font-size: 14px;
}

.lm-ask__head small,
.lm-ask__hint {
  color: var(--lm-muted);
  font-size: 12px;
}

.lm-ask__close {
  background: none;
  border: 0;
  cursor: pointer;
  padding: 0;
}

.lm-ask__close kbd {
  background: #f4f2ff;
  border: 1px solid var(--lm-border);
  border-bottom-width: 2px;
  border-radius: 6px;
  color: var(--lm-primary-deep);
  font-family: inherit;
  font-size: 11px;
  font-weight: 700;
  padding: 1px 6px;
}

.lm-ask__log {
  flex: 1;
  overflow-y: auto;
  padding: 8px 16px 12px;
}

.lm-ask__hint {
  margin: 10px 0;
  text-align: center;
}

.lm-ask__row {
  display: flex;
  flex-direction: column;
  margin-top: 12px;
  max-width: 85%;
}

.lm-ask__row small {
  color: var(--lm-muted);
  font-size: 11px;
  margin: 0 4px 4px;
}

.lm-ask__row--assistant {
  align-items: flex-start;
  margin-right: auto;
}

.lm-ask__row--user {
  align-items: flex-end;
  margin-left: auto;
}

.lm-ask__bubble {
  border-radius: 16px;
  padding: 10px 12px;
}

.lm-ask__bubble p {
  font-size: 14px;
  margin: 0;
  white-space: pre-wrap;
}

.lm-ask__row--assistant .lm-ask__bubble {
  background: #f4f2f8;
  border-bottom-left-radius: 4px;
  color: var(--lm-foreground);
}

.lm-ask__row--user .lm-ask__bubble {
  background: var(--lm-primary, #5030dd);
  border-bottom-right-radius: 4px;
  color: #fff;
}

.lm-ask__links {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 8px;
}

.lm-ask__links button {
  background: var(--lm-lavender);
  border: 0;
  border-radius: 999px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  padding: 3px 10px;
}

.lm-ask__form input {
  background: none;
  border: 0;
  color: var(--lm-foreground);
  flex: 1;
  font: inherit;
  font-size: 15px;
  min-width: 0;
  outline: none;
}
</style>
