<template>
  <div class="http">
    <pre v-if="request" class="http__text"><b>{{ request.method }}</b> <span v-html="url" /><template v-for="(content, name) in request.headers" :key="name">
<span v-html="header(name, content)" /></template><template v-if="request.body">

<span v-html="body" /></template></pre>
    <pre v-else-if="text" class="http__text" v-html="response" />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { highlightBody, highlightHeader, highlightUrl } from '@/httpHighlight'

/** One side of an exchange with a CRM: the request (line, headers, body) or just a response body. */
const props = defineProps<{
  request?: { method: string, url: string, headers: Record<string, string>, body: string }
  text?: string
}>()

const url = computed(() => highlightUrl(props.request?.url ?? ''))
const body = computed(() => highlightBody(props.request?.body ?? ''))
const response = computed(() => highlightBody(props.text ?? ''))
const header = highlightHeader
</script>

<style scoped>
.http__text {
  margin: 0;
  overflow-x: auto;
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}

.http__text b {
  color: #8ff0b6;
}

.http__text :deep(.k) {
  color: #9db4ff;
}

.http__text :deep(.n) {
  color: #ffb36b;
}

.http__text :deep(mark) {
  background: rgb(255 214 64 / 22%);
  border-radius: 4px;
  color: #ffe58a;
  padding: 0 2px;
}
</style>
