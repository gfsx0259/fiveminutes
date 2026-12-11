import type { DemoAccount } from '@/adminDemo'
import type { AccountAction } from '@/components/admin/accounts/accountFacts'

export interface AccountMenuItem {
  id: AccountAction
  title: string
  icon: string
}

export function statusActionOf(account: DemoAccount): AccountMenuItem | null {
  if (account.status === 'active') return { id: 'pause', title: account.role === 'partner' ? 'Pause buying' : 'Pause lead intake', icon: 'mdi-pause-circle-outline' }
  if (account.status === 'paused') return { id: 'resume', title: 'Resume', icon: 'mdi-play-circle-outline' }
  return null
}

export function blockActionOf(account: DemoAccount): AccountMenuItem {
  return account.status === 'blocked'
    ? { id: 'unblock', title: 'Unblock', icon: 'mdi-lock-open-variant-outline' }
    : { id: 'block', title: 'Block…', icon: 'mdi-cancel' }
}

export function integrationActionOf(account: DemoAccount): AccountMenuItem | null {
  if (account.role === 'partner') {
    if (!account.crm || account.crm.state === 'none') return null
    return account.crm.state === 'paused'
      ? { id: 'resume-crm', title: 'Resume CRM deliveries', icon: 'mdi-play' }
      : { id: 'pause-crm', title: 'Pause CRM deliveries', icon: 'mdi-pause' }
  }
  if (!account.api || account.status === 'invited') return null
  return { id: 'rotate-key', title: 'Issue new API key…', icon: 'mdi-key-change' }
}

export function rowMenuOf(account: DemoAccount): AccountMenuItem[] {
  const items: AccountMenuItem[] = [{ id: 'open', title: 'Open', icon: 'mdi-dock-right' }]
  if (account.status === 'invited') {
    items.push({ id: 'resend-invite', title: 'Resend invitation', icon: 'mdi-email-fast-outline' })
  } else {
    items.push({ id: 'sign-in', title: 'Sign in as', icon: 'mdi-login-variant' })
  }
  items.push({ id: 'adjust', title: 'Adjust balance…', icon: 'mdi-scale-balance' })
  const status = statusActionOf(account)
  if (status) items.push(status)
  items.push(blockActionOf(account))
  const integration = integrationActionOf(account)
  if (integration) items.push(integration)
  items.push({ id: 'set-fee', title: 'Set platform fee', icon: 'mdi-percent-outline' })
  items.push({ id: 'copy-id', title: 'Copy ID', icon: 'mdi-identifier' })
  return items
}

export function moreMenuOf(account: DemoAccount): AccountMenuItem[] {
  const items: AccountMenuItem[] = []
  if (account.status === 'blocked') items.push({ id: 'sign-in', title: 'Sign in as', icon: 'mdi-login-variant' })
  if (account.status !== 'blocked') items.push(blockActionOf(account))
  const integration = integrationActionOf(account)
  if (integration) items.push(integration)
  items.push({ id: 'set-fee', title: 'Set platform fee', icon: 'mdi-percent-outline' })
  items.push({ id: 'copy-id', title: 'Copy ID', icon: 'mdi-identifier' })
  return items
}
