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
      <dd class="sheet-facts__stack" :title="account.invitedBy">{{ personName(demo.world, account.invitedBy) }}<small>{{ dayDate(account.createdAt) }}</small></dd>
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
import { ROLE_TITLE, type DemoAccount } from '@/adminDemo'
import { accountManagers, accountTarget, dayDate, personName, queryOfType } from '@/components/admin/accounts/accountFacts'
import { useNow } from '@/components/admin/accounts/useNow'
import CopyableText from '@/components/CopyableText.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import { showToast } from '@/composables/useToast'
import { useAdminDemoStore } from '@/stores/adminDemo'

const props = defineProps<{
  account: DemoAccount
  card?: boolean
}>()

const demo = useAdminDemoStore()
const now = useNow()

const stage = computed(() => demo.world.pipelines[props.account.role].find((item) => item.id === props.account.stage))
const days = computed(() => (props.account.stageSince > 0 ? Math.max(0, Math.floor((now.value - props.account.stageSince) / 86_400_000)) : 0))
const options = computed(() => accountManagers(demo.world, props.account.manager))

const manager = computed({
  get: () => props.account.manager || null,
  set: (value: string | null) => {
    const next = value ?? ''
    if (next === props.account.manager) return
    const from = personName(demo.world, props.account.manager)
    props.account.manager = next
    const to = personName(demo.world, next)
    demo.log('accounts', next ? `Assigned ${to} as the manager of ${props.account.name}` : `Removed the manager of ${props.account.name}`, accountTarget(props.account), [{ field: 'Manager', from, to }])
    showToast(next ? `${to} manages ${props.account.name} now` : `${props.account.name} has no manager now`)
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
