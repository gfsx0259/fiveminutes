<template>
  <div class="user-page">
    <div class="page-head">
      <div>
        <p class="user-page__back">
          <RouterLink to="/users">← Users</RouterLink>
        </p>
        <h1>{{ user?.email || 'User' }}</h1>
        <p v-if="user">Partner / affiliate card. Conversion rates by segment will land here.</p>
        <p v-else-if="!loading && !error">This user was not found in the organization.</p>
      </div>
    </div>

    <v-alert v-if="error" type="error" variant="tonal" class="mb-4" closable @click:close="error = ''">
      {{ error }}
    </v-alert>

    <UiTableCard v-if="user" title="Profile">
      <dl class="user-page__meta">
        <div>
          <dt>Email</dt>
          <dd>{{ user.email }}</dd>
        </div>
        <div>
          <dt>Role</dt>
          <dd>{{ user.role }}</dd>
        </div>
      </dl>
    </UiTableCard>

    <UiTableCard v-if="user" class="user-page__cr" title="Conversion">
      <p class="user-page__hint">
        Segment CR (buyer / partner) will show here next.
      </p>
    </UiTableCard>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { api } from '@/api'
import UiTableCard from '@/components/ui/UiTableCard.vue'

interface OrgUser {
  id: string
  email: string
  role: string
}

const route = useRoute()
const userId = computed(() => String(route.params.id || ''))
const items = ref<OrgUser[]>([])
const loading = ref(false)
const error = ref('')

const user = computed(() => items.value.find((item) => item.id === userId.value) ?? null)

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const response = await api('/users')
    const body = await response.json() as { error?: string; items?: OrgUser[] }
    if (!response.ok) {
      error.value = body.error ?? 'Could not load users'
      return
    }
    items.value = body.items ?? []
  } catch {
    error.value = 'Could not load users'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void load()
})

watch(userId, () => {
  if (items.value.length === 0) {
    void load()
  }
})
</script>

<style scoped>
.user-page__back {
  margin: 0 0 6px;
}

.user-page__back a {
  color: var(--lm-muted);
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
}

.user-page__back a:hover {
  color: #3512bc;
}

.user-page__meta {
  display: grid;
  gap: 16px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  margin: 0;
}

.user-page__meta dt {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 600;
  margin: 0 0 4px;
}

.user-page__meta dd {
  color: #101024;
  font-size: 14px;
  font-weight: 650;
  margin: 0;
}

.user-page__cr {
  margin-top: 16px;
}

.user-page__hint {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}
</style>
