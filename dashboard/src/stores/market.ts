import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { api, apiPatch, apiPut } from '@/api'
import { stockZoneDisplayLabel } from '@/stockPick'

export interface PresetRow {
  id: string
  country: string
  trafficSource: string
  age: string
  gender: string
  vertical: string
  paymentModel: string
  cr: number
  basePriceCents: number
  archived: boolean
  createdAt: string
}

export interface OrderRow {
  id: string
  presetId: string
  vertical?: string
  trafficSource: string
  age: string
  gender: string
  geo: string
  volume: number
  supplied: number
  priceCents: number
  paymentModel: string
  partnerPriceCents: number
  stock: boolean
  serviceOn: string | null
  opensAt: string
  closesAt: string
  timezone?: string
  status: string
  partnerId: string
  partnerEmail: string
  partnerCompany?: string
  pauseReason?: string | null
  createdAt: string
  orderCostCents?: number | null
  liveInjectScheduled?: number
  liveInjectNextDueAt?: string | null
  teamId?: string | null
  openedBy?: string | null
  meta?: Record<string, string>
}

export type OrderBody = Record<string, string | number | Record<string, string>>

export interface CapRow {
  presetId: string
  trafficSource: string
  age: string
  gender: string
  paymentModel: string
  cr: number
  geo: string
  stock: boolean
  serviceOn: string | null
  volume: number
  supplied: number
}

export interface StockFreshness {
  fresh: number
  good: number
  expired: number
}

export interface ShelfAgeZoneRow {
  id: string
  label: string
  startMinutes: number
  endMinutes: number | null
  discountPercent: number
  sellableOnShelf: boolean
}

export interface ShelfAgePolicy {
  horizonMinutes: number
  zones: ShelfAgeZoneRow[]
}

export interface StockQuoteLine {
  zoneId: string
  label: string
  count: number
  unitPriceCents: number
  discountPercent: number
  lineTotalCents: number
}

export interface StockQuote {
  presetId: string
  quantity: number
  basePriceCents: number
  lines: StockQuoteLine[]
  totalCents: number
}

export interface StockOfferRow {
  presetId: string
  vertical: string
  country: string
  trafficSource: string
  paymentModel: string
  conversion: number
  basePriceCents: number
  available: number
  stockFreshness?: StockFreshness
  dailyCapVolume: number
  dailyCapSupplied: number
  updatedAt: string | null
}

export interface OfferRow {
  id: string
  presetId: string
  vertical: string
  trafficSource: string
  age: string
  gender: string
  geo: string
  volume: number
  supplied: number
  stock: boolean
  serviceOn: string | null
  status: string
  buyerId: string
  buyerEmail: string
  presetCr: number
  buyerCr: number | null
  buyerSold: number
  buyerApproved: number
  buyerRejected: number
  buyerWaiting: number
  buyerDecided: number
  decisionNote?: string
  requestedVolume?: number
  createdAt: string
  teamId?: string | null
  openedBy?: string | null
}

