<template>
  <div class="users-page">
    <div class="page-head">
      <div>
        <h1>Users</h1>
        <p>Organization members. Sign in as a partner or an affiliate to see their cabinet.</p>
      </div>
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-4" closable @click:close="error = ''">
      {{ error }}
    </v-alert>

    <UiTableCard title="Users">
      <template #actions>
        <UiButton variant="outline" icon="mdi-download" :disabled="items.length === 0" @click="exportCsv">
          Export
        </UiButton>
      </template>
      <UiDataTable
        :headers="headers"
        :items="items"
        :loading="loading"
        item-value="id"
        hover
        fixed-header
        height="calc(100vh - 280px)"
      >
        <template #item.role="{ item }">
          <span>{{ roleName(item.role) }}</span>
        </template>
        <template #item.actions="{ item }">
          <UiButton
            v-if="item.role === 'partner' || item.role === 'buyer'"
            variant="outline"
            size="small"
            icon="mdi-account-group-outline"
            class="mr-2"
            @click="teamOf = item"
          >
            Team
          </UiButton>
          <UiButton
            v-if="item.role !== 'admin'"
            variant="outline"
            size="small"
            :disabled="impersonatingId === item.id"
            @click="signInAs(item)"
          >
            Sign in as
          </UiButton>
          <span v-else class="text-medium-emphasis">—</span>
        </template>
      </UiDataTable>
    </UiTableCard>

    <PartnerTeamDialog
      v-if="teamOf"
      :model-value="Boolean(teamOf)"
      :partner="teamOf"
      @update:model-value="(open: boolean) => { if (!open) teamOf = null }"
    />
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '@/api'
import PartnerTeamDialog from '@/components/PartnerTeamDialog.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { roleName } from '@/roles'
import { useSessionStore } from '@/stores/session'
import { exportTableCsv } from '@/tableCsvExport'
import { prepareTableHeaders } from '@/tableHeaders'

interface OrgUser {
  id: string
  email: string
  role: string
  company?: string
}

const session = useSessionStore()
const items = ref<OrgUser[]>([])
const loading = ref(false)
const error = ref('')
const impersonatingId = ref<string | null>(null)
const teamOf = ref<OrgUser | null>(null)

const headers = prepareTableHeaders(
  [
    { title: 'Email', key: 'email' },
    { title: 'Company', key: 'company' },
    { title: 'Role', key: 'role' },
    { title: '', key: 'actions', sortable: false, align: 'end' as const },
  ],
  { email: 220, company: 200, role: 120, actions: 230 },
)

function exportCsv(): void {
  exportTableCsv('users.csv', headers, items.value, (key, item) => (key === 'role' ? roleName(item.role) : String(item[key as keyof OrgUser] ?? '')))
}

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const response = await api('/users')
    const data = await response.json() as { items?: OrgUser[]; error?: string }
    if (!response.ok) {
      throw new Error(data.error ?? `Request failed: ${response.status}`)
    }
    items.value = data.items ?? []
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to load users'
  } finally {
    loading.value = false
  }
}

async function signInAs(item: OrgUser): Promise<void> {
  impersonatingId.value = item.id
  error.value = ''
  try {
    await session.startImpersonation(item.id, item.role)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to sign in as user'
    impersonatingId.value = null
  }
}

onMounted(() => {
  void load()
})
</script>

<style scoped>
.users-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}


</style>