import { defineStore } from 'pinia'
import { computed, reactive } from 'vue'
import {
  accountPath,
  createWorld,
  type AccountStatus,
  type ActivityCategory,
  type DemoAccount,
  type DemoActivity,
  type DemoChange,
  type DemoLedgerEntry,
  type DemoTarget,
} from '@/adminDemo'
import { dollars } from '@/money'
import { useSessionStore } from '@/stores/session'

const STATUS_TITLE: Record<AccountStatus, string> = {
  active: 'Active',
  paused: 'Paused',
  blocked: 'Blocked',
  invited: 'Invited',
}

export const useAdminDemoStore = defineStore('adminDemo', () => {
  const session = useSessionStore()
  const world = reactive(createWorld(Date.now()))

  const accounts = computed(() => world.accounts)
  const partners = computed(() => world.accounts.filter((account) => account.role === 'partner'))
  const buyers = computed(() => world.accounts.filter((account) => account.role === 'buyer'))
  const byId = computed(() => new Map(world.accounts.map((account) => [account.id, account])))

  function account(id: string | null | undefined): DemoAccount | null {
    return id ? byId.value.get(id) ?? null : null
  }

  function actor(): string {
    return session.payload?.user?.email ?? 'admin'
  }

  function target(item: DemoAccount): DemoTarget {
    return { kind: 'account', id: item.id, label: item.name, path: accountPath(item) }
  }

  function log(category: ActivityCategory, text: string, subject: DemoTarget | null, changes: DemoChange[] = [], asAccount: string | null = null): void {
    const entry: DemoActivity = {
      id: crypto.randomUUID(),
      at: Date.now(),
      actor: actor(),
      actorKind: 'admin',
      asAccount,
      category,
      text,
      target: subject,
      changes,
      ip: null,
    }
    world.activity.unshift(entry)
  }

  function setStatus(id: string, status: AccountStatus, reason: string): void {
    const item = account(id)
    if (!item || item.status === status) return
    const before = item.status
    item.status = status
    const verb = status === 'active' ? 'Resumed' : status === 'paused' ? 'Paused' : status === 'blocked' ? 'Blocked' : 'Changed'
    const what = item.role === 'partner' ? 'buying' : 'lead intake'
    const text = status === 'blocked' || status === 'active' ? `${verb} the account` : `${verb} ${what} for the account`
    log('accounts', reason ? `${text}: ${reason}` : text, target(item), [{ field: 'Status', from: STATUS_TITLE[before], to: STATUS_TITLE[status] }])
  }

  function adjustBalance(id: string, amountCents: number, reason: string, reference: string): DemoLedgerEntry | null {
    const item = account(id)
    if (!item || amountCents === 0) return null
    item.balanceCents += amountCents
    const entry: DemoLedgerEntry = {
      id: crypto.randomUUID(),
      at: Date.now(),
      accountId: item.id,
      type: 'adjustment',
      amountCents,
      balanceAfterCents: item.balanceCents,
      feeCents: 0,
      leads: 0,
      reference: reference || reason,
      note: reason,
      by: actor(),
    }
    world.ledger.unshift(entry)
    const sign = amountCents > 0 ? '+' : '−'
    log('money', `Adjusted the balance by ${sign}${dollars(Math.abs(amountCents) / 100)}: ${reason}`, target(item), [{ field: 'Balance', from: dollars((item.balanceCents - amountCents) / 100), to: dollars(item.balanceCents / 100) }])
    return entry
  }

  function setMarkup(id: string, percent: number | null, defaultPercent: number): void {
    const item = account(id)
    if (!item || item.markupPercent === percent) return
    const show = (value: number | null): string => (value === null ? `Default (${defaultPercent}%)` : `${value}%`)
    const before = item.markupPercent
    item.markupPercent = percent
    log('accounts', percent === null ? 'Reset the platform fee to default' : 'Set a custom platform fee', target(item), [{ field: 'Platform fee', from: show(before), to: show(percent) }])
  }

  function setNotes(id: string, notes: string): void {
    const item = account(id)
    if (!item || item.notes === notes) return
    item.notes = notes
    log('accounts', 'Updated the internal note', target(item))
  }

  function impersonate(id: string): void {
    const item = account(id)
    if (!item) return
    log('security', `Signed in as ${item.email}`, target(item), [], item.email)
  }

  function resetTwoFactor(id: string, memberId: string): void {
    const item = account(id)
    const member = item?.members.find((person) => person.id === memberId)
    if (!item || !member) return
    member.twoFactor = false
    log('security', `Reset two-factor sign-in for ${member.email}`, target(item))
  }

  function removeMember(id: string, memberId: string): void {
    const item = account(id)
    const member = item?.members.find((person) => person.id === memberId)
    if (!item || !member || member.role === 'Owner') return
    item.members = item.members.filter((person) => person.id !== memberId)
    log('accounts', `Removed ${member.email} from the account`, target(item))
  }

  function resendInvite(id: string): void {
    const item = account(id)
    if (!item) return
    log('accounts', `Sent the invitation to ${item.email} again`, target(item))
  }

  function rotateApiKey(id: string): void {
    const item = account(id)
    if (!item?.api) return
    item.api.keyCreatedAt = Date.now()
    log('security', 'Issued a new API key, the old one stopped working', target(item))
  }

  function setCrmPaused(id: string, paused: boolean): void {
    const item = account(id)
    if (!item?.crm) return
    const before = item.crm.state
    item.crm.state = paused ? 'paused' : 'connected'
    item.crm.lastError = paused ? item.crm.lastError : null
    item.crm.checkedAt = Date.now()
    log('integrations', paused ? 'Paused deliveries to the partner CRM' : 'Resumed deliveries to the partner CRM', target(item), [{ field: 'CRM', from: before, to: item.crm.state }])
  }

  function resendDeliveries(ids: string[]): number {
    let sent = 0
    for (const id of ids) {
      const delivery = world.deliveries.find((item) => item.id === id)
      if (!delivery || delivery.status === 'delivered' || delivery.status === 'duplicate') continue
      const crm = account(delivery.partnerId)?.crm
      const now = Date.now()
      const ok = crm?.state !== 'failing'
      delivery.attempts.push({ at: now, status: ok ? 200 : 502, durationMs: ok ? 420 : 3100, error: ok ? null : 'Bad Gateway: CRM did not answer' })
      if (ok) {
        delivery.status = 'delivered'
        delivery.error = null
        delivery.crmLeadId = String(100000 + Math.floor(Math.random() * 899999))
        delivery.response = { status: 200, body: JSON.stringify({ success: true, lead_id: delivery.crmLeadId }, null, 2) }
      } else {
        delivery.status = 'failed'
      }
      sent += 1
    }
    if (sent > 0) {
      log('integrations', sent === 1 ? 'Resent a lead to the partner CRM' : `Resent ${sent} leads to partner CRMs`, null)
    }
    return sent
  }

  function setLotPrice(id: string, priceCents: number): void {
    const lot = world.stock.find((item) => item.id === id)
    if (!lot || lot.priceCents === priceCents) return
    const before = lot.priceCents
    lot.priceCents = priceCents
    log('marketplace', `Changed the stock price of ${lot.vertical} ${lot.country} ${lot.model}`, { kind: 'stock', id: lot.id, label: `${lot.vertical} ${lot.country} ${lot.model}`, path: '/warehouse' }, [{ field: 'Stock price', from: dollars(before / 100), to: dollars(priceCents / 100) }])
  }

  function setLotOnSale(id: string, onSale: boolean): void {
    const lot = world.stock.find((item) => item.id === id)
    if (!lot || lot.onSale === onSale) return
    lot.onSale = onSale
    log('marketplace', `${onSale ? 'Put back on sale' : 'Took off sale'} ${lot.addedAt.length} leads of ${lot.vertical} ${lot.country} ${lot.model}`, { kind: 'stock', id: lot.id, label: `${lot.vertical} ${lot.country} ${lot.model}`, path: '/warehouse' })
  }

  function expireLot(id: string, olderThanHours: number): number {
    const lot = world.stock.find((item) => item.id === id)
    if (!lot) return 0
    const edge = Date.now() - olderThanHours * 3_600_000
    const before = lot.addedAt.length
    lot.addedAt = lot.addedAt.filter((at) => at > edge)
    const removed = before - lot.addedAt.length
    if (removed > 0) {
      log('marketplace', `Removed ${removed} old leads of ${lot.vertical} ${lot.country} ${lot.model} from stock`, { kind: 'stock', id: lot.id, label: `${lot.vertical} ${lot.country} ${lot.model}`, path: '/warehouse' })
    }
    return removed
  }

  return {
    world,
    accounts,
    partners,
    buyers,
    account,
    log,
    setStatus,
    adjustBalance,
    setMarkup,
    setNotes,
    impersonate,
    resetTwoFactor,
    removeMember,
    resendInvite,
    rotateApiKey,
    setCrmPaused,
    resendDeliveries,
    setLotPrice,
    setLotOnSale,
    expireLot,
  }
})
