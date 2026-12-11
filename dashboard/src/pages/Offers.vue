<template>
  <div>
    <div class="page-head">
      <div>
        <h1>Offers</h1>
        <p>{{ isAdmin ? 'Approve an affiliate before leads are accepted. Affiliate CR is for this vertical × geo × traffic.' : 'Offer volume against a cap. Leads start after a manager approves it.' }}</p>
      </div>
      <UiButton v-if="isBuyer" variant="outline" icon="mdi-plus" @click="show">Create</UiButton>
    </div>

    <OfferFormDialog v-model="open" />

    <FormDialog
      v-model="rejectOpen"
      title="Reject this offer"
      hint="The affiliate sees this note next to the rejected offer."
      submit-label="Reject offer"
      :error="rejectError"
      :loading="acting !== ''"
      :max-width="480"
      @submit="reject"
    >
      <UiField label="Note for the affiliate">
        <UiTextarea v-model="rejectNote" :rows="3" placeholder="For example: the declared CR is too far from your real results" />
      </UiField>
    </FormDialog>

    <v-alert v-if="actionError || market.error" type="error" variant="tonal" class="mb-4">
      {{ actionError || market.error }}
    </v-alert>

    <UiTableCard title="Offers">
      <template #actions>
        <UiButton variant="outline" icon="mdi-refresh" :loading="market.loading" @click="refresh()">
          Refresh
        </UiButton>
        <UiButton variant="outline" icon="mdi-download" :disabled="market.offers.length === 0" @click="exportCsv">
          Export
        </UiButton>
      </template>
      <UiDataTable :headers="headers" :items="market.offers" :loading="market.loading" item-value="id" hover>
        <template #item.status="{ item }">
          <StatusChip :status="item.status" />
        </template>
        <template #item.vertical="{ item }">
          <span class="offer-entity">
            <v-icon :icon="verticalIcon(item.vertical)" :color="verticalColor(item.vertical)" size="18" />
            {{ verticalLabel(item.vertical) }}
          </span>
        </template>
        <template #item.trafficSource="{ item }">
          <span class="offer-entity">
            <v-icon :icon="trafficIcon(item.trafficSource)" :color="trafficColor(item.trafficSource)" size="18" />
            {{ trafficLabel(item.trafficSource) }}
          </span>
        </template>
        <template #item.geo="{ item }">
          <CountryPick :code="item.geo" />
        </template>
        <template #item.when="{ item }">
          {{ item.stock ? 'Stock' : item.serviceOn }}
        </template>
        <template #item.supplied="{ item }">
          {{ item.supplied }} / {{ item.volume }}
        </template>
        <template #item.presetCr="{ item }">
          <span class="offer-cr">{{ item.presetCr }}%</span>
        </template>
        <template #item.buyerCr="{ item }">
          <v-tooltip v-if="item.buyerDecided > 0" location="top">
            <template #activator="{ props: tip }">
              <span
                v-bind="tip"
                class="offer-cr"
                :class="buyerCrClass(item)"
              >{{ item.buyerCr ?? '—' }}%</span>
            </template>
            <span>
              {{ item.buyerApproved }} approved · {{ item.buyerRejected }} rejected · {{ item.buyerWaiting }} waiting
              ({{ item.buyerSold }} sold)
            </span>
          </v-tooltip>
          <span v-else class="offer-cr offer-cr--empty">—</span>
        </template>
        <template #item.actions="{ item }">
          <div v-if="isAdmin && item.status === 'pending'" class="order-actions">
            <UiButton :loading="acting === item.id" @click="moderate(item.id, 'approve')">Approve</UiButton>
            <UiButton variant="outline" :loading="acting === item.id" @click="askReject(item)">Reject</UiButton>
          </div>
        </template>
        <template #no-data>
          <div class="py-8 text-medium-emphasis">No offers yet</div>
        </template>
      </UiDataTable>
    </UiTableCard>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import CountryPick from '@/components/CountryPick.vue'
import FormDialog from '@/components/FormDialog.vue'
import OfferFormDialog from '@/components/OfferFormDialog.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiField from '@/components/ui/UiField.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import { countryName } from '@/countries'
import { exportTableCsv, cellToString } from '@/tableCsvExport'
import {
  trafficColor,
  trafficIcon,
  trafficLabel,
  verticalColor,
  verticalIcon,
  verticalLabel,
} from '@/marketOptions'
import { useMarketStore, type OfferRow } from '@/stores/market'
import { useSessionStore } from '@/stores/session'
import { prepareTableHeaders } from '@/tableHeaders'