export const useMarketStore = defineStore('market', () => {
  const presets = ref<PresetRow[]>([])
  const activePresets = computed(() => presets.value.filter((preset) => !preset.archived))
  const orders = ref<OrderRow[]>([])
  const ordersTotal = ref(0)
  const orderPartners = ref<{ value: string, title: string }[]>([])
  const caps = ref<CapRow[]>([])
  const offers = ref<OfferRow[]>([])
  const stock = ref<StockOfferRow[]>([])
  const shelfAgePolicy = ref<ShelfAgePolicy | null>(null)
  const loading = ref(false)
  const error = ref('')

  async function loadPresets(): Promise<void> {
    await load('/presets', 'presets', presets, 'Failed to load presets')
  }

  async function fetchOrders(query = ''): Promise<{ orders: OrderRow[], total: number, partners: { value: string, title: string }[] }> {
    const response = await api(query === '' ? '/orders' : `/orders?${query}`)
    if (!response.ok) {
      throw new Error(`Failed to load orders: ${response.status}`)
    }
    const body = await response.json() as { orders?: OrderRow[], total?: number, partners?: { value: string, title: string }[] }
    const rows = body.orders ?? []
    return { orders: rows, total: body.total ?? rows.length, partners: body.partners ?? [] }
  }

  async function loadOrders(query = ''): Promise<void> {
    loading.value = true
    error.value = ''
    try {
      const page = await fetchOrders(query)
      orders.value = page.orders
      ordersTotal.value = page.total
      orderPartners.value = page.partners
    } catch (failure) {
      error.value = failure instanceof Error ? failure.message : 'Failed to load orders'
    } finally {
      loading.value = false
    }
  }

  async function loadCaps(): Promise<void> {
    await load('/caps', 'caps', caps, 'Failed to load caps')
  }

  async function loadOffers(): Promise<void> {
    await load('/offers', 'offers', offers, 'Failed to load offers')
  }

  async function loadWarehouse(): Promise<void> {
    loading.value = true
    error.value = ''
    try {
      const response = await api('/warehouse')
      if (!response.ok) {
        error.value = `Failed to load stock: ${response.status}`
        return
      }
      const body = await response.json() as { stock?: StockOfferRow[], shelfAgePolicy?: ShelfAgePolicy }
      const rawPolicy = body.shelfAgePolicy ?? null
      shelfAgePolicy.value = rawPolicy
        ? {
            ...rawPolicy,
            zones: rawPolicy.zones.map((zone) => ({
              ...zone,
              label: stockZoneDisplayLabel(zone.id, zone.label),
            })),
          }
        : null
      stock.value = body.stock ?? []
    } catch {
      error.value = 'Failed to load stock'
    } finally {
      loading.value = false
    }
  }

  async function createPreset(body: Record<string, string | number>): Promise<void> {
    await submit('/presets', body)
    await loadPresets()
  }

  async function createPresetFromReview(body: Record<string, string | number>): Promise<{ id?: string, stamped?: number }> {
    const payload = await submit('/presets/from-review', body)
    await loadPresets()
    return payload
  }

  async function deletePreset(id: string): Promise<void> {
    const response = await api(`/presets/${id}`, { method: 'DELETE' })
    const payload = await response.json().catch(() => ({})) as { error?: string }
    if (!response.ok) {
      throw new Error(payload.error ?? `The preset was not deleted: ${response.status}`)
    }
    await loadPresets()
  }

  async function updatePreset(id: string, basePriceCents: number, cr: number): Promise<void> {
    await apiPut(`/presets/${id}`, { basePriceCents, cr })
    await loadPresets()
  }

  async function archivePreset(id: string, archived: boolean): Promise<void> {
    await submit(`/presets/${id}/${archived ? 'archive' : 'restore'}`, {})
    await loadPresets()
  }

  async function editOrder(id: string, change: { volume?: number, opensAt?: string, closesAt?: string }): Promise<void> {
    await apiPatch(`/orders/${id}`, change)
  }

  async function cancelOffer(id: string): Promise<void> {
    await submit(`/offers/${id}/cancel`, {})
    await loadOffers()
  }

  async function createOrder(body: OrderBody, reload = true): Promise<string> {
    const payload = await submit('/orders', body)
    if (reload) {
      await loadOrders()
    }
    return payload.id ?? ''
  }

  async function createStockOrder(body: OrderBody): Promise<{ id?: string, supplied?: number }> {
    const payload = await submit('/orders', body)
    await loadWarehouse()
    return payload as { id?: string, supplied?: number }
  }

  async function fetchStockQuote(
    presetId: string,
    quantity: number,
    stockGender = '',
    pick?: { pickZone?: string },
  ): Promise<StockQuote> {
    const params = new URLSearchParams({
      preset_id: presetId,
      quantity: String(quantity),
    })
    if (stockGender.trim() !== '') {
      params.set('stock_gender', stockGender.trim())
    }
    if (pick?.pickZone) {
      params.set('pick_zone', pick.pickZone)
    }
    const response = await api(`/warehouse/stock/quote?${params.toString()}`)
    const payload = await response.json().catch(() => ({})) as StockQuote & { error?: string }
    if (!response.ok) {
      throw new Error(payload.error ?? `Quote failed: ${response.status}`)
    }
    return {
      ...payload,
      lines: (payload.lines ?? []).map((line) => ({
        ...line,
        label: stockZoneDisplayLabel(line.zoneId, line.label),
      })),
    }
  }

  async function actOrder(id: string, action: 'pause' | 'resume' | 'finish', reload = true): Promise<void> {
    await submit(`/orders/${id}/${action}`, {})
    if (reload) {
      await loadOrders()
    }
  }

  async function createOffer(body: Record<string, string | number>): Promise<void> {
    await submit('/offers', body)
    await loadOffers()
  }

  async function moderateOffer(id: string, action: 'approve' | 'reject', note = ''): Promise<void> {
    await submit(`/offers/${id}/${action}`, action === 'reject' ? { note } : {})
    await loadOffers()
  }

  async function load<T>(path: string, key: string, target: { value: T[] }, message: string): Promise<void> {
    loading.value = true
    error.value = ''
    try {
      const response = await api(path)
      if (!response.ok) {
        error.value = `${message}: ${response.status}`
        return
      }
      const body = await response.json() as Record<string, T[]>
      target.value = body[key] ?? []
    } catch {
      error.value = message
    } finally {
      loading.value = false
    }
  }

  async function submit(path: string, body: Record<string, string | number | Record<string, string>>): Promise<{ id?: string, supplied?: number, stamped?: number }> {
    const response = await api(path, { method: 'POST', body: JSON.stringify(body) })
    const payload = await response.json().catch(() => ({})) as { id?: string, supplied?: number, stamped?: number, error?: string, errors?: Record<string, string> }
    if (!response.ok) {
      const details = payload.errors ? Object.values(payload.errors).join(' ') : payload.error
      throw new Error(details || `The request failed: ${response.status}`)
    }
    return payload
  }

  return {
    presets,
    activePresets,
    orders,
    ordersTotal,
    orderPartners,
    fetchOrders,
    caps,
    offers,
    stock,
    shelfAgePolicy,
    fetchStockQuote,
    loading,
    error,
    loadPresets,
    loadOrders,
    loadCaps,
    loadOffers,
    loadWarehouse,
    createPreset,
    createPresetFromReview,
    deletePreset,
    updatePreset,
    archivePreset,
    editOrder,
    cancelOffer,
    createOrder,
    createStockOrder,
    actOrder,
    createOffer,
    moderateOffer,
  }
})
