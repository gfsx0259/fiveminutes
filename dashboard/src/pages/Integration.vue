<template>
  <div class="integration-page" data-inspect="integration.page">
    <div class="page-head">
      <div>
        <h1>{{ heading }}</h1>
        <p>{{ intro }}</p>
      </div>
      <div v-if="!stacked && tab === 'subscribe'" id="integration-actions" />
    </div>

    <template v-if="stacked">
      <section class="integration-section" aria-label="Lead distribution">
        <header class="section-head">
          <div>
            <h2>Lead distribution</h2>
            <p>Transfer purchased leads to your CRM system for lead management and receive information about client statuses and deposits.</p>
          </div>
          <div id="integration-actions-crm" />
        </header>
        <Crm actions="integration-actions-crm" />
      </section>

      <section class="integration-section" aria-label="Postbacks">
        <header class="section-head">
          <div>
            <h2>Postbacks</h2>
            <p>Subscribe your trackers to lead events.</p>
          </div>
          <div id="integration-actions-postbacks" />
        </header>
        <Subscribe actions="integration-actions-postbacks" />
      </section>
    </template>

    <template v-else>
      <UiSegmented v-if="tabs.length > 1" v-model="tab" class="integration-tabs" :items="tabs" />

      <SendLead v-if="tab === 'send'" />
      <Subscribe v-else-if="tab === 'subscribe'" />
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import Crm from '@/components/integration/Crm.vue'
import SendLead from '@/components/integration/SendLead.vue'
import Subscribe from '@/components/integration/Subscribe.vue'
import UiSegmented from '@/components/ui/UiSegmented.vue'
import { useSessionStore } from '@/stores/session'

type TabId = 'send' | 'subscribe'

const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const role = computed(() => session.payload?.user?.role)
const isAdmin = computed(() => role.value === 'admin')

/** A partner has two things here, a CRM and postbacks: both fit one page, so there are no tabs. */
const stacked = computed(() => role.value === 'partner' && session.can('leads.manage'))

const tabs = computed(() => {
  const items: { title: string, value: TabId }[] = []
  if (role.value === 'buyer' && session.can('integration.manage')) items.push({ title: 'Send lead', value: 'send' })
  if (session.can('leads.manage')) items.push({ title: 'Subscribe', value: 'subscribe' })
  return items
})

const heading = computed(() => (isAdmin.value ? 'Postbacks' : 'Integration'))

const tab = computed<TabId>({
  get: () => {
    const wanted = ['send', 'subscribe'].find((id) => id === route.query.tab) ?? null
    const first = tabs.value[0]?.value ?? 'subscribe'
    return tabs.value.some((item) => item.value === wanted) ? (wanted as TabId) : first
  },
  set: (value) => {
    void router.replace({ query: { ...route.query, tab: value } })
  },
})

const intro = computed(() => {
  if (stacked.value) {
    return 'Connect external platforms'
  }
  if (isAdmin.value || tab.value === 'subscribe') {
    return 'Get a call to your tracker or CRM when something happens to a lead.'
  }
  return 'Deliver leads to your offers by API, postback, or CSV. One key covers every offer.'
})
</script>

<style scoped>
.integration-tabs {
  margin-bottom: 16px;
}

.integration-section + .integration-section {
  margin-top: 36px;
}

.section-head {
  align-items: flex-end;
  display: flex;
  gap: 16px;
  justify-content: space-between;
  margin-bottom: 14px;
}

.section-head h2 {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.3px;
  margin: 0;
}

.section-head p {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 2px 0 0;
}
</style>
