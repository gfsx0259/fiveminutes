import { apiPost } from '@/api'
import { confirmAction } from '@/composables/useConfirm'
import { dollars } from '@/money'
import type { CabinetLead } from '@/stores/leads'

export function canRequestAgain(lead: CabinetLead, role: string | undefined, model: string | undefined, allowed: boolean): boolean {
  return role === 'partner' && allowed && lead.status === 'sold' && lead.clientRejected === true && model === 'cpa'
}

export function askRequestAgain(): Promise<boolean> {
  return confirmAction({
    title: 'Request this lead again?',
    text: 'You already paid for this lead. It goes back to waiting for your decision.',
    confirmLabel: 'Request again',
  })
}

export async function requestAgain(uuid: string): Promise<CabinetLead> {
  const data = await apiPost<{ lead: CabinetLead }>(`/leads/${uuid}/reopen`, {})
  return data.lead
}

export function askAdminApprove(lead: CabinetLead): Promise<boolean> {
  const payout = lead.buyerNetCents === undefined ? 'the affiliate' : `the affiliate ${dollars(lead.buyerNetCents / 100)}`
  return confirmAction({
    title: 'Approve this CPA lead?',
    text: `Approving it pays ${payout} right away. Do it only if the partner confirmed the deposit.`,
    confirmLabel: 'Approve and pay',
  })
}
