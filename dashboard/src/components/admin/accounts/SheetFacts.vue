<template>
  <dl class="sheet-facts" :class="{ 'sheet-facts--card': card }">
    <div>
      <dt>Type</dt>
      <dd><span class="sheet-facts__type" :data-role="account.role">{{ ROLE_TITLE[account.role] }}</span></dd>
    </div>
    <div>
      <dt>Stage</dt>
      <dd>
        <RouterLink :to="`/pipeline?type=${queryOfType(account.role)}`" class="sheet-facts__stage" title="Open the pipeline">
          {{ stage?.title ?? '—' }}<small>{{ days === 0 ? 'today' : `${days} d in stage` }}</small>
        </RouterLink>
      </dd>
    </div>
    <div class="sheet-facts__manager">
      <dt>Manager</dt>
      <dd>
        <UiSelect v-model="manager" :items="options" placeholder="Unassigned" empty-label="Unassigned" compact />
      </dd>
    </div>
    <div>
      <dt>Invited by</dt>
      <dd class="sheet-facts__stack" :title="account.invitedBy">{{ personName(desk.world, account.invitedBy) }}<small>{{ dayDate(account.createdAt) }}</small></dd>
    </div>
    <div>
      <dt>Telegram</dt>
      <dd>
        <CopyableText v-if="account.telegram" :text="account.telegram" toast-label="Telegram">{{ account.telegram }}</CopyableText>
        <span v-else class="sheet-facts__none">Not set</span>
      </dd>
    </div>
  </dl>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { ROLE_TITLE, type DeskAccount } from '@/desk'
import { accountManagers, dayDate, personName, queryOfType } from '@/components/admin/accounts/accountFacts'
import { useNow } from '@/components/admin/accounts/useNow'
import { attempt } from '@/components/admin/attempt'
import CopyableText from '@/components/CopyableText.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import { showToast } from '@/composables/useToast'
import { useDeskStore } from '@/stores/desk'

const props = defineProps<{
  account: DeskAccount
  card?: boolean
}>()

const desk = useDeskStore()
const now = useNow()

const stage = computed(() => desk.world.pipelines[props.account.role].find((item) => item.id === props.account.stage))
const days = computed(() => (props.account.stageSince > 0 ? Math.max(0, Math.floor((now.value - props.account.stageSince) / 86_400_000)) : 0))
const options = computed(() => accountManagers(desk.world, props.account.manager))

async function assign(email: string): Promise<void> {
  if (!await attempt(() => desk.updateCompany(props.account.id, { manager: email }), 'The manager is not changed')) return
  const to = personName(desk.world, email)
  showToast(email ? `${to} manages ${props.account.name} now` : `${props.account.name} has no manager now`)
}

const manager = computed({
  get: () => props.account.manager || null,
  set: (value: string | null) => {
    const next = value ?? ''
    if (next !== props.account.manager) void assign(next)
  },
})
</script>

<style scoped>
.sheet-facts {
  display: grid;
  gap: 10px 16px;
  grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.1fr) minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 1.2fr);
  margin: 0;
}

@container (max-width: 640px) {
  .sheet-facts:not(.sheet-facts--card) {
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
  }
}

.sheet-facts > div {
  min-width: 0;
}

.sheet-facts dt {
  color: var(--lm-muted);
  font-size: 11.5px;
  font-weight: 600;
  letter-spacing: 0.2px;
  margin-bottom: 2px;
  text-transform: uppercase;
}

.sheet-facts dd {
  align-items: baseline;
  display: flex;
  font-size: 13.5px;
  font-weight: 600;
  gap: 6px;
  margin: 0;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sheet-facts small {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
}

.sheet-facts__type {
  color: var(--lavender-strong);
}

.sheet-facts__type[data-role='buyer'] {
  color: var(--success-strong);
}

.sheet-facts__stage {
  color: var(--lm-primary-deep);
  display: flex;
  flex-direction: column;
  min-width: 0;
  text-decoration: none;
}

.sheet-facts__stage:hover {
  text-decoration: underline;
}

.sheet-facts__stack {
  align-items: flex-start;
  flex-direction: column;
  gap: 0;
}

.sheet-facts--card {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  padding: 14px 16px;
}

.sheet-facts__none {
  color: var(--lm-muted);
  font-weight: 500;
}

.sheet-facts__manager dd {
  overflow: visible;
}

.sheet-facts__manager :deep(.ui-select) {
  width: 100%;
}
</style>
