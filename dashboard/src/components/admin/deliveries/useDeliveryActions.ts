import type { DeskDelivery } from '@/desk'
import { attempt } from '@/components/admin/attempt'
import { confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { leadDisplayId } from '@/orderDisplay'
import { useDeskStore } from '@/stores/desk'
import { countText, hostOf, httpText, isResendable, type CrmProblem } from './deliveryView'

const BATCH = 50

export interface DeliveryActionHooks {
  resent: (ids: string[]) => void
  showFailed: () => void
}

export function useDeliveryActions(hooks: DeliveryActionHooks) {
  const desk = useDeskStore()

  function partnerName(id: string): string {
    return desk.account(id)?.name ?? 'the partner'
  }

  function crmPaused(delivery: DeskDelivery): boolean {
    return desk.account(delivery.partnerId)?.crm?.state === 'paused'
  }

  async function resendOne(delivery: DeskDelivery): Promise<void> {
    if (crmPaused(delivery)) {
      showToast({ title: `Deliveries to ${partnerName(delivery.partnerId)} are paused`, lines: ['Resume them first, then resend.'], tone: 'error' })
      return
    }
    let tried: DeskDelivery | undefined
    const done = await attempt(async () => {
      [tried] = await desk.resendDeliveries([delivery.id])
    }, 'Not resent')
    if (!done) return
    hooks.resent([delivery.id])
    const label = leadDisplayId(delivery.leadId)
    const last = tried?.attempts.at(-1)
    if (tried && (tried.status === 'delivered' || tried.status === 'duplicate')) {
      showToast(`${label} delivered to ${partnerName(delivery.partnerId)}`)
    } else {
      showToast({ title: `${label} failed again`, lines: [last ? `${httpText(last.status)}${last.error ? ` · ${last.error}` : ''}` : 'The CRM did not answer'], tone: 'error' })
    }
  }

  function groupsText(list: DeskDelivery[]): string {
    const counts = new Map<string, number>()
    for (const delivery of list) counts.set(delivery.partnerId, (counts.get(delivery.partnerId) ?? 0) + 1)
    const parts = [...counts.entries()].sort((left, right) => right[1] - left[1]).map(([id, count]) => `${partnerName(id)} (${count})`)
    return parts.length > 4 ? `${parts.slice(0, 4).join(', ')} and ${parts.length - 4} more` : parts.join(', ')
  }

  async function resendMany(list: DeskDelivery[]): Promise<void> {
    const ready = list.filter((delivery) => isResendable(delivery) && !crmPaused(delivery))
    const skipped = list.length - ready.length
    if (ready.length === 0) {
      showToast({ title: 'Nothing to resend', lines: ['Deliveries to these partners are paused. Resume them first.'], tone: 'error' })
      return
    }
    const failing = [...new Set(ready.filter((delivery) => desk.account(delivery.partnerId)?.crm?.state === 'failing').map((delivery) => partnerName(delivery.partnerId)))]
    const notes = [
      `Rider pushes ${countText(ready.length, 'lead', 'leads')} to the partner CRMs again: ${groupsText(ready)}.`,
      failing.length ? `${failing.join(', ')} ${failing.length === 1 ? 'is' : 'are'} still failing, so those leads will likely fail again.` : '',
      skipped ? `${countText(skipped, 'lead of a paused CRM is', 'leads of paused CRMs are')} skipped.` : '',
      'Each new try shows up in the push details.',
    ]
    const ok = await confirmAction({
      title: `Resend ${countText(ready.length, 'lead', 'leads')}?`,
      text: notes.filter(Boolean).join(' '),
      confirmLabel: `Resend ${ready.length}`,
    })
    if (!ok) return
    let tried: DeskDelivery[] = []
    const done = await attempt(async () => {
      for (let start = 0; start < ready.length; start += BATCH) {
        tried = [...tried, ...await desk.resendDeliveries(ready.slice(start, start + BATCH).map((delivery) => delivery.id))]
      }
    }, 'Not everything was resent')
    if (!done && tried.length === 0) return
    const delivered = tried.filter((delivery) => delivery.status === 'delivered' || delivery.status === 'duplicate').length
    const failedAgain = tried.length - delivered
    hooks.resent(ready.map((delivery) => delivery.id))
    showToast({
      title: `Resent ${countText(tried.length, 'lead', 'leads')}`,
      lines: [`${delivered.toLocaleString('en-US')} delivered`, ...(failedAgain ? [`${failedAgain.toLocaleString('en-US')} failed again`] : [])],
      tone: failedAgain && !delivered ? 'error' : 'default',
      ...(failedAgain ? { action: { label: 'Show failed', run: hooks.showFailed } } : {}),
    })
  }

  function resendProblem(problem: CrmProblem): void {
    void resendMany(problem.resendable)
  }

  async function pauseProblem(problem: CrmProblem): Promise<void> {
    const name = problem.partner.name
    const ok = await confirmAction({
      title: `Pause deliveries to ${name}?`,
      text: `Rider stops pushing new leads to ${hostOf(problem.partner.crm?.endpoint ?? '')}. ${name} still sees the leads in My leads. Resume here when their CRM is back, then resend what failed.`,
      confirmLabel: 'Pause deliveries',
      danger: true,
    })
    if (!ok) return
    if (!await attempt(() => desk.setCrmPaused(problem.partner.id, true))) return
    showToast({ title: `Deliveries to ${name} are paused`, action: { label: 'Undo', run: () => { void attempt(() => desk.setCrmPaused(problem.partner.id, false)) } } })
  }

  async function resumeProblem(problem: CrmProblem): Promise<void> {
    const name = problem.partner.name
    const waiting = problem.resendable.length
    const ok = await confirmAction({
      title: `Resume deliveries to ${name}?`,
      text: `New leads go to ${hostOf(problem.partner.crm?.endpoint ?? '')} again.${waiting ? ` ${countText(waiting, 'push', 'pushes')} that failed stay failed until you resend them.` : ''}`,
      confirmLabel: 'Resume deliveries',
    })
    if (!ok) return
    if (!await attempt(() => desk.setCrmPaused(problem.partner.id, false))) return
    showToast(waiting
      ? { title: `Deliveries to ${name} resumed`, action: { label: `Resend ${waiting}`, run: () => { void resendMany(problem.resendable) } } }
      : `Deliveries to ${name} resumed`)
  }

  return { partnerName, resendOne, resendMany, resendProblem, pauseProblem, resumeProblem }
}
