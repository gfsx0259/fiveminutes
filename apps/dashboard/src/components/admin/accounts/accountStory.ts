import {
  DAY,
  HOUR,
  overlapPairs,
  runwayDays,
  type DeskAccount,
  type DeskActivity,
  type DeskCap,
  type DeskCheck,
  type DeskStage,
  type DeskWallet,
  type DeskWorld,
} from '@/desk'
import { lastLeadOf, since, statusNote, type AccountAction, type ProblemKey } from '@/components/admin/accounts/accountFacts'

export type NextAction = AccountAction | 'ask-topup'

export interface NextStep {
  tone: 'danger' | 'warning' | 'info' | 'success'
  icon: string
  text: string
  label: string
  action: NextAction | null
  to: string | null
  covers: ProblemKey | null
}

function span(ms: number): string {
  const hours = Math.floor(ms / HOUR)
  if (hours < 24) return hours <= 1 ? 'an hour' : `${hours} hours`
  const days = Math.floor(ms / DAY)
  return days === 1 ? '1 day' : `${days} days`
}

function step(tone: NextStep['tone'], icon: string, text: string, label: string, action: NextAction | null, to: string | null = null, covers: ProblemKey | null = null): NextStep {
  return { tone, icon, text, label, action, to, covers }
}

function checkStep(world: DeskWorld, account: DeskAccount, blockedOnly: boolean): NextStep | null {
  const pair = overlapPairs(world).find((item) => item.check === null && (item.accountId === account.id || item.otherId === account.id) && (!blockedOnly || item.blocked))
  if (!pair) return null
  const other = world.accounts.find((item) => item.id === (pair.accountId === account.id ? pair.otherId : pair.accountId))
  return step(other?.status === 'blocked' ? 'danger' : 'warning', 'mdi-vector-intersection', `Matches ${other?.status === 'blocked' ? 'blocked ' : ''}${other?.name ?? 'another company'}, not checked`, 'Check', null, '/approvals?tab=checks')
}

export function nextStepOf(world: DeskWorld, account: DeskAccount, now: number): NextStep {
  const partner = account.role === 'partner'
  const verb = partner ? 'buying' : 'sending'
  if (account.status === 'blocked') return step('danger', 'mdi-cancel', `Blocked: nobody on the team can sign in.${statusNote(world, account, now)}`, 'Unblock', 'unblock', null, 'blocked')
  if (account.status === 'paused') return step('warning', 'mdi-pause-circle-outline', `${partner ? 'Paused: open orders take no leads.' : 'Paused: the API rejects their leads.'}${statusNote(world, account, now)}`, 'Resume', 'resume', null, 'paused')
  const risky = checkStep(world, account, true)
  if (risky) return risky
  if (account.status === 'invited') return step('info', 'mdi-email-outline', `Invitation not accepted for ${span(now - account.createdAt)}`, 'Resend', 'resend-invite', null, 'invited')

  const wallet = account.wallets.find((item) => item.direction === 'out' && item.state === 'pending')
  if (wallet) return step('warning', 'mdi-wallet-outline', 'Payout wallet is waiting for approval', 'Review', null, `/wallets?account=${account.id}&wallet=${wallet.id}`)

  const waiting = account.caps.filter((cap) => cap.status === 'pending')
  if (waiting.length) {
    const first = !account.caps.some((cap) => cap.status === 'approved')
    return step('warning', 'mdi-speedometer', first ? 'First cap request is waiting' : `${waiting.length === 1 ? 'A cap request is' : `${waiting.length} cap requests are`} waiting`, 'Review', null, '/approvals?tab=caps')
  }

  const matched = checkStep(world, account, false)
  if (matched) return matched

  if (partner && account.crm?.state === 'failing') return step('danger', 'mdi-lan-disconnect', 'The CRM is not accepting leads', 'Open CRM', 'integration', null, 'crm-failing')

  const runway = runwayDays(world, account)
  if (partner && runway !== null && runway < 1) {
    const hours = Math.round(runway * 24)
    return step('danger', 'mdi-cash-clock', account.balanceCents <= 0 ? 'No money on the balance' : `No money for tomorrow (≈ ${Math.max(1, hours)} h left)`, 'Ask for a top-up', 'ask-topup', null, 'low-balance')
  }
  if (partner && !account.crm && ['kyc', 'invited'].includes(account.stage)) return step('info', 'mdi-lan-pending', 'The CRM is not connected yet', 'Open CRM', 'integration')
  if (partner && account.balanceCents <= 0 && ['integration', 'first_order'].includes(account.stage)) return step('info', 'mdi-cash-plus', 'Waiting for the first top-up', 'Ask for a top-up', 'ask-topup')
  if (!partner && ['kyc', 'invited', 'api'].includes(account.stage) && account.api?.lastLeadAt === null) return step('info', 'mdi-key-outline', 'No test lead received yet', 'Open API', 'integration')

  const last = lastLeadOf(world, account)
  if (account.stage === 'stalled') return step('warning', 'mdi-history', `Stopped ${verb}${last === null ? '' : `, last ${partner ? 'purchase' : 'lead'} ${since(last, now)}`}`, 'Win back', 'set-fee')
  if (!partner && last !== null && now - last >= DAY) return step('warning', 'mdi-timer-sand', `No leads for ${span(now - last)}`, 'Check the API', 'integration', null, 'silent')
  return step('success', 'mdi-check-circle-outline', `All good: keep ${verb}`, '', null)
}

