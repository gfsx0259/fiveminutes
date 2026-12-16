<template>
  <button
    v-if="inplace && accountId && name"
    type="button"
    class="account-cell"
    :title="title || name"
    @click="emit('open')"
  >
    <v-icon :icon="icon" size="16" />
    <span class="account-cell__text">
      <span>{{ name }}</span>
      <small v-if="who">({{ who }})</small>
    </span>
  </button>
  <RouterLink
    v-else-if="accountId && name"
    class="account-cell"
    :to="{ path: '/companies', query: tab ? { account: accountId, tab } : { account: accountId } }"
    :title="title || name"
    @click.stop
  >
    <v-icon :icon="icon" size="16" />
    <span class="account-cell__text">
      <span>{{ name }}</span>
      <small v-if="who">({{ who }})</small>
    </span>
  </RouterLink>
  <span v-else-if="name" class="account-cell account-cell--static" :title="title || name">
    <v-icon :icon="icon" size="16" />
    <span class="account-cell__text">
      <span>{{ name }}</span>
      <small v-if="who">({{ who }})</small>
    </span>
  </span>
  <span v-else class="text-medium-emphasis">—</span>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  accountId?: string | null
  name?: string | null
  who?: string | null
  title?: string | null
  icon?: string
  tab?: string | null
  inplace?: boolean
}>(), {
  accountId: null,
  name: null,
  who: null,
  title: null,
  icon: 'mdi-domain',
  tab: null,
  inplace: false,
})

const emit = defineEmits<{ open: [] }>()
</script>

<style scoped>
.account-cell {
  align-items: center;
  color: var(--lm-primary-deep);
  display: inline-flex;
  gap: 6px;
  max-width: 100%;
  min-width: 0;
  text-decoration: none;
}

button.account-cell {
  background: none;
  border: 0;
  cursor: pointer;
  font: inherit;
  padding: 0;
  text-align: left;
}

.account-cell:hover .account-cell__text > span {
  text-decoration: underline;
}

.account-cell--static {
  cursor: default;
}

.account-cell--static:hover .account-cell__text > span {
  text-decoration: none;
}

.account-cell__text {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.account-cell__text > span {
  font-weight: 600;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.account-cell__text small {
  color: var(--lm-muted);
  font-size: 11.5px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
