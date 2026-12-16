<template>
  <article class="req">
    <header class="req__head">
      <span class="req__method" :class="`req__method--${request.method.toLowerCase()}`">{{ request.method }}</span>
      <span class="req__tag">{{ request.encoding }}</span>
      <slot name="tags" />
    </header>

    <p class="req__url"><MacroText :text="request.url" /></p>

    <dl v-if="headers.length" class="req__list">
      <dt class="req__label">Headers</dt>
      <template v-for="[name, value] in headers" :key="name">
        <dd class="req__row"><span class="req__key">{{ name }}</span><MacroText :text="value" /></dd>
      </template>
    </dl>

    <dl v-if="body.length" class="req__list">
      <dt class="req__label">{{ request.encoding === 'query' ? 'Query' : 'Body' }}</dt>
      <template v-for="[name, value] in body" :key="name">
        <dd class="req__row"><span class="req__key">{{ name }}</span><MacroText :text="value" /></dd>
      </template>
    </dl>
    <p v-else-if="request.method === 'POST'" class="req__none">Empty body</p>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import MacroText from '@/components/adapters/MacroText.vue'
import type { CrmRequestSchema } from '@/crmAdapters'

const props = defineProps<{ request: Pick<CrmRequestSchema, 'method' | 'url' | 'encoding' | 'headers' | 'body'> }>()

const headers = computed(() => Object.entries(props.request.headers ?? {}))

/** Nested bodies are shown one line per leaf, so every macro stays visible. */
function flatten(value: unknown, prefix: string, into: Array<[string, string]>): void {
  if (value !== null && typeof value === 'object') {
    for (const [key, item] of Object.entries(value as Record<string, unknown>)) {
      flatten(item, prefix === '' ? key : `${prefix}.${key}`, into)
    }
    return
  }
  into.push([prefix, String(value)])
}

const body = computed((): Array<[string, string]> => {
  const rows: Array<[string, string]> = []
  flatten(props.request.body ?? {}, '', rows)
  return rows.slice(0, 40)
})
</script>

<style scoped>
.req {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: var(--lm-shadow);
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
  padding: 12px 14px;
}

.req__head {
  align-items: center;
  display: flex;
  gap: 6px;
}

.req__method {
  border-radius: 6px;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.4px;
  padding: 2px 7px;
}

.req__method--post {
  background: #e8f8ee;
  color: #17924d;
}

.req__method--get {
  background: #e9f1ff;
  color: #2563c7;
}

.req__tag {
  background: #f1f0ff;
  border-radius: 6px;
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 700;
  padding: 2px 7px;
  text-transform: uppercase;
}

.req__url {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12.5px;
  margin: 0;
  overflow-wrap: anywhere;
}

.req__list {
  display: grid;
  gap: 3px;
  margin: 0;
}

.req__label {
  color: var(--lm-muted);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.4px;
  text-transform: uppercase;
}

.req__row {
  align-items: baseline;
  display: grid;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  gap: 10px;
  grid-template-columns: minmax(70px, 34%) 1fr;
  margin: 0;
  overflow-wrap: anywhere;
}

.req__key {
  color: var(--lm-muted);
}

.req__none {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 0;
}
</style>
