import { defineStore } from 'pinia'
import { computed, reactive, ref } from 'vue'
import {
  emptyWorld,
  type AccountRole,
  type AccountStatus,
  type DeskAccount,
  type DeskActivity,
  type DeskCap,
  type DeskCheck,
  type DeskDay,
  type DeskDelivery,
  type DeskFailedMessage,
  type DeskLedgerEntry,
  type DeskManager,
  type DeskOverlapLink,
  type DeskProspect,
  type DeskStage,
  type DeskStockLot,
  type DeskTask,
  type DeskWallet,
  type ManagerRole,
} from '@/desk'
import type { AdminStockLotDto } from '@/components/admin/stock/stockView'
import { api, apiDelete, apiPatch, apiPost, apiPut } from '@/api'
import { verticalLabel, verticalValue } from '@/marketOptions'
import { useSessionStore } from '@/stores/session'

interface CompaniesPayload {
  companies: DeskAccount[]
  prospects: DeskProspect[]
  pipelines: Record<AccountRole, DeskStage[]>
  managers: DeskManager[]
  overlaps: DeskOverlapLink[]
  checks: DeskCheck[]
  affected?: string
}

interface StockPayload {
  lots: AdminStockLotDto[]
}

export interface NewCompanyInput {
  role: AccountRole
  name: string
  email: string
  telegram: string
  manager: string
  note: string
  start: 'kyc' | 'account'
}

export type CompanyPatch = Partial<{
  name: string
  telegram: string
  manager: string
  note: string
  geos: string[]
  verticals: string[]
  markupPercent: number | null
  discountPercent: number | null
}>

const FRESH_MS = 30_000
const ACTIVITY_DAYS = 30
const DELIVERY_DAYS = 3
const LEDGER_DAYS = 30
const CHART_DAYS = 60

const zone = encodeURIComponent(Intl.DateTimeFormat().resolvedOptions().timeZone)

async function read<T>(path: string): Promise<T> {
  const response = await api(path)
  const body = await response.json() as T & { error?: string }
  if (!response.ok) throw new Error(body.error ?? `Request failed: ${response.status}`)
  return body
}

