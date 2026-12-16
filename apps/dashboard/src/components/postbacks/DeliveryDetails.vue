<template>
  <div class="dd">
    <div class="dd__block">
      <span class="dd__title">Request</span>
      <HttpText :request="{ method: delivery.method, url: delivery.url, headers: delivery.headers, body: delivery.body }" />
    </div>
    <div class="dd__block">
      <span class="dd__title">
        Response
        <em v-if="delivery.responseCode !== null">{{ delivery.responseCode }}</em>
        <em v-if="delivery.durationMs !== null">{{ delivery.durationMs }} ms</em>
      </span>
      <pre v-if="delivery.error" class="dd__error">{{ delivery.error }}</pre>
      <HttpText v-if="delivery.responseBody" :text="delivery.responseBody" />
      <pre v-if="!delivery.error && !delivery.responseBody" class="dd__muted">Empty body</pre>
      <span v-if="delivery.status === 'pending'" class="dd__note">Next try {{ new Date(delivery.nextAttemptAt).toLocaleTimeString() }}</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import HttpText from '@/components/HttpText.vue'
import type { Delivery } from '@/postbacks'

defineProps<{ delivery: Delivery }>()
</script>

<style scoped>
.dd {
  display: grid;
  gap: 12px;
}

.dd__block {
  display: grid;
  gap: 6px;
}

.dd__title {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.3px;
  text-transform: uppercase;
}

.dd__title em {
  background: var(--lm-lavender);
  border-radius: 999px;
  font-style: normal;
  margin-left: 6px;
  padding: 1px 8px;
  text-transform: none;
}

.dd :deep(pre),
.dd pre {
  background: #10132d;
  border-radius: 10px;
  color: #d9dcff;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: 12px;
  margin: 0;
  max-height: 220px;
  overflow: auto;
  padding: 10px 12px;
  white-space: pre-wrap;
  word-break: break-all;
}

.dd__error {
  color: #ffb3b3 !important;
}

.dd__muted {
  color: #8e93c4 !important;
}

.dd__note {
  color: var(--lm-muted);
  font-size: 12px;
}
</style>
