<template>
  <div class="lots">
    <UiRowList v-if="mobile" :items="rows" item-key="id">
      <template #row="{ item }">
        <span class="lots-phone__main">
          <strong>
            <CountryFlag :code="item.stats.lot.country" :size="14" />
            {{ lotTitle(item.stats.lot) }}
            <span v-if="!item.stats.lot.onSale" class="lots-off">Hidden</span>
          </strong>
          <small>{{ supplierName(item.stats.lot.buyerId) }} · {{ countText(item.count, 'lead', 'leads') }} · {{ dollars(item.value / 100) }}</small>
          <ZoneBar :slices="item.stats.slices" prices />
          <small class="lots-phone__prices">
            <template v-if="shelfPills(item.stats.slices).length">
              <span v-for="pill in shelfPills(item.stats.slices)" :key="pill.segment.id"><i :style="{ background: pill.segment.color }" />{{ pill.count }} × {{ dollars(pill.priceCents / 100) }}</span>
            </template>
            <span v-else>Day orders only for now</span>
            <span v-if="item.leaving" class="lots-leaving">{{ item.leaving }} leaving soon</span>
          </small>
        </span>
        <UiActionMenu :items="menuOf(item.stats)" @select="onMenu($event, item.stats)">
          <template #activator="{ menuProps }">
            <UiIconButton v-bind="menuProps" icon="mdi-dots-vertical" :label="`Actions for ${lotTitle(item.stats.lot)}`" />
          </template>
        </UiActionMenu>
      </template>
      <template #empty>
        <slot name="empty" />
      </template>
    </UiRowList>

    <UiDataTable
      v-else
      v-model="selectedModel"
      v-model:sort-by="sortBy"
      class="lots__grid"
      :headers="headers"
      :items="rows"
      :items-per-page="-1"
      :cell-copy="false"
      :row-props="rowProps"
      item-value="id"
      show-select
      hover
    >
      <template #item.lot="{ item }">
        <span class="lot-cell">
          <b>
            <CountryFlag :code="item.stats.lot.country" :size="14" />
            <span>{{ item.stats.lot.country }} · {{ item.stats.lot.vertical }}</span>
          </b>
          <small><ModelTag :model="item.stats.lot.model.toLowerCase()" /> Base {{ dollars(item.stats.lot.basePriceCents / 100) }}</small>
        </span>
      </template>
      <template #item.supplier="{ item }">
        <RouterLink
          v-if="item.stats.lot.buyerId"
          class="lot-supplier"
          :to="supplierPath(item.stats.lot.buyerId)"
          :title="supplierName(item.stats.lot.buyerId)"
        >{{ supplierName(item.stats.lot.buyerId) }}</RouterLink>
        <span v-else class="lot-supplier lot-muted">—</span>
      </template>
      <template #item.count="{ item }">
        <span class="lot-num">
          <b>{{ item.count.toLocaleString('en-US') }}</b>
          <small v-if="item.leaving" class="lots-leaving">{{ item.leaving }} leaving</small>
        </span>
      </template>
      <template #item.shelf="{ item }">
        <span class="lot-shelf">
          <ZoneBar :slices="item.stats.slices" prices />
          <span v-if="shelfPills(item.stats.slices).length" class="lot-pills">
            <span
              v-for="pill in shelfPills(item.stats.slices)"
              :key="pill.segment.id"
              class="lot-pill"
              :title="`${countText(pill.count, 'lead', 'leads')} at ${dollars(pill.priceCents / 100)} each, ${pill.segment.discountPercent}% off`"
            >
              <i :style="{ background: pill.segment.color }" />{{ pill.count }} <b>{{ dollars(pill.priceCents / 100) }}</b>
            </span>
          </span>
          <span v-else class="lot-muted">Day orders only for now</span>
        </span>
      </template>
      <template #item.sold="{ item }">
        <span class="lot-sold">{{ item.stats.lot.soldFromStock.toLocaleString('en-US') }}</span>
      </template>
      <template #item.value="{ item }">
        <span class="lot-num">
          <b :class="{ 'lot-muted': !item.stats.lot.onSale }">{{ dollars(item.value / 100) }}</b>
          <span v-if="!item.stats.lot.onSale" class="lots-off">Hidden</span>
        </span>
      </template>
      <template #item.actions="{ item }">
        <div class="ui-table-cell-actions" @click.stop>
          <v-btn
            :icon="item.stats.lot.onSale ? 'mdi-eye-off-outline' : 'mdi-storefront-outline'"
            variant="text"
            size="small"
            :title="item.stats.lot.onSale ? 'Hide from partners' : 'Show to partners'"
            :aria-label="`${item.stats.lot.onSale ? 'Hide' : 'Show'} ${lotTitle(item.stats.lot)}`"
            @click="emit('sale', [item.stats], !item.stats.lot.onSale)"
          />
          <v-btn
            icon="mdi-delete-clock-outline"
            variant="text"
            size="small"
            title="Remove old leads"
            :aria-label="`Remove old leads of ${lotTitle(item.stats.lot)}`"
            :disabled="item.count === 0"
            @click="emit('expire', [item.stats])"
          />
        </div>
      </template>
      <template #no-data>
        <slot name="empty" />
      </template>
      <template #bottom />
    </UiDataTable>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import CountryFlag from '@/components/CountryFlag.vue'