export const useDeskStore = defineStore('desk', () => {
  const session = useSessionStore()
  const world = reactive(emptyWorld(Date.now()))
  const ready = ref(false)
  const loading = ref(false)
  const failed = ref<string[]>([])
  let loadedAt = 0
  let running: Promise<void> | null = null

  const accounts = computed(() => world.accounts)
  const partners = computed(() => world.accounts.filter((account) => account.role === 'partner'))
  const buyers = computed(() => world.accounts.filter((account) => account.role === 'buyer'))
  const byId = computed(() => new Map(world.accounts.map((account) => [account.id, account])))
  const capsById = computed(() => new Map(world.accounts.flatMap((account) => account.caps.map((cap) => [cap.id, cap] as const))))
  const walletsById = computed(() => new Map(world.accounts.flatMap((account) => account.wallets.map((wallet) => [wallet.id, wallet] as const))))

  function account(id: string | null | undefined): DeskAccount | null {
    return id ? byId.value.get(id) ?? null : null
  }

  function prospect(id: string | null | undefined): DeskProspect | null {
    return id ? world.prospects.find((item) => item.id === id) ?? null : null
  }

  function cap(id: string): DeskCap | null {
    return capsById.value.get(id) ?? null
  }

  function wallet(id: string): DeskWallet | null {
    return walletsById.value.get(id) ?? null
  }

  function takeCompanies(payload: CompaniesPayload): void {
    world.accounts = payload.companies.map((item) => ({
      ...item,
      verticals: item.verticals.map(verticalLabel),
      caps: item.caps.map((entry) => ({ ...entry, vertical: verticalLabel(entry.vertical) })),
    }))
    world.prospects = payload.prospects
    world.pipelines = payload.pipelines
    world.managers = payload.managers
    world.overlaps = payload.overlaps
    world.checks = payload.checks
  }

  function takeStock(payload: StockPayload): void {
    world.stock = payload.lots.map((lot): DeskStockLot => ({
      id: lot.id,
      vertical: verticalLabel(lot.vertical),
      country: lot.country,
      model: lot.paymentModel.toUpperCase() === 'CPA' ? 'CPA' : 'CPL',
      buyerId: lot.buyerId,
      addedAt: [],
      count: lot.count,
      leaving: lot.leaving,
      basePriceCents: lot.basePriceCents,
      priceCents: lot.basePriceCents,
      onSale: lot.onSale,
      soldFromStock: lot.soldFromStock,
    }))
  }

  function titled(deliveries: DeskDelivery[]): DeskDelivery[] {
    return deliveries.map((delivery) => ({ ...delivery, vertical: verticalLabel(delivery.vertical) }))
  }

  async function loadCompanies(): Promise<void> {
    takeCompanies(await read<CompaniesPayload>('/admin/companies'))
  }

  async function loadDays(): Promise<void> {
    world.days = (await read<{ days: DeskDay[] }>(`/admin/days?days=${CHART_DAYS}&tz=${zone}`)).days
  }

  async function loadLedger(): Promise<void> {
    world.ledger = (await read<{ entries: DeskLedgerEntry[] }>(`/admin/ledger?days=${LEDGER_DAYS}&tz=${zone}`)).entries
  }

  async function loadDeliveries(): Promise<void> {
    world.deliveries = titled((await read<{ deliveries: DeskDelivery[] }>(`/admin/deliveries?days=${DELIVERY_DAYS}`)).deliveries)
  }

  async function loadStock(): Promise<void> {
    takeStock(await read<StockPayload>('/admin/stock'))
  }

  async function loadActivity(): Promise<void> {
    world.activity = (await read<{ events: DeskActivity[] }>(`/admin/activity?days=${ACTIVITY_DAYS}`)).events
  }

  async function loadPolicy(): Promise<void> {
    const body = await read<{ shelfAgePolicy?: { horizonMinutes?: number } }>('/organization/shelf-age-policy')
    const horizon = body.shelfAgePolicy?.horizonMinutes ?? 0
    if (horizon > 0) world.horizonMinutes = horizon
  }

  async function loadFailed(): Promise<void> {
    const response = await api('/admin/failed-messages')
    if (response.status === 403) return
    const body = await response.json() as { messages?: (DeskFailedMessage & { resolvedAt: number | null })[], error?: string }
    if (!response.ok) throw new Error(body.error ?? `Request failed: ${response.status}`)
    world.failed = (body.messages ?? []).filter((message) => message.resolvedAt === null)
  }

  async function loadTasks(): Promise<void> {
    world.tasks = (await read<{ tasks: DeskTask[] }>('/admin/tasks')).tasks
  }

  async function run(): Promise<void> {
    loading.value = true
    const parts: [string, () => Promise<void>][] = [
      ['companies', loadCompanies],
      ['tasks', loadTasks],
      ['daily figures', loadDays],
      ['transactions', loadLedger],
      ['deliveries', loadDeliveries],
      ['stock', loadStock],
      ['activity', loadActivity],
      ['stock settings', loadPolicy],
      ['failed messages', loadFailed],
    ]
    const results = await Promise.allSettled(parts.map(([, part]) => part()))
    failed.value = parts.filter((_, index) => results[index].status === 'rejected').map(([title]) => title)
    world.now = Date.now()
    loadedAt = world.now
    loading.value = false
    if (!failed.value.includes('companies')) ready.value = true
  }

  function load(): Promise<void> {
    running ??= run().finally(() => {
      running = null
    })
    return running
  }

  function refresh(): void {
    if (Date.now() - loadedAt > FRESH_MS) void load()
  }

  function later(...parts: (() => Promise<void>)[]): void {
    void Promise.allSettled(parts.map((part) => part()))
  }

  function accept(payload: CompaniesPayload): string {
    takeCompanies(payload)
    later(loadActivity)
    return payload.affected ?? ''
  }

  function companyPath(id: string, tail = ''): string {
    return `/admin/companies/${encodeURIComponent(id)}${tail}`
  }

  async function addCompany(input: NewCompanyInput): Promise<string> {
    return accept(await apiPost<CompaniesPayload>('/admin/companies', input))
  }

  async function inviteCompany(id: string): Promise<string> {
    return accept(await apiPost<CompaniesPayload>(companyPath(id, '/invite'), {}))
  }

  async function updateCompany(id: string, patch: CompanyPatch): Promise<void> {
    const body = patch.verticals ? { ...patch, verticals: patch.verticals.map(verticalValue) } : patch
    accept(await apiPatch<CompaniesPayload>(companyPath(id), body))
  }

  async function setStatus(id: string, status: AccountStatus, reason: string): Promise<void> {
    accept(await apiPost<CompaniesPayload>(companyPath(id, '/status'), { status, reason }))
  }

  async function moveStage(id: string, stage: string, note = ''): Promise<void> {
    accept(await apiPost<CompaniesPayload>(companyPath(id, '/stage'), { stage, note }))
  }

  async function addAgreement(id: string, text: string): Promise<void> {
    accept(await apiPost<CompaniesPayload>(companyPath(id, '/agreements'), { text }))
  }

  async function askTopUp(id: string): Promise<void> {
    accept(await apiPost<CompaniesPayload>(companyPath(id, '/ask-top-up'), {}))
  }

  async function adjustBalance(id: string, amountCents: number, reason: string, reference: string): Promise<DeskLedgerEntry | null> {
    accept(await apiPost<CompaniesPayload>(companyPath(id, '/adjust'), { amountCents, reason, reference }))
    await loadLedger()
    return world.ledger.find((entry) => entry.accountId === id && entry.type === 'adjustment' && entry.amountCents === amountCents) ?? null
  }

  async function rotateApiKey(id: string): Promise<void> {
    accept(await apiPost<CompaniesPayload>(companyPath(id, '/api-key'), {}))
  }

  async function setCrmPaused(id: string, paused: boolean): Promise<void> {
    accept(await apiPost<CompaniesPayload>(companyPath(id, '/crm'), { paused }))
    later(loadDeliveries)
  }

  async function removeMember(id: string, memberId: string): Promise<void> {
    accept(await apiDelete<CompaniesPayload>(companyPath(id, `/members/${encodeURIComponent(memberId)}`)))
  }

  async function resetTwoFactor(id: string, memberId: string, reason: string): Promise<void> {
    accept(await apiPost<CompaniesPayload>(companyPath(id, `/members/${encodeURIComponent(memberId)}/reset-2fa`), { reason }))
  }

  async function savePipeline(role: AccountRole, stages: DeskStage[]): Promise<void> {
    accept(await apiPut<CompaniesPayload>(`/admin/pipelines/${role}`, { stages }))
  }

  async function addManager(email: string, name: string, roles: ManagerRole[]): Promise<void> {
    accept(await apiPost<CompaniesPayload>('/admin/managers', { email, name, roles }))
  }

  async function saveManager(id: string, name: string, roles: ManagerRole[], head?: string): Promise<void> {
    accept(await apiPatch<CompaniesPayload>(`/admin/managers/${id}`, head === undefined ? { name, roles } : { name, roles, head }))
    later(loadTasks)
  }

  async function changeTask(id: string, step: 'take' | 'finish' | 'hand-over', body: object = {}): Promise<void> {
    world.tasks = (await apiPost<{ tasks: DeskTask[] }>(`/admin/tasks/${id}/${step}`, body)).tasks
    later(loadActivity)
  }

  async function removeManager(id: string): Promise<void> {
    accept(await apiDelete<CompaniesPayload>(`/admin/managers/${id}`))
  }

  async function markChecked(key: string, note: string): Promise<void> {
    accept(await apiPost<CompaniesPayload>('/admin/checks', { key, note }))
  }

  async function reopenCheck(key: string): Promise<void> {
    accept(await apiDelete<CompaniesPayload>(`/admin/checks/${encodeURIComponent(key)}`))
  }

  async function decideCap(id: string, status: 'approved' | 'rejected', note = '', capPerDay?: number): Promise<void> {
    accept(await apiPost<CompaniesPayload>(`/admin/caps/${id}/decide`, capPerDay ? { status, note, capPerDay } : { status, note }))
  }

  async function undoCap(id: string): Promise<void> {
    accept(await apiPost<CompaniesPayload>(`/admin/caps/${id}/undo`, {}))
  }

  async function decideWallet(id: string, state: DeskWallet['state'], note = ''): Promise<void> {
    accept(await apiPost<CompaniesPayload>(`/admin/wallets/${id}/decide`, { state, note }))
  }

  async function setSuspicious(id: string, on: boolean): Promise<void> {
    accept(await apiPost<CompaniesPayload>(`/admin/wallets/${id}/suspicious`, { on }))
  }

  async function resendDeliveries(ids: string[]): Promise<DeskDelivery[]> {
    const tried = titled((await apiPost<{ deliveries: DeskDelivery[] }>('/admin/deliveries/resend', { ids })).deliveries)
    const fresh = new Map(tried.map((delivery) => [delivery.id, delivery]))
    world.deliveries = world.deliveries.map((delivery) => fresh.get(delivery.id) ?? delivery)
    later(loadActivity, loadCompanies)
    return tried
  }

  async function retryMessage(id: string): Promise<void> {
    await apiPost(`/admin/failed-messages/${id}/retry`, {})
    await loadFailed()
    later(loadActivity)
  }

  function exported(what: 'transactions' | 'activity' | 'deliveries', rows: number): void {
    void apiPost('/admin/activity/export', { what, rows }).then(loadActivity).catch(() => undefined)
  }

  return {
    world,
    ready,
    loading,
    failed,
    accounts,
    partners,
    buyers,
    account,
    prospect,
    cap,
    wallet,
    load,
    refresh,
    addCompany,
    inviteCompany,
    updateCompany,
    setStatus,
    moveStage,
    addAgreement,
    askTopUp,
    adjustBalance,
    rotateApiKey,
    setCrmPaused,
    removeMember,
    resetTwoFactor,
    savePipeline,
    addManager,
    saveManager,
    removeManager,
    markChecked,
    reopenCheck,
    decideCap,
    undoCap,
    decideWallet,
    setSuspicious,
    resendDeliveries,
    retryMessage,
    changeTask,
    exported,
  }
})
