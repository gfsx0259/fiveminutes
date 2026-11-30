import type { CabinetLead } from '@/stores/leads'

export interface SupplyTotals {
  leads: number
  sold: number
  earnedCents: number
  soldRate: number
}

export function isSoldStatus(status: string): boolean {
  return status === 'sold'
}

export function countsTowardMoney(status: string): boolean {
  return status === 'sold' || status === 'approved' || status === 'rejected' || status === 'delivered'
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
  for (const lead of leads) {
    if (countsTowardMoney(lead.status ?? '')) {
      sold += 1
      earnedCents += buyerNetCents(lead, markupPercent)
    }
  }
  return { leads: leads.length, sold, earnedCents, soldRate: leads.length ? sold / leads.length : 0 }
}
