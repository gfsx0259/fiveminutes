<template>
  <p v-if="people.length === 0" class="responsible responsible--none">
    <v-icon icon="mdi-alert-outline" size="16" />
    <span>
      Nobody has the {{ rolesText(DECIDERS[kind]) }} role, so this will wait.
      <RouterLink to="/managers">Choose who decides</RouterLink>
    </span>
  </p>
  <p v-else class="responsible">
    <span class="responsible__label">Decides</span>
    <span v-for="person in shown" :key="person.email" class="responsible__person" :class="{ 'responsible__person--own': person.email === ownerEmail }" :title="`${person.name} · ${person.roles.map((role) => roleInfo(role).title).join(', ')}`">
      <i aria-hidden="true">{{ initials(person.name) }}</i>{{ person.name }}<small v-if="person.email === ownerEmail">their manager</small>
    </span>
    <RouterLink v-if="people.length > shown.length" to="/managers" class="responsible__more">+{{ people.length - shown.length }} more</RouterLink>
  </p>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { initials } from '@/components/admin/managers/managersModel'
import { DECIDERS, responsibles, roleInfo, rolesText, type ApprovalKind } from '@/components/admin/managers/roleModel'
import { useAdminDemoStore } from '@/stores/adminDemo'

const props = withDefaults(defineProps<{
  kind: ApprovalKind
  ownerEmail?: string
}>(), {
  ownerEmail: '',
})

const demo = useAdminDemoStore()
const people = computed(() => responsibles(demo.world, props.kind, props.ownerEmail))
const shown = computed(() => people.value.slice(0, 3))
</script>

<style scoped>
.responsible {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12.5px;
  gap: 6px 8px;
  margin: 0;
}

.responsible__label {
  font-weight: 600;
}

.responsible__person {
  align-items: center;
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-foreground);
  display: inline-flex;
  gap: 6px;
  height: 26px;
  padding: 0 10px 0 3px;
}

.responsible__person i {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 50%;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-size: 10px;
  font-style: normal;
  font-weight: 700;
  height: 20px;
  justify-content: center;
  width: 20px;
}

.responsible__person small {
  color: var(--lm-primary-deep);
  font-size: 11px;
  font-weight: 600;
}

.responsible__person--own {
  border-color: var(--lm-primary);
}

.responsible a {
  color: var(--lm-primary);
  font-weight: 600;
  text-decoration: none;
}

.responsible a:hover {
  text-decoration: underline;
}

.responsible--none {
  align-items: flex-start;
  background: var(--yellow-soft);
  border-radius: 10px;
  color: var(--yellow-strong);
  padding: 8px 12px;
}

.responsible--none .v-icon {
  flex: none;
  margin-top: 1px;
}

.responsible--none a {
  color: var(--yellow-strong);
  margin-left: 4px;
  text-decoration: underline;
}
</style>
