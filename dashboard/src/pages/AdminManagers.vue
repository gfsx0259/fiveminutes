<template>
  <div class="managers">
    <div class="page-head managers__head">
      <div>
        <h1>Managers</h1>
        <p>Who works on what: every manager has roles by function.</p>
      </div>
      <UiButton icon="mdi-account-plus-outline" @click="adding = true">Add manager</UiButton>
    </div>

    <StatGrid :count="4" :min="mobile ? 150 : 0" class="managers__figures">
      <StatCard icon="mdi-account-group-outline" label="Managers" :value="String(managers.length)" :note="`${withRole('accounts')} on accounts`" />
      <StatCard icon="mdi-domain" label="Companies covered" :value="`${covered}/${desk.world.accounts.length}`" :note="uncovered ? `${uncovered} without a manager` : 'every company has one'" :tone="uncovered ? 'warning' : 'success'" />
      <StatCard icon="mdi-timer-sand" label="Work waiting" :value="String(waiting)" note="approvals and checks" tone="warning" to="/approvals" />
      <StatCard icon="mdi-account-alert-outline" label="Stuck companies" :value="String(stuck)" note="over the stage limit" :tone="stuck ? 'danger' : 'success'" to="/pipeline?stuck=1" />
    </StatGrid>

    <RoleCoverage />

    <div v-if="managers.length" class="managers__grid">
      <ManagerCard v-for="manager in managers" :key="manager.email" :manager="manager" :now="now" @toggle="toggleRole" @remove="remove" @head="setHead" />
    </div>
    <UiEmpty v-else icon="mdi-account-group-outline" title="No managers yet" text="Add the first manager and give them a role.">
      <UiButton icon="mdi-account-plus-outline" @click="adding = true">Add manager</UiButton>
    </UiEmpty>

    <AddManagerDialog :open="adding" :taken="managers.map((item) => item.email)" @close="adding = false" @submit="add" />
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { pendingApprovals, type DeskManager, type ManagerRole } from '@/desk'
import { attempt } from '@/components/admin/attempt'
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
import { useDeskStore } from '@/stores/desk'
import { useViewport } from '@/viewport'

const desk = useDeskStore()
const { mobile } = useViewport()
const now = Date.now()
const adding = ref(false)

const managers = computed(() => desk.world.managers)
const covered = computed(() => desk.world.accounts.filter((account) => managers.value.some((manager) => manager.email === account.manager)).length)
const uncovered = computed(() => desk.world.accounts.length - covered.value)
const waiting = computed(() => pendingApprovals(desk.world).total)
const stuck = computed(() => managers.value.reduce((sum, manager) => sum + stuckOf(desk.world, manager, now).length, 0))

function withRole(role: ManagerRole): number {
  return managers.value.filter((manager) => manager.roles.includes(role)).length
}

async function toggleRole(manager: DeskManager, role: ManagerRole): Promise<void> {
  const had = manager.roles.includes(role)
  const info = roleInfo(role)
  if (had && lastHolder(desk.world, manager, role)) {
    const impact = impactOf(desk.world, role).text
    const ok = await confirmAction({
      title: `Remove the last ${info.title} holder?`,
      text: `${manager.name} is the only one with the ${info.title} role. After this nobody has it: ${impact}. You can give the role to someone else at any time.`,
      confirmLabel: 'Remove the role',
      danger: true,
    })
    if (!ok) return
  }
  const roles = had ? manager.roles.filter((item) => item !== role) : [...manager.roles, role]
  if (!await attempt(() => desk.saveManager(manager.id, manager.name, roles), 'The roles are not changed')) return
  showToast(`${manager.name}: ${roles.map((item) => roleInfo(item).title).join(', ') || 'no roles'}`)
}

async function setHead(manager: DeskManager, headId: string): Promise<void> {
  if (!await attempt(() => desk.saveManager(manager.id, manager.name, manager.roles, headId), 'The head is not changed')) return
  const head = managers.value.find((item) => item.id === headId)
  showToast(head ? `${head.name} now sees the tasks of ${manager.name}` : `${manager.name} has no head now`)
}

async function add(name: string, email: string, roles: ManagerRole[]): Promise<void> {
  if (!await attempt(() => desk.addManager(email, name, roles), 'The manager is not added')) return
  adding.value = false
  showToast({ title: `${name} added`, lines: [`The invitation is sent to ${email}`] })
}

async function remove(manager: DeskManager): Promise<void> {
  const invited = manager.status === 'invited'
  const companies = desk.accounts.filter((account) => account.manager === manager.email).length
  const ok = await confirmAction({
    title: invited ? `Cancel the invitation of ${manager.name}?` : `Remove ${manager.name}?`,
    text: invited
      ? 'The link in the email stops working. You can invite them again.'
      : `They lose access to the admin at once. ${companies ? `${companies} ${companies === 1 ? 'company stays' : 'companies stay'} without a manager until you assign someone.` : 'They manage no companies now.'}`,
    confirmLabel: invited ? 'Cancel invitation' : 'Remove',
    danger: true,
  })
  if (!ok || !await attempt(() => desk.removeManager(manager.id), `${manager.name} is not removed`)) return
  showToast(invited ? 'Invitation cancelled' : `${manager.name} removed`)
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
