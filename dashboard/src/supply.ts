import type { CabinetLead } from '@/stores/leads'

export interface SupplyTotals {
  leads: number
  sold: number
  earnedCents: number
  soldRate: number
  approved: number
  rejected: number
  waiting: number
  waitingCents: number
  approvalRate: number
}

export function isSoldStatus(status: string): boolean {
  return status === 'sold'
}

export function countsTowardMoney(status: string): boolean {
  return status === 'sold' || status === 'approved' || status === 'rejected' || status === 'delivered'
}

export function paidToBuyer(status: string): boolean {
  return status === 'delivered' || status === 'approved'
}

export function platformFeeCents(catalogCents: number, markupPercent: number, feeCents?: number): number {
  if (feeCents != null) {
    return feeCents
  }
  if (catalogCents <= 0) {
    return 0
  }
  return Math.floor((catalogCents * markupPercent + 50) / 100)
}

export function buyerNetCents(lead: CabinetLead, markupPercent: number): number {
  if (lead.buyerNetCents != null) {
    return lead.buyerNetCents
  }
  return lead.priceCents - platformFeeCents(lead.priceCents, markupPercent)
}

export function supplyTotalsOf(leads: CabinetLead[], markupPercent: number): SupplyTotals {
  let sold = 0
  let earnedCents = 0
  let approved = 0
  let rejected = 0
  let waiting = 0
  let waitingCents = 0
  for (const lead of leads) {
    const status = lead.status ?? ''
    if (countsTowardMoney(status)) sold += 1
    if (paidToBuyer(status)) earnedCents += buyerNetCents(lead, markupPercent)
    if (status === 'approved') approved += 1
    if (status === 'rejected') rejected += 1
    if (isSoldStatus(status)) {
      waiting += 1
      waitingCents += buyerNetCents(lead, markupPercent)
    }
  }
  const decided = approved + rejected + waiting
  return {
    leads: leads.length,
    sold,
    earnedCents,
    soldRate: leads.length ? sold / leads.length : 0,
    approved,
    rejected,
    waiting,
    waitingCents,
    approvalRate: decided ? approved / decided : 0,
  }
}
