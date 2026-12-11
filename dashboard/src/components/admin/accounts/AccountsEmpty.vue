<template>
  <UiEmpty
    v-if="filtered"
    icon="mdi-filter-variant-remove"
    :title="`No ${ROLE_COPY[role].title.toLowerCase()} match`"
    text="Nothing fits these filters and this search. Clear them to see every account."
    compact
    plain
  >
    <UiButton variant="outline" icon="mdi-refresh" @click="emit('reset')">Reset filters</UiButton>
  </UiEmpty>
  <UiEmpty
    v-else
    :icon="ROLE_COPY[role].icon"
    :title="`No ${ROLE_COPY[role].title.toLowerCase()} yet`"
    :text="role === 'partner' ? 'Add a broker: they top up, open orders and get leads in their CRM.' : role === 'buyer' ? 'Add an affiliate: they send leads by API key and earn for each one.' : 'Add the first company. The team creates the owner account, the owner invites their own staff.'"
    compact
    plain
  >
    <UiButton icon="mdi-domain-plus" @click="emit('invite')">{{ ROLE_COPY[role].invite }}</UiButton>
  </UiEmpty>
</template>

<script setup lang="ts">
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { ROLE_COPY, type ListType } from '@/components/admin/accounts/accountFacts'

defineProps<{
  role: ListType
  filtered: boolean
}>()

const emit = defineEmits<{
  reset: []
  invite: []
}>()
</script>
