<template>
  <UiTableCard title="Set aside by the system">
    <p class="failed-messages__hint">Messages that failed three times in a row. The queue goes on without them, send them again once the reason is gone.</p>
    <ul v-if="desk.world.failed.length" class="failed-messages">
      <li v-for="item in desk.world.failed" :key="item.id">
        <div>
          <strong>{{ item.title }}</strong>
          <small>{{ stamp(item.at) }} · {{ item.attempts }} {{ item.attempts === 1 ? 'try' : 'tries' }}<template v-if="item.leadUuid"> · <RouterLink :to="{ path: '/leads', query: { lid: leadDisplayId(item.leadUuid) } }">{{ leadDisplayId(item.leadUuid) }}</RouterLink></template></small>
          <p>{{ item.error }}</p>
        </div>
        <UiButton variant="outline" icon="mdi-refresh" :disabled="saving" @click="retry(item.id)">Send again</UiButton>
      </li>
    </ul>
    <UiEmpty v-else icon="mdi-check-all" title="Nothing is set aside" text="Every charge, payout and delivery message went through." compact plain />
  </UiTableCard>
</template>

<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { attempt, saving } from '@/components/admin/attempt'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { showToast } from '@/composables/useToast'
import { stamp } from '@/dates'
import { leadDisplayId } from '@/orderDisplay'
import { useDeskStore } from '@/stores/desk'

const desk = useDeskStore()

async function retry(id: string): Promise<void> {
  if (await attempt(() => desk.retryMessage(id), 'Not sent')) showToast({ title: 'Sent again', lines: ['If it fails once more, it comes back here.'] })
}
</script>

<style scoped>
.failed-messages {
  display: grid;
  gap: 10px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.failed-messages li {
  align-items: center;
  border: 1px solid var(--lm-lavender);
  border-radius: 14px;
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  justify-content: space-between;
  padding: 12px 14px;
}

.failed-messages li > div {
  flex: 1 1 260px;
  min-width: 0;
}

.failed-messages__hint {
  color: var(--lm-muted);
  font-size: 13.5px;
  margin: 0 0 14px;
}

.failed-messages a {
  color: var(--lm-primary);
  font-weight: 600;
  text-decoration: none;
}

.failed-messages a:hover {
  text-decoration: underline;
}

.failed-messages small {
  color: var(--lm-muted);
  display: block;
  font-size: 12.5px;
}

.failed-messages p {
  color: #b3261e;
  font-size: 13px;
  margin: 4px 0 0;
  overflow-wrap: anywhere;
}
</style>
