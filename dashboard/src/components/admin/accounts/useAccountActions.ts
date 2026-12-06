import { ref } from 'vue'
import type { DemoAccount, DemoMember } from '@/adminDemo'
import { accountTarget, notDeliveredIds, type AccountAction, type SheetTab } from '@/components/admin/accounts/accountFacts'
import { tick } from '@/components/admin/accounts/useNow'
import { confirmAction } from '@/composables/useConfirm'
import { showToast } from '@/composables/useToast'
import { copyText } from '@/copyText'
import { useAdminDemoStore } from '@/stores/adminDemo'

export type MemberAction = 'reset-2fa' | 'remove'

export function useAccountActions(open: (id: string, tab?: SheetTab) => void) {
  const demo = useAdminDemoStore()
  const adjusting = ref<DemoAccount | null>(null)
  const blocking = ref<DemoAccount | null>(null)
  const resetting = ref<{ account: DemoAccount, member: DemoMember } | null>(null)

  async function signIn(account: DemoAccount): Promise<void> {
    const yes = await confirmAction({
      title: `Sign in as ${account.name}?`,
      text: `You will see the cabinet exactly as ${account.email} sees it. Everything you change there is recorded in Activity under your name.`,
      confirmLabel: 'Sign in as',
    })
    if (!yes) return
    demo.impersonate(account.id)
    showToast({ title: `Signed in as ${account.email}`, lines: ['In the live panel their cabinet opens in a new tab.'] })
  }

  async function pause(account: DemoAccount): Promise<void> {
    const partner = account.role === 'partner'
    const yes = await confirmAction({
      title: partner ? `Pause buying for ${account.name}?` : `Pause lead intake from ${account.name}?`,
      text: partner
        ? 'Open orders stop taking leads until you resume. The team can still sign in, top up and see their leads.'
        : 'The API rejects new leads from this affiliate until you resume. They can still sign in and withdraw what they earned.',
      confirmLabel: 'Pause',
    })
    if (!yes) return
    demo.setStatus(account.id, 'paused', '')
    showToast(`${account.name} is paused`)
  }

  async function resume(account: DemoAccount, from: 'paused' | 'blocked'): Promise<void> {
    const partner = account.role === 'partner'
    const yes = await confirmAction({
      title: from === 'blocked' ? `Unblock ${account.name}?` : `Resume ${account.name}?`,
      text: from === 'blocked'
        ? `The team can sign in again and ${partner ? 'open orders start taking leads' : 'the API accepts their leads'} right away.`
        : partner ? 'Open orders start taking leads again right away.' : 'The API accepts their leads again right away.',
      confirmLabel: from === 'blocked' ? 'Unblock' : 'Resume',
    })
    if (!yes) return
    demo.setStatus(account.id, 'active', '')
    showToast(`${account.name} is active again`)
  }

  async function setCrm(account: DemoAccount, paused: boolean): Promise<void> {
    const yes = await confirmAction({
      title: paused ? 'Pause deliveries to the CRM?' : 'Resume deliveries to the CRM?',
      text: paused
        ? `Leads keep arriving and stay in the lead list of ${account.name}, but are not sent to their CRM until you resume. Use it while their CRM is down so leads do not fail.`
        : `New leads go to the ${account.crm?.adapter ?? 'partner'} CRM of ${account.name} right away.`,
      confirmLabel: paused ? 'Pause deliveries' : 'Resume deliveries',
    })
    if (!yes) return
    demo.setCrmPaused(account.id, paused)
    showToast(paused ? 'Deliveries to the CRM are paused' : 'Deliveries to the CRM are back on')
  }

  async function rotateKey(account: DemoAccount): Promise<void> {
    const yes = await confirmAction({
      title: 'Issue a new API key?',
      text: `The current key of ${account.name} stops working at once: their leads are rejected until they put the new key into their system. They see the new key in their cabinet.`,
      confirmLabel: 'Issue new key',
      danger: true,
    })
    if (!yes) return
    demo.rotateApiKey(account.id)
    showToast(`New API key issued for ${account.name}`)
  }

  async function resendFailed(account: DemoAccount): Promise<void> {
    const ids = notDeliveredIds(demo.world, account.id, Date.now())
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
    const before = new Set(demo.world.deliveries.filter((delivery) => ids.includes(delivery.id) && delivery.status === 'delivered').map((delivery) => delivery.id))
    const sent = demo.resendDeliveries(ids)
    const delivered = demo.world.deliveries.filter((delivery) => ids.includes(delivery.id) && delivery.status === 'delivered' && !before.has(delivery.id)).length
    showToast({ title: `Resent ${sent} ${sent === 1 ? 'lead' : 'leads'}`, lines: [`${delivered} delivered, ${sent - delivered} failed again`] })
  }

  async function run(account: DemoAccount, action: AccountAction): Promise<void> {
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
        demo.resendInvite(account.id)
        showToast(`Invitation sent again to ${account.email}`)
        return
      case 'resend-failed':
        await resendFailed(account)
    }
  }

  async function runMember(account: DemoAccount, member: DemoMember, action: MemberAction): Promise<void> {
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
    demo.removeMember(account.id, member.id)
    showToast(`${member.email} removed`)
  }

  function block(account: DemoAccount, reason: string): void {
    demo.setStatus(account.id, 'blocked', reason)
    blocking.value = null
    showToast(`${account.name} is blocked`)
  }

  function resetTwoFactor(account: DemoAccount, member: DemoMember, reason: string): void {
    member.twoFactor = false
    demo.log('security', `Reset two-factor sign-in for ${member.email}: ${reason}`, accountTarget(account))
    resetting.value = null
    showToast({ title: 'Two-factor sign-in reset', lines: [`${member.email} sets up a new code at the next sign-in.`] })
  }

  return { adjusting, blocking, resetting, run, runMember, block, resetTwoFactor }
}