export interface StoryStep {
  stage: string
  title: string
  at: number
  days: number
  by: string
  note: string
  current: boolean
}

export function storyOf(account: DeskAccount, stages: DeskStage[], now: number): StoryStep[] {
  const moves = [...account.stageHistory].sort((left, right) => left.at - right.at)
  const list = moves.length ? moves : [{ stage: account.stage, at: account.stageSince || account.createdAt, by: '', note: '' }]
  const title = (id: string): string => stages.find((stage) => stage.id === id)?.title ?? id
  return list.map((move, index) => {
    const end = list[index + 1]?.at ?? now
    return {
      stage: move.stage,
      title: title(move.stage),
      at: move.at,
      days: Math.max(0, Math.floor((end - move.at) / DAY)),
      by: move.by,
      note: move.note,
      current: index === list.length - 1,
    }
  })
}

const DECISIONS_SHOWN = 10

export interface DecidedCap {
  cap: DeskCap
  asked: number | null
}

export function decidedCaps(world: DeskWorld, account: DeskAccount): DecidedCap[] {
  const decisions = world.activity.filter((entry: DeskActivity) => entry.target?.id === account.id && entry.changes.some((change) => change.field === 'Cap per day'))
  return account.caps
    .filter((cap) => cap.status !== 'pending' && cap.decidedBy !== null)
    .sort((left, right) => (right.decidedAt ?? right.requestedAt) - (left.decidedAt ?? left.requestedAt))
    .slice(0, DECISIONS_SHOWN)
    .map((cap) => {
      const entry = decisions.find((item) => item.text.includes(`${cap.country} ${cap.vertical} ${cap.model}`))
      const change = entry?.changes.find((item) => item.field === 'Cap per day')
      return { cap, asked: change ? Number(change.from) : null }
    })
}

export function decidedWallets(account: DeskAccount): DeskWallet[] {
  return account.wallets.filter((wallet) => wallet.direction === 'out' && wallet.state !== 'pending')
}

export function checksOf(world: DeskWorld, account: DeskAccount): { check: DeskCheck, otherId: string }[] {
  return world.checks
    .filter((check) => check.key.split(':').includes(account.id))
    .map((check) => ({ check, otherId: check.key.split(':').find((id) => id !== account.id) ?? account.id }))
    .sort((left, right) => right.check.at - left.check.at)
}
