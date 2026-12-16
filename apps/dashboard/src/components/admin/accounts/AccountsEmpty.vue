<template>
  <TableFilterEmpty
    :noun="ROLE_COPY[role].title.toLowerCase()"
    unit="account"
    :filtered="filtered"
    :empty-icon="ROLE_COPY[role].icon"
    :empty-text="role === 'partner'
      ? 'Add a broker: they top up, open orders and get leads in their CRM.'
      : role === 'buyer'
        ? 'Add an affiliate: they send leads by API key and earn for each one.'
        : 'Add the first company. The team creates the owner account, the owner invites their own staff.'"
    filter-text="Nothing fits these filters and this search. Clear them to see every account."
    @reset="emit('reset')"
  >
    <UiButton icon="mdi-domain-plus" @click="emit('invite')">{{ ROLE_COPY[role].invite }}</UiButton>
  </TableFilterEmpty>
</template>

<script setup lang="ts">
import TableFilterEmpty from '@/components/ui/TableFilterEmpty.vue'
import UiButton from '@/components/ui/UiButton.vue'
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
