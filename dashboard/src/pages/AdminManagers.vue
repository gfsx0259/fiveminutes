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
      <StatCard icon="mdi-account-alert-outline" label="Stuck companies" :value="String(stuck)" note="over the stage limit" :tone="stuck ? 'danger' : 'success'" to="/pipeline?stuck=1" />
    </StatGrid>

    <RoleCoverage />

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
import { pendingApprovals, type DemoManager, type ManagerRole } from '@/adminDemo'
import AdminPreviewBanner from '@/components/admin/AdminPreviewBanner.vue'
import AddManagerDialog from '@/components/admin/managers/AddManagerDialog.vue'
import ManagerCard from '@/components/admin/managers/ManagerCard.vue'
import { impactOf, stuckOf } from '@/components/admin/managers/managersModel'
import RoleCoverage from '@/components/admin/managers/RoleCoverage.vue'
import { lastHolder, roleInfo } from '@/components/admin/managers/roleModel'
import StatCard from '@/components/ui/StatCard.vue'
import StatGrid from '@/components/ui/StatGrid.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import { confirmAction } from '@/composables/useConfirm'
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
const waiting = computed(() => pendingApprovals(demo.world).total)
const stuck = computed(() => managers.value.reduce((sum, manager) => sum + stuckOf(demo.world, manager, now).length, 0))

function withRole(role: ManagerRole): number {
  return managers.value.filter((manager) => manager.roles.includes(role)).length
}

async function toggleRole(manager: DemoManager, role: ManagerRole): Promise<void> {
  const had = manager.roles.includes(role)
  const info = roleInfo(role)
  if (had && lastHolder(demo.world, manager, role)) {
    const impact = impactOf(demo.world, role).text
    const ok = await confirmAction({
      title: `Remove the last ${info.title} holder?`,
      text: `${manager.name} is the only one with the ${info.title} role. After this nobody has it: ${impact}. You can give the role to someone else at any time.`,
      confirmLabel: 'Remove the role',
      danger: true,
    })
    if (!ok) return
  }
  const before = manager.roles.map((item) => roleInfo(item).title).join(', ') || 'none'
  manager.roles = had ? manager.roles.filter((item) => item !== role) : [...manager.roles, role]
  const after = manager.roles.map((item) => roleInfo(item).title).join(', ') || 'none'
  demo.log('settings', `${had ? 'Removed' : 'Gave'} the ${info.title} role ${had ? 'from' : 'to'} ${manager.name}`, { kind: 'setting', id: manager.email, label: manager.name, path: '/managers' }, [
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
