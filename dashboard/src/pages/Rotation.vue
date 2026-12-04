<template>
  <div>
    <div class="page-head">
      <div>
        <h1>Rotation</h1>
        <p>Presets and their active orders. Each preset keeps its own pool.</p>
      </div>
    </div>

    <p v-if="!isAdmin" class="rotation__hint">Rotation is an admin page.</p>

    <section v-if="isAdmin" class="ui-filter-panel rotation__panel">
      <h2 class="rotation__title">Presets and active orders</h2>
      <p v-if="loading" class="rotation__hint">Loading…</p>
      <p v-else-if="error" class="rotation__error">{{ error }}</p>
      <p v-else-if="nodes.length === 0" class="rotation__hint">No presets yet.</p>
      <RotationBranch v-else :nodes="nodes" :axes="axes" />
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from '@/api'
import RotationBranch from '@/components/RotationBranch.vue'
import { type RotationNode } from '@/rotation'
import { useSessionStore } from '@/stores/session'

const session = useSessionStore()
const isAdmin = computed(() => session.payload?.user?.role === 'admin')

const axes = ref<string[]>(['vertical', 'country', 'payment_model'])
const nodes = ref<RotationNode[]>([])
const loading = ref(true)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const response = await api('/organization/rotation')
    const body = await response.json() as { error?: string; axes?: string[]; nodes?: RotationNode[] }
    if (!response.ok) {
      error.value = body.error ?? 'Could not load the rotation'
      return
    }
    if (body.axes?.length) {
      axes.value = body.axes.slice()
    }
    nodes.value = body.nodes ?? []
  } catch {
    error.value = 'Could not load the rotation'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  if (isAdmin.value) {
    void load()
  } else {
    loading.value = false
  }
})
</script>

<style scoped>
.rotation__panel {
  margin-bottom: 16px;
}

.rotation__title {
  color: #101024;
  font-size: var(--lm-font-section);
  font-weight: 700;
  letter-spacing: -0.5px;
  margin: 0 0 8px;
}

.rotation__hint {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0 0 16px;
}

.rotation__error {
  color: rgb(var(--v-theme-error));
  font-size: 13px;
  margin: 0 0 16px;
}
</style>