import ModelTag from '@/components/ModelTag.vue'
import UiActionMenu, { type UiActionMenuItem } from '@/components/ui/UiActionMenu.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiIconButton from '@/components/ui/UiIconButton.vue'
import UiRowList from '@/components/ui/UiRowList.vue'
import { dollars } from '@/money'
import { prepareTableHeaders } from '@/tableHeaders'
import { useCompactTableActions, useViewport } from '@/viewport'
import ZoneBar from './ZoneBar.vue'
import { countText, lotTitle, shelfPills, type LotStats } from './stockView'

interface LotRow {
  id: string
  stats: LotStats
  count: number
  leaving: number
  sold: number
  value: number
}

const props = defineProps<{
  stats: LotStats[]
  supplierNames?: Record<string, string>
}>()

const emit = defineEmits<{
  sale: [lots: LotStats[], onSale: boolean]
  expire: [lots: LotStats[]]
}>()

const selected = defineModel<string[]>('selected', { default: () => [] })

const router = useRouter()
const { mobile } = useViewport()
const narrow = useCompactTableActions()
const sortBy = ref<{ key: string, order: 'asc' | 'desc' }[]>([])

const rows = computed((): LotRow[] => props.stats.map((stats) => ({
  id: stats.lot.id,
  stats,
  count: stats.count,
  leaving: stats.leaving,
  sold: stats.lot.soldFromStock,
  value: stats.valueCents,
})))

const selectedModel = computed({
  get: () => selected.value,
  set: (value: unknown[]) => {
    selected.value = value.filter((item): item is string => typeof item === 'string')
  },
})

const headers = computed(() => prepareTableHeaders([
  { title: 'Lot', key: 'lot', sortable: false },
  { title: 'Supplier', key: 'supplier', sortable: false },
  { title: 'Leads', key: 'count', align: 'end' as const },
  { title: 'Ages and prices on the shelf', key: 'shelf', sortable: false },
  { title: 'Sold', key: 'sold', align: 'end' as const },
  { title: 'Shelf value', key: 'value', align: 'end' as const },
  { title: '', key: 'actions', sortable: false, align: 'end' as const },
].filter((header) => !narrow.value || header.key !== 'sold'), { lot: 136, supplier: 130, count: 70, shelf: 200, sold: 56, value: 92, actions: 80 }))

function rowProps({ item }: { item: LotRow }): Record<string, unknown> {
  return item.stats.lot.onSale ? {} : { class: 'lots__row--off' }
}

