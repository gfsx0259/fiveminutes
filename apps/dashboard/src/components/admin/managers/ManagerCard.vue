<template>
  <article class="manager-card">
    <header class="manager-card__head">
      <span class="manager-card__avatar" :class="{ 'manager-card__avatar--online': manager.online }" :title="manager.online ? 'Online' : 'Offline'">{{ initials(manager.name) }}</span>
      <div class="manager-card__who">
        <strong>{{ manager.name }}</strong>
        <small>{{ manager.email }}</small>
      </div>
      <span v-if="manager.status === 'invited'" class="manager-card__state">Invited</span>
      <UiIconButton v-if="manager.email !== me" icon="mdi-account-remove-outline" :label="manager.status === 'invited' ? 'Cancel invitation' : 'Remove manager'" @click="emit('remove', manager)" />
    </header>

    <RoleChips :model-value="manager.roles" @toggle="emit('toggle', manager, $event)" />
    <p v-if="manager.roles.length === 0" class="manager-card__warn"><v-icon icon="mdi-alert-outline" size="15" />No roles: this person gets no work.</p>

    <UiLabeledField v-if="manager.status !== 'invited'" label="Head: also sees their tasks">
      <UiSelect :model-value="manager.headId" :items="heads" placeholder="Admins with every role" empty-label="Admins with every role" clearable @update:model-value="emit('head', manager, $event ?? '')" />
    </UiLabeledField>

    <section class="manager-card__block">
      <h3>
        Companies <b>{{ mine.length }}</b>
        <RouterLink v-if="mine.length" :to="`/companies?manager=${encodeURIComponent(manager.email)}`">Open list</RouterLink>
      </h3>
      <p v-if="mine.length === 0" class="manager-card__none">No companies assigned.</p>
      <ul v-else class="manager-card__companies">
        <li v-for="account in mine.slice(0, 4)" :key="account.id"><AccountLink :id="account.id" /></li>
        <li v-if="mine.length > 4" class="manager-card__more"><RouterLink :to="`/companies?manager=${encodeURIComponent(manager.email)}`">+{{ mine.length - 4 }} more</RouterLink></li>
      </ul>
    </section>

    <section class="manager-card__block">
      <h3>Waiting for them</h3>
      <p v-if="work.length === 0" class="manager-card__none"><v-icon icon="mdi-check-all" size="15" />Nothing waiting.</p>
      <ul v-else class="manager-card__work">
        <li v-for="item in work" :key="item.key">
          <RouterLink :to="item.to"><b>{{ item.count }}</b> {{ item.text }}</RouterLink>
        </li>
      </ul>
    </section>

    <footer class="manager-card__last">
      <v-icon icon="mdi-history" size="15" />
      <span v-if="last" :title="last.text">Last action {{ agoText(last.at, now) }}: {{ last.text }}</span>
      <span v-else>No actions yet</span>
    </footer>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import type { DeskManager, ManagerRole } from '@/desk'
import AccountLink from '@/components/admin/AccountLink.vue'
import RoleChips from '@/components/admin/managers/RoleChips.vue'
import { agoText, assignedTo, initials, lastActionOf, workOf } from '@/components/admin/managers/managersModel'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import { useDeskStore } from '@/stores/desk'
import { useSessionStore } from '@/stores/session'

const props = defineProps<{
  manager: DeskManager
  now: number
}>()

const emit = defineEmits<{
  toggle: [manager: DeskManager, role: ManagerRole]
  remove: [manager: DeskManager]
  head: [manager: DeskManager, headId: string]
}>()

const desk = useDeskStore()
const session = useSessionStore()
const me = computed(() => session.payload?.user?.email ?? '')
const mine = computed(() => assignedTo(desk.world, props.manager))
const work = computed(() => workOf(desk.world, props.manager, props.now))
const heads = computed(() => desk.world.managers
  .filter((item) => item.status !== 'invited' && item.id !== props.manager.id)
  .map((item) => ({ title: item.name, value: item.id })))
const last = computed(() => lastActionOf(desk.world, props.manager))
</script>

<style scoped>
.manager-card {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-width: 0;
  padding: 18px 20px;
}

.manager-card__head {
  align-items: center;
  display: flex;
  gap: 12px;
}

.manager-card__avatar {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 50%;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: none;
  font-size: 14px;
  font-weight: 700;
  height: 42px;
  justify-content: center;
  width: 42px;
}

.manager-card__avatar--online {
  box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--success-strong);
}

.manager-card__state {
  background: var(--yellow-soft);
  border-radius: 999px;
  color: var(--yellow-strong);
  font-size: 12px;
  font-weight: 600;
  margin-left: auto;
  padding: 3px 10px;
}

.manager-card__who {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.manager-card__who strong {
  font-size: 16px;
}

.manager-card__who small {
  color: var(--lm-muted);
  font-size: 12.5px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.manager-card__warn,
.manager-card__none {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 13px;
  gap: 6px;
  margin: 0;
}

.manager-card__warn {
  color: var(--yellow-strong);
  margin-top: -6px;
}

.manager-card__block {
  border-top: 1px solid var(--lm-lavender);
  padding-top: 12px;
}

.manager-card__block h3 {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.02em;
  margin: 0 0 6px;
  text-transform: uppercase;
}

.manager-card__block h3 b {
  color: var(--lm-foreground);
}

.manager-card__block h3 a {
  color: var(--lm-primary);
  float: right;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0;
  text-decoration: none;
  text-transform: none;
}

.manager-card__more a {
  color: var(--lm-muted);
  text-decoration: none;
}

.manager-card__companies,
.manager-card__work {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 14px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.manager-card__companies li {
  font-size: 13.5px;
  max-width: 100%;
}

.manager-card__more {
  color: var(--lm-muted);
}

.manager-card__work {
  flex-direction: column;
  gap: 4px;
}

.manager-card__work a {
  color: var(--lm-foreground);
  font-size: 13.5px;
  text-decoration: none;
}

.manager-card__work a:hover {
  color: var(--lm-primary);
}

.manager-card__work b {
  color: var(--yellow-strong);
}

.manager-card__last {
  align-items: flex-start;
  color: var(--lm-muted);
  display: flex;
  font-size: 12.5px;
  gap: 6px;
  margin-top: auto;
}

.manager-card__last .v-icon {
  flex: none;
  margin-top: 1px;
}

.manager-card__last span {
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  overflow: hidden;
}
</style>
