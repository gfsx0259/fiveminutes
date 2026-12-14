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

export type SupplyOutcome = 'unsold' | 'waiting' | 'paid' | 'approved' | 'rejected'

export function supplyOutcome(lead: CabinetLead): SupplyOutcome {
  if (lead.status !== 'sold') return 'unsold'
  if (lead.clientRejected) return 'rejected'
  if (lead.clientDeposit) return 'approved'
  return lead.paid ? 'paid' : 'waiting'
}

export function paidToBuyer(lead: CabinetLead): boolean {
  const outcome = supplyOutcome(lead)
  return outcome === 'paid' || outcome === 'approved'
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
    const outcome = supplyOutcome(lead)
    if (outcome !== 'unsold') sold += 1
    if (paidToBuyer(lead)) earnedCents += buyerNetCents(lead, markupPercent)
    if (outcome === 'approved') approved += 1
    if (outcome === 'rejected') rejected += 1
    if (outcome === 'waiting') {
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