function supplierName(id: string): string {
  return props.supplierNames?.[id] || id || 'Unknown supplier'
}

function supplierPath(id: string): string {
  return `/companies?account=${encodeURIComponent(id)}&type=affiliate`
}

function menuOf(stats: LotStats): UiActionMenuItem[] {
  return [
    stats.lot.onSale
      ? { id: 'off', title: 'Hide from partners', icon: 'mdi-eye-off-outline' }
      : { id: 'on', title: 'Show to partners', icon: 'mdi-storefront-outline' },
    { id: 'expire', title: 'Remove old leads', icon: 'mdi-delete-clock-outline', disabled: stats.count === 0 },
    { id: 'supplier', title: 'Open supplier', icon: 'mdi-open-in-new', disabled: !stats.lot.buyerId },
  ]
}

function onMenu(id: string, stats: LotStats): void {
  if (id === 'off' || id === 'on') emit('sale', [stats], id === 'on')
  else if (id === 'expire') emit('expire', [stats])
  else if (id === 'supplier' && stats.lot.buyerId) void router.push(supplierPath(stats.lot.buyerId))
}
</script>

<style scoped>
.lots {
  min-width: 0;
}

.lots :deep(.v-selection-control) {
  --v-selection-control-size: 32px;
}

.lots :deep(.ui-data-table tbody td) {
  height: 56px !important;
}

.lots :deep(.lots__row--off td:not(.ui-col-sticky-end)) {
  background: #fbfbfe;
}

.lot-cell {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.lot-cell b {
  align-items: center;
  display: inline-flex;
  font-weight: 700;
  gap: 6px;
  white-space: nowrap;
}

.lot-cell small {
  align-items: center;
  display: inline-flex;
  gap: 6px;
}

.lot-cell small,
.lot-num small {
  color: var(--lm-muted);
  font-size: 12px;
}

.lots-off {
  background: #eeedf8;
  border-radius: 999px;
  color: #65648a;
  font-size: 11px;
  font-weight: 700;
  padding: 1px 8px;
  white-space: nowrap;
}

.lots-phone__main .lots-off {
  margin-left: 2px;
}

.lot-supplier {
  color: var(--lm-foreground);
  display: block;
  max-width: 160px;
  overflow: hidden;
  text-decoration: none;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.lot-supplier:hover {
  color: var(--lm-primary);
  text-decoration: underline;
}

.lot-num {
  align-items: flex-end;
  display: inline-flex;
  flex-direction: column;
  gap: 1px;
}

.lot-num b {
  font-variant-numeric: tabular-nums;
}

.lot-shelf {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.lot-sold {
  color: var(--lm-muted);
  font-variant-numeric: tabular-nums;
}

.lots-leaving,
.lot-num .lots-leaving {
  color: #b82732;
  font-weight: 600;
}

:deep(.lots__grid th),
:deep(.lots__grid td) {
  padding-inline: 10px !important;
}

.lot-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 2px 10px;
}

.lot-pill {
  align-items: center;
  display: inline-flex;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  gap: 4px;
  white-space: nowrap;
}

.lot-pill i,
.lots-phone__prices i {
  border-radius: 50%;
  display: inline-block;
  flex: 0 0 7px;
  height: 7px;
  width: 7px;
}

.lot-pill b {
  font-weight: 700;
}

.lot-muted {
  color: var(--lm-muted);
}

.lots-phone__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.lots-phone__main strong {
  align-items: center;
  display: flex;
  font-size: 14px;
  gap: 6px;
}

.lots-phone__main small {
  color: var(--lm-muted);
  font-size: 12px;
}

.lots-phone__prices {
  display: flex;
  flex-wrap: wrap;
  gap: 2px 10px;
}

.lots-phone__prices span {
  align-items: center;
  display: inline-flex;
  gap: 4px;
}
</style>
