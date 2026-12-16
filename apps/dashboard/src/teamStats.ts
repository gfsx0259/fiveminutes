import type { PurchaseTotals } from '@/purchases'
import type { SupplyTotals } from '@/supply'
import type { TeamProfileId } from '@/team'

export interface TeamRowStats {
  leads: number
  money: number
  wins: number
  rate: number | null
}

export const TEAM_STAT_LABELS: Record<TeamProfileId, { money: string; wins: string; rate: string }> = {
  partner: { money: 'Spent', wins: 'Approved', rate: 'CR' },
  buyer: { money: 'Earned', wins: 'Sold', rate: 'Sold %' },
}

export function purchaseStats(totals: PurchaseTotals): TeamRowStats {
  const decided = totals.pending + totals.approved + totals.rejected
  return { leads: totals.leads, money: totals.spent, wins: totals.approved, rate: decided ? totals.approvalRate : null }
}

export function supplyStats(totals: SupplyTotals): TeamRowStats {
  return { leads: totals.leads, money: totals.earnedCents / 100, wins: totals.sold, rate: totals.leads ? totals.soldRate : null }
}
