<template>
  <div class="managers">
    <div class="page-head managers__head">
      <div>
        <h1>Managers</h1>
        <p>Who works on what: every manager has roles by function.</p>
      </div>
      <UiButton icon="mdi-account-plus-outline" @click="adding = true">Add manager</UiButton>
    </div>
    <AdminPreviewBanner />

    <StatGrid :count="4" :min="mobile ? 150 : 0" class="managers__figures">
      <StatCard icon="mdi-account-group-outline" label="Managers" :value="String(managers.length)" :note="`${withRole('accounts')} on accounts`" />
      <StatCard icon="mdi-domain" label="Companies covered" :value="`${covered}/${demo.world.accounts.length}`" :note="uncovered ? `${uncovered} without a manager` : 'every company has one'" :tone="uncovered ? 'warning' : 'success'" />
      <StatCard icon="mdi-timer-sand" label="Work waiting" :value="String(waiting)" note="approvals and checks" tone="warning" to="/approvals" />
      <StatCard icon="mdi-account-alert-outline" label="Stalled companies" :value="String(stalled)" note="to win back" :tone="stalled ? 'danger' : 'success'" to="/pipeline" />
    </StatGrid>

    <section class="managers__roles" aria-label="Roles">
      <div v-for="role in ROLES" :key="role.value" class="managers__role">
        <span class="managers__role-icon"><v-icon :icon="role.icon" size="18" /></span>
        <div>
          <strong>{{ role.title }} <small>{{ withRole(role.value) }}</small></strong>
          <p>{{ role.text }}</p>
        </div>
      </div>
    </section>

    <div v-if="managers.length" class="managers__grid">
      <ManagerCard v-for="manager in managers" :key="manager.email" :manager="manager" :now="now" @toggle="toggleRole" />
    </div>
    <UiEmpty v-else icon="mdi-account-group-outline" title="No managers yet" text="Add the first manager and give them a role.">
      <UiButton icon="mdi-account-plus-outline" @click="adding = true">Add manager</UiButton>
    </UiEmpty>

    <AddManagerDialog :open="adding" :taken="managers.map((item) => item.email)" @close="adding = false" @submit="add" />
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import type { DemoManager, ManagerRole } from '@/adminDemo'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import AddManagerDialog from '@/components/admin/managers/AddManagerDialog.vue'
import ManagerCard from '@/components/admin/managers/ManagerCard.vue'
import { ROLES, roleInfo, stalledOf, workOf } from '@/components/admin/managers/managersModel'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { showToast } from '@/composables/useToast'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useViewport } from '@/viewport'

const demo = useAdminDemoStore()
const { mobile } = useViewport()
const now = Date.now()
const adding = ref(false)

const managers = computed(() => demo.world.managers)
const covered = computed(() => demo.world.accounts.filter((account) => managers.value.some((manager) => manager.email === account.manager)).length)
const uncovered = computed(() => demo.world.accounts.length - covered.value)
const waiting = computed(() => {
  const seen = new Set<string>()
  let total = 0
  for (const manager of managers.value) {
    for (const item of workOf(demo.world, manager, now)) {
      if (item.key === 'wallets' || item.key === 'risky' || item.key === 'checks') {
        if (seen.has(item.key)) continue
        seen.add(item.key)
      }
      if (item.key !== 'stalled' && item.key !== 'kyc') total += item.count
    }
  }
  return total
})
const stalled = computed(() => managers.value.reduce((sum, manager) => sum + stalledOf(demo.world, manager).length, 0))

function withRole(role: ManagerRole): number {
  return managers.value.filter((manager) => manager.roles.includes(role)).length
}

function toggleRole(manager: DemoManager, role: ManagerRole): void {
  const had = manager.roles.includes(role)
  const before = manager.roles.map((item) => roleInfo(item).title).join(', ') || 'none'
  manager.roles = had ? manager.roles.filter((item) => item !== role) : [...manager.roles, role]
  const after = manager.roles.map((item) => roleInfo(item).title).join(', ') || 'none'
  demo.log('settings', `${had ? 'Removed' : 'Gave'} the ${roleInfo(role).title} role ${had ? 'from' : 'to'} ${manager.name}`, { kind: 'setting', id: manager.email, label: manager.name, path: '/managers' }, [
    { field: 'Roles', from: before, to: after },
  ])
  showToast(`${manager.name}: ${after}`)
}

function add(name: string, email: string, roles: ManagerRole[]): void {
  demo.world.managers.push({ name, email, roles })
  demo.log('settings', `Added manager ${name} (${roles.map((item) => roleInfo(item).title).join(', ')})`, { kind: 'setting', id: email, label: name, path: '/managers' })
  adding.value = false
  showToast(`${name} added`)
}
</script>

<style scoped>
.managers__head {
  flex-wrap: wrap;
}

.managers__figures {
  margin-bottom: 16px;
}

.managers__roles {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  margin-bottom: 18px;
}

.managers__role {
  align-items: flex-start;
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 14px;
  display: flex;
  gap: 12px;
  padding: 12px 14px;
}

.managers__role-icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 10px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: none;
  height: 34px;
  justify-content: center;
  width: 34px;
}

.managers__role strong {
  font-size: 14px;
}

.managers__role small {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
}

.managers__role p {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.4;
  margin: 2px 0 0;
}

.managers__grid {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
}

@media (max-width: 420px) {
  .managers__grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
