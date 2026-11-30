<template>
  <div class="integration-page" data-inspect="integration.page">
    <div class="page-head">
      <div>
        <h1>Integration</h1>
        <p>{{ intro }}</p>
      </div>
      <div v-if="tab === 'subscribe'" id="integration-actions" />
    </div>

    <UiSegmented v-if="tabs.length > 1" v-model="tab" class="integration-tabs" :items="tabs" />

    <SendLead v-if="tab === 'send'" />
    <Subscribe v-else-if="tab === 'subscribe'" />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import SendLead from '@/components/integration/SendLead.vue'
import Subscribe from '@/components/integration/Subscribe.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import { useSessionStore } from '@/stores/session'

type TabId = 'send' | 'subscribe'

const route = useRoute()
const router = useRouter()
const session = useSessionStore()

const tabs = computed(() => {
  const items: { title: string, value: TabId }[] = []
  if (session.payload?.user?.role === 'buyer') items.push({ title: 'Send lead', value: 'send' })
  if (session.can('leads.manage')) items.push({ title: 'Subscribe', value: 'subscribe' })
  return items
})

const tab = computed<TabId>({
  get: () => {
    const wanted = route.query.tab === 'subscribe' ? 'subscribe' : route.query.tab === 'send' ? 'send' : null
    const first = tabs.value[0]?.value ?? 'subscribe'
    return tabs.value.some((item) => item.value === wanted) ? (wanted as TabId) : first
  },
  set: (value) => {
    void router.replace({ query: { ...route.query, tab: value } })
  },
})

const intro = computed(() => {
  if (tab.value === 'subscribe') {
    return 'Get a call to your tracker or CRM when something happens to a lead.'
  }
  return 'Deliver leads to your offers by API, postback, or CSV. One key covers every offer.'
})
</script>

<style scoped>
.integration-tabs {
  margin-bottom: 16px;
}
</style>