const session = useSessionStore()
const router = useRouter()
const market = useMarketStore()
const isAdmin = computed(() => session.payload?.user?.role === 'admin')
const isBuyer = computed(() => session.payload?.user?.role === 'buyer')

watch(isBuyer, (buyer) => {
  if (buyer) void router.replace('/demands')
}, { immediate: true })
const open = ref(false)
const acting = ref('')
const actionError = ref('')

const headers = computed(() => prepareTableHeaders(
  [
    { title: 'Status', key: 'status' },
    { title: 'Vertical', key: 'vertical' },
    { title: 'Traffic', key: 'trafficSource' },
    { title: 'Geo', key: 'geo' },
    { title: 'Date', key: 'when' },
    { title: 'Supplied', key: 'supplied', align: 'end' as const },
    { title: 'Preset CR', key: 'presetCr', align: 'end' as const },
    ...(isAdmin.value ? [
      { title: 'Affiliate CR', key: 'buyerCr', align: 'end' as const },
      { title: 'Affiliate', key: 'buyerEmail' },
    ] : []),
    { title: '', key: 'actions', sortable: false, align: 'end' as const },
  ],
  {
    status: 108,
    vertical: 120,
    trafficSource: 132,
    geo: 120,
    when: 108,
    supplied: 96,
    presetCr: 96,
    buyerCr: 96,
    buyerEmail: 180,
    actions: 160,
  },
))

function buyerCrClass(item: OfferRow): string {
  if (item.buyerCr == null) {
    return 'offer-cr--empty'
  }
  const delta = item.buyerCr - item.presetCr
  if (delta >= 0) {
    return 'offer-cr--ok'
  }
  if (delta >= -5) {
    return 'offer-cr--warn'
  }
  return 'offer-cr--bad'
}

function exportCsv(): void {
  exportTableCsv('offers.csv', headers.value, market.offers, offerExportCell)
}

function offerExportCell(key: string, item: OfferRow): string {
  switch (key) {
    case 'status':
      return item.status
    case 'vertical':
      return verticalLabel(item.vertical)
    case 'trafficSource':
      return trafficLabel(item.trafficSource)
    case 'geo':
      return countryName(item.geo)
    case 'when':
      return item.stock ? 'Stock' : (item.serviceOn ?? '')
    case 'supplied':
      return `${item.supplied} / ${item.volume}`
    case 'presetCr':
      return `${item.presetCr}%`
    case 'buyerCr':
      return item.buyerCr == null ? '—' : `${item.buyerCr}%`
    default:
      return cellToString((item as unknown as Record<string, unknown>)[key])
  }
}

async function refresh(): Promise<void> {
  await market.loadPresets()
  await market.loadOffers()
}

function show(): void {
  open.value = true
}

const rejectOpen = ref(false)
const rejecting = ref<OfferRow | null>(null)
const rejectNote = ref('')
const rejectError = ref('')

function askReject(item: OfferRow): void {
  rejecting.value = item
  rejectNote.value = ''
  rejectError.value = ''
  rejectOpen.value = true
}

async function reject(): Promise<void> {
  const item = rejecting.value
  if (!item) return
  if (rejectNote.value.trim().length < 5) {
    rejectError.value = 'Write at least 5 characters so the affiliate knows why'
    return
  }
  acting.value = item.id
  rejectError.value = ''
  try {
    await market.moderateOffer(item.id, 'reject', rejectNote.value.trim())
    rejectOpen.value = false
  } catch (error) {
    rejectError.value = error instanceof Error ? error.message : 'The offer was not rejected'
  } finally {
    acting.value = ''
  }
}

async function moderate(id: string, action: 'approve' | 'reject'): Promise<void> {
  acting.value = id
  actionError.value = ''
  try {
    await market.moderateOffer(id, action)
  } catch (error) {
    actionError.value = error instanceof Error ? error.message : 'Moderation failed'
  } finally {
    acting.value = ''
  }
}

onMounted(() => {
  if (isBuyer.value) return
  void refresh()
})
</script>

<style scoped>
.order-actions {
  display: flex;
  gap: 8px;
}

.offer-entity {
  align-items: center;
  display: inline-flex;
  gap: 8px;
  min-width: 0;
}

.offer-cr {
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.offer-cr--empty {
  color: var(--lm-muted);
  font-weight: 500;
}

.offer-cr--ok {
  color: #0f7a45;
}

.offer-cr--warn {
  color: #a15c00;
}

.offer-cr--bad {
  color: #b42318;
}
</style>
