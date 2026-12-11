import { ref } from 'vue'
import type { DeskAccount, DeskDelivery, DeskMember } from '@/desk'
import { notDeliveredIds, type AccountAction, type SheetTab } from '@/components/admin/accounts/accountFacts'
import { tick } from '@/components/admin/accounts/useNow'
import { attempt } from '@/components/admin/attempt'
import { confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { copyText } from '@/copyText'
import { useDeskStore } from '@/stores/desk'
import { useSessionStore } from '@/stores/session'

export type MemberAction = 'reset-2fa' | 'remove'

export function useAccountActions(open: (id: string, tab?: SheetTab) => void) {
  const desk = useDeskStore()
  const session = useSessionStore()
  const adjusting = ref<DeskAccount | null>(null)
  const blocking = ref<DeskAccount | null>(null)
  const resetting = ref<{ account: DeskAccount, member: DeskMember } | null>(null)

  async function signIn(account: DeskAccount): Promise<void> {
    const yes = await confirmAction({
      title: `Sign in as ${account.name}?`,
      text: `You will see the cabinet exactly as ${account.email} sees it. Everything you change there is recorded in Activity under your name.`,
      confirmLabel: 'Sign in as',
    })
    if (!yes) return
    await attempt(() => session.startImpersonation(account.id, account.role), 'Not signed in')
  }

  async function pause(account: DeskAccount): Promise<void> {
    const partner = account.role === 'partner'
    const yes = await confirmAction({
      title: partner ? `Pause buying for ${account.name}?` : `Pause lead intake from ${account.name}?`,
      text: partner
        ? 'Open orders stop taking leads until you resume. The team can still sign in, top up and see their leads.'
        : 'The API rejects new leads from this affiliate until you resume. They can still sign in and withdraw what they earned.',
      confirmLabel: 'Pause',
    })
    if (!yes) return
    if (!await attempt(() => desk.setStatus(account.id, 'paused', ''), `${account.name} is not paused`)) return
    showToast(`${account.name} is paused`)
  }

  async function resume(account: DeskAccount, from: 'paused' | 'blocked'): Promise<void> {
    const partner = account.role === 'partner'
    const yes = await confirmAction({
      title: from === 'blocked' ? `Unblock ${account.name}?` : `Resume ${account.name}?`,
      text: from === 'blocked'
        ? `The team can sign in again and ${partner ? 'open orders start taking leads' : 'the API accepts their leads'} right away.`
        : partner ? 'Open orders start taking leads again right away.' : 'The API accepts their leads again right away.',
      confirmLabel: from === 'blocked' ? 'Unblock' : 'Resume',
    })
    if (!yes) return
    if (!await attempt(() => desk.setStatus(account.id, 'active', ''), `${account.name} is not resumed`)) return
    showToast(`${account.name} is active again`)
  }

  async function setCrm(account: DeskAccount, paused: boolean): Promise<void> {
    const yes = await confirmAction({
      title: paused ? 'Pause deliveries to the CRM?' : 'Resume deliveries to the CRM?',
      text: paused
        ? `Leads keep arriving and stay in the lead list of ${account.name}, but are not sent to their CRM until you resume. Use it while their CRM is down so leads do not fail.`
        : `New leads go to the ${account.crm?.adapter ?? 'partner'} CRM of ${account.name} right away.`,
      confirmLabel: paused ? 'Pause deliveries' : 'Resume deliveries',
    })
    if (!yes) return
    if (!await attempt(() => desk.setCrmPaused(account.id, paused))) return
    showToast(paused ? 'Deliveries to the CRM are paused' : 'Deliveries to the CRM are back on')
  }

  async function rotateKey(account: DeskAccount): Promise<void> {
    const yes = await confirmAction({
      title: 'Issue a new API key?',
      text: `The current key of ${account.name} stops working at once: their leads are rejected until they put the new key into their system. They see the new key in their cabinet.`,
      confirmLabel: 'Issue new key',
      danger: true,
    })
    if (!yes) return
    if (!await attempt(() => desk.rotateApiKey(account.id), 'The key is not changed')) return
    showToast(`New API key issued for ${account.name}`)
  }

  async function resendFailed(account: DeskAccount): Promise<void> {
    const ids = notDeliveredIds(desk.world, account.id, Date.now())
    if (ids.length === 0) {
      showToast('Nothing to resend')
      return
    }
    const failing = account.crm?.state === 'failing'
    const yes = await confirmAction({
      title: `Resend ${ids.length} ${ids.length === 1 ? 'lead' : 'leads'} to the CRM?`,
      text: failing
        ? 'Each lead is sent once more. While the CRM keeps failing they will most likely fail again.'
        : 'Each lead that was not delivered in the last 24 hours is sent once more.',
      confirmLabel: 'Resend',
    })
    if (!yes) return
    let tried: DeskDelivery[] = []
    const done = await attempt(async () => {
      tried = await desk.resendDeliveries(ids)
    }, 'Not resent')
    if (!done) return
    const delivered = tried.filter((delivery) => delivery.status === 'delivered' || delivery.status === 'duplicate').length
    showToast({ title: `Resent ${tried.length} ${tried.length === 1 ? 'lead' : 'leads'}`, lines: [`${delivered} delivered, ${tried.length - delivered} failed again`] })
  }

  async function run(account: DeskAccount, action: AccountAction): Promise<void> {
    tick()
    switch (action) {
      case 'open':
        open(account.id)
        return
      case 'set-fee':
        open(account.id, 'settings')
        return
      case 'team':
      case 'integration':
        open(account.id, action)
        return
      case 'sign-in':
        await signIn(account)
        return
      case 'adjust':
        adjusting.value = account
        return
      case 'pause':
        await pause(account)
        return
      case 'resume':
        await resume(account, 'paused')
        return
      case 'block':
        blocking.value = account
        return
      case 'unblock':
        await resume(account, 'blocked')
        return
      case 'copy-id':
        showToast((await copyText(account.id)) ? 'Account ID copied' : 'Copy unavailable')
        return
      case 'pause-crm':
        await setCrm(account, true)
        return
      case 'resume-crm':
        await setCrm(account, false)
        return
      case 'rotate-key':
        await rotateKey(account)
        return
      case 'resend-invite':
        if (await attempt(() => desk.inviteCompany(account.id), 'The invitation is not sent')) showToast(`Invitation sent again to ${account.email}`)
        return
      case 'resend-failed':
        await resendFailed(account)
    }
  }

  async function runMember(account: DeskAccount, member: DeskMember, action: MemberAction): Promise<void> {
    tick()
    if (action === 'reset-2fa') {
      resetting.value = { account, member }
      return
    }
    const yes = await confirmAction({
      title: `Remove ${member.email}?`,
      text: `They lose access to ${account.name} at once. Leads, orders and money of the account stay as they are.`,
      confirmLabel: 'Remove',
      danger: true,
    })
    if (!yes) return
    if (!await attempt(() => desk.removeMember(account.id, member.id), `${member.email} is not removed`)) return
    showToast(`${member.email} removed`)
  }

  async function block(account: DeskAccount, reason: string): Promise<void> {
    if (!await attempt(() => desk.setStatus(account.id, 'blocked', reason), `${account.name} is not blocked`)) return
    blocking.value = null
    showToast(`${account.name} is blocked`)
  }

  async function resetTwoFactor(account: DeskAccount, member: DeskMember, reason: string): Promise<void> {
    if (!await attempt(() => desk.resetTwoFactor(account.id, member.id, reason), 'Two-factor sign-in is not reset')) return
    resetting.value = null
    showToast({ title: 'Two-factor sign-in reset', lines: [`${member.email} sets up a new code at the next sign-in.`] })
  }

  return { adjusting, blocking, resetting, run, runMember, block, resetTwoFactor }
}
