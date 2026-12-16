<template>
  <RouterLink v-if="item" :to="accountPath(item)" class="account-link" :title="`${item.name} · ${ROLE_TITLE[item.role]}`">
    <span class="account-link__dot" :data-role="item.role" aria-hidden="true" />
    <span class="account-link__name">{{ item.name }}</span>
  </RouterLink>
  <span v-else class="account-link account-link--none">—</span>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { accountPath, ROLE_TITLE } from '@/desk'
import { useDeskStore } from '@/stores/desk'

const props = defineProps<{
  id: string | null | undefined
}>()

const desk = useDeskStore()
const item = computed(() => desk.account(props.id))
</script>

<style scoped>
.account-link {
  align-items: center;
  color: var(--lm-foreground);
  display: inline-flex;
  gap: 8px;
  max-width: 100%;
  min-width: 0;
  text-decoration: none;
}

.account-link:hover .account-link__name {
  color: var(--lm-primary);
  text-decoration: underline;
}

.account-link__dot {
  border-radius: 50%;
  flex-shrink: 0;
  height: 8px;
  width: 8px;
}

.account-link__dot[data-role='partner'] {
  background: var(--lm-primary);
}

.account-link__dot[data-role='buyer'] {
  background: var(--success-strong);
}

.account-link__name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.account-link--none {
  color: var(--lm-muted);
}
</style>
