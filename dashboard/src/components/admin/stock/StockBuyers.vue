<template>
  <UiCard title="Who could buy the leads leaving soon" subtitle="Active partners that take the same country and vertical, with how long their balance lasts." class="stock-buyers">
    <ul class="stock-buyers__groups">
      <li v-for="group in visible" :key="group.key" class="stock-buyers__group">
        <header>
          <span class="stock-buyers__lot">
            <CountryFlag :code="group.country" :size="14" />
            <b>{{ group.country }} · {{ group.vertical }}</b>
            <ModelTag :model="group.model.toLowerCase()" />
          </span>
          <small>{{ countText(group.leads, 'lead', 'leads') }} leaving · {{ dollars(group.valueCents / 100) }}</small>
        </header>
        <ul v-if="group.buyers.length" class="stock-buyers__list">
          <li v-for="buyer in shownBuyers(group)" :key="buyer.account.id" :class="{ 'stock-buyers__buyer--tight': buyer.tight }" class="stock-buyers__buyer">
            <AccountLink :id="buyer.account.id" class="stock-buyers__name" />
            <span class="stock-buyers__money">{{ dollars(buyer.balanceCents / 100) }}</span>
            <span class="stock-buyers__runway">{{ buyer.balanceCents <= 0 ? 'no balance' : `lasts ${runwayText(buyer.runway)}` }}</span>
          </li>
          <li v-if="group.buyers.length > BUYERS_SHOWN" class="stock-buyers__rest">
            <button type="button" @click="toggle(group.key)">{{ opened.has(group.key) ? 'Show fewer' : `${group.buyers.length - BUYERS_SHOWN} more partners` }}</button>
          </li>
        </ul>
        <p v-else class="stock-buyers__none">
          No active partner takes {{ countryName(group.country) }} {{ group.vertical }}.
          <RouterLink :to="{ path: '/companies', query: { type: 'partner' } }">Find partners</RouterLink>
        </p>
      </li>
    </ul>
    <button v-if="groups.length > GROUPS_SHOWN" type="button" class="stock-buyers__more" @click="all = !all">
      {{ all ? 'Show fewer lots' : `Show all ${groups.length} lots` }}
      <v-icon :icon="all ? 'mdi-chevron-up' : 'mdi-chevron-down'" size="16" />
    </button>
  </UiCard>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AccountLink from '@/components/admin/AccountLink.vue'
import CountryFlag from '@/components/CountryFlag.vue'
import ModelTag from '@/components/ModelTag.vue'
import UiCard from '@/components/ui/UiCard.vue'
import { countryName } from '@/countries'
import { dollars } from '@/money'
import { countText, runwayText, type LeavingGroup } from './stockView'

const GROUPS_SHOWN = 3
const BUYERS_SHOWN = 3

const props = defineProps<{
  groups: LeavingGroup[]
}>()

const all = ref(false)
const opened = reactive(new Set<string>())

const visible = computed(() => (all.value ? props.groups : props.groups.slice(0, GROUPS_SHOWN)))

function shownBuyers(group: LeavingGroup): LeavingGroup['buyers'] {
  return opened.has(group.key) ? group.buyers : group.buyers.slice(0, BUYERS_SHOWN)
}

function toggle(key: string): void {
  if (opened.has(key)) opened.delete(key)
  else opened.add(key)
}
</script>

<style scoped>
.stock-buyers__groups,
.stock-buyers__list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.stock-buyers__group + .stock-buyers__group {
  border-top: 1px solid var(--lm-lavender);
  margin-top: 12px;
  padding-top: 12px;
}

.stock-buyers__group header {
  align-items: baseline;
  display: flex;
  flex-wrap: wrap;
  gap: 2px 12px;
  justify-content: space-between;
}

.stock-buyers__lot {
  align-items: center;
  display: inline-flex;
  font-size: 14px;
  gap: 6px;
}

.stock-buyers__group header small {
  color: var(--stock-expired);
  font-size: 12.5px;
  font-weight: 600;
}

.stock-buyers__buyer {
  font-size: 14px;
  align-items: center;
  display: grid;
  gap: 2px 12px;
  grid-template-columns: minmax(0, 1fr) auto minmax(96px, auto);
  padding: 6px 0;
}

.stock-buyers__money {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  text-align: right;
}

.stock-buyers__runway {
  color: var(--lm-muted);
  font-size: 12.5px;
  text-align: right;
}

.stock-buyers__buyer--tight .stock-buyers__runway {
  color: #b82732;
  font-weight: 600;
}

.stock-buyers__rest button,
.stock-buyers__more {
  background: none;
  border: 0;
  color: var(--lm-primary-deep);
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  padding: 4px 0;
}

.stock-buyers__more {
  align-items: center;
  display: inline-flex;
  gap: 4px;
  margin-top: 10px;
}

.stock-buyers__none {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 8px 0 0;
}

.stock-buyers__none a {
  color: var(--lm-primary-deep);
  font-weight: 600;
}

@media (max-width: 600px) {
  .stock-buyers__buyer {
    grid-template-columns: minmax(0, 1fr) auto;
  }

  .stock-buyers__runway {
    grid-column: 1 / -1;
    text-align: left;
  }
}
</style>
