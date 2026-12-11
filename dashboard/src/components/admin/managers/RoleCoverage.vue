<template>
  <section class="coverage" aria-label="Role coverage">
    <UiBanner v-for="item in gaps" :key="item.role.value" class="coverage__gap" tone="warning" icon="mdi-account-alert-outline" :title="`Nobody has the ${item.role.title} role: ${item.impact}`">
      <RouterLink :to="item.to" class="coverage__link">See what waits</RouterLink>
    </UiBanner>
    <div class="coverage__grid">
      <div v-for="item in items" :key="item.role.value" class="coverage__role" :data-empty="item.holders.length === 0">
        <span class="coverage__icon"><v-icon :icon="item.role.icon" size="18" /></span>
        <div>
          <strong>{{ item.role.title }} <small>{{ item.holders.length }}</small></strong>
          <p v-if="item.holders.length" class="coverage__who">{{ item.holders.map((person) => person.name).join(', ') }}</p>
          <p v-else class="coverage__who coverage__who--none">Nobody yet</p>
          <p class="coverage__text">{{ item.role.text }}</p>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { coverageOf } from '@/components/admin/managers/managersModel'
import UiBanner from '@/components/ui/UiBanner.vue'
import { useAdminDemoStore } from '@/stores/adminDemo'

const demo = useAdminDemoStore()
const items = computed(() => coverageOf(demo.world))
const gaps = computed(() => items.value.filter((item) => item.holders.length === 0))
</script>

<style scoped>
.coverage {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 18px;
}

.coverage__link {
  color: inherit;
  font-size: 13px;
  font-weight: 600;
  text-decoration: underline;
  white-space: nowrap;
}

.coverage__grid {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
}

.coverage__role {
  align-items: flex-start;
  background: #fafaff;
  border: 1px solid var(--lm-lavender);
  border-radius: 14px;
  display: flex;
  gap: 12px;
  min-width: 0;
  padding: 12px 14px;
}

.coverage__role[data-empty='true'] {
  background: var(--yellow-soft);
  border-color: #f3d9a6;
}

.coverage__icon {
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

.coverage__role[data-empty='true'] .coverage__icon {
  background: #fff;
  color: var(--yellow-strong);
}

.coverage__role strong {
  font-size: 14px;
}

.coverage__role small {
  color: var(--lm-muted);
  font-size: 12px;
  font-weight: 500;
}

.coverage__who {
  font-size: 13px;
  font-weight: 600;
  margin: 2px 0 0;
  overflow-wrap: anywhere;
}

.coverage__who--none {
  color: var(--yellow-strong);
}

.coverage__text {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.4;
  margin: 2px 0 0;
}
</style>
