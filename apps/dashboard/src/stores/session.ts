import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { apiDelete, apiPost } from '@/api'
import { apiOrigin, cabinetOrigin } from '@/host'
import type { ShelfAgePolicy } from '@/stores/market'
import { pagePermissions, TEAM_PATH, WALLET_PATHS, type TeamBudget, type TeamPermission } from '@/team'

export interface Organization {
  id: string
  name: string
  apex: string
  markupPercent?: number
  balanceCents?: number | null
  shelfAgePolicy?: ShelfAgePolicy
  rotationAxes?: string[]
}

export interface AppUser {
  id: string
  email: string
  role: string
  permissions: TeamPermission[]
  balanceCents?: number | null
  /** A buyer's first test lead; null until the integration is proven, absent for other roles. */
  integrationCompletedAt?: string | null
  organization: Organization | null
}

export interface ImpersonationState {
  active: boolean
  actor: { id: string; email: string }
}

export interface SessionPayload {
  session: Record<string, unknown>
  user: AppUser | null
  member?: { id: string; email: string; teamId: string | null; teamPath: string[] } | null
  budget?: TeamBudget | null
  impersonation?: ImpersonationState | null
  /** The code from an authenticator app: whether this sign-in passed it and whether the role works only with it. */
  secondFactor?: { passed: boolean; mandatory: boolean }
}

export const useSessionStore = defineStore('session', () => {
  const payload = ref<SessionPayload | null>(null)
  const missing = ref(false)
  /** The password is accepted and the code from the authenticator app is still awaited. */
  const codeAwaited = ref(false)
  const loading = ref(true)
  const error = ref('')
  const permissions = computed(() => new Set<string>(payload.value?.user?.permissions ?? []))
  const isPartner = computed(() => payload.value?.user?.role === 'partner')
  const hasTeams = computed(() => payload.value?.user?.role === 'partner' || payload.value?.user?.role === 'buyer')
  const isTeamScoped = computed(() => Boolean(payload.value?.member?.teamId))
  /** The role works only with a second factor and this person has not set it up: the setup stands in place of the cabinet. */
  const owesSecondFactor = computed(() => {
    const factor = payload.value?.secondFactor
    return Boolean(factor?.mandatory && !factor.passed)
  })

  const spend = computed((): { label: string; cents: number; team: boolean } | null => {
    const budget = payload.value?.budget
    if (budget && budget.leftCents !== null) {
      return { label: `${budget.teamName} budget left`, cents: budget.leftCents, team: true }
    }
    const balance = payload.value?.user?.balanceCents
    return typeof balance === 'number' ? { label: 'Your balance', cents: balance, team: false } : null
  })

  function can(permission: TeamPermission): boolean {
    return permissions.value.has(permission)
  }

  function canOpen(path: string): boolean {
    if (path === TEAM_PATH) {
      return hasTeams.value
    }
    if (WALLET_PATHS.includes(path) && isTeamScoped.value) {
      return false
    }
    const permissions = pagePermissions(path)
    return permissions.length === 0 || permissions.some(can)
  }

  /** The cabinet learns of a finished setup here, so the menu stops asking for it without a reload. */
  function markIntegrated(at: string): void {
    if (payload.value?.user) {
      payload.value.user.integrationCompletedAt = at
    }
  }

  async function signedOut(response: Response): Promise<void> {
    const body = await response.json().catch(() => null) as { secondFactorPending?: boolean } | null
    codeAwaited.value = body?.secondFactorPending === true
    missing.value = true
    payload.value = null
  }

  async function load(): Promise<void> {
    loading.value = true
    missing.value = false
    codeAwaited.value = false
    error.value = ''
    try {
      const response = await fetch(`${apiOrigin(window.location.hostname)}/session`, {
        credentials: 'include',
      })
      if (response.status === 401) {
        await signedOut(response)
        return
      }
      if (!response.ok) {
        error.value = 'We could not open your cabinet. Sign in again to continue.'
        return
      }
      payload.value = await response.json() as SessionPayload
    } catch {
      error.value = 'We could not open your cabinet. Sign in again to continue.'
    } finally {
      loading.value = false
    }
  }

  let refreshedAt = 0

  async function refresh(): Promise<void> {
    if (!payload.value || loading.value || Date.now() - refreshedAt < 15_000) {
      return
    }
    refreshedAt = Date.now()
    try {
      const response = await fetch(`${apiOrigin(window.location.hostname)}/session`, { credentials: 'include' })
      if (response.status === 401) {
        await signedOut(response)
        return
      }
      if (response.ok) {
        payload.value = await response.json() as SessionPayload
      }
    } catch {
      refreshedAt = 0
    }
  }

  async function startImpersonation(
    userId: string,
    role?: string,
    options?: { redirect?: boolean },
  ): Promise<void> {
    await apiPost('/impersonate', { userId })
    await load()
    if (options?.redirect === false) {
      return
    }
    const nextRole = role ?? payload.value?.user?.role ?? 'partner'
    window.location.href = cabinetOrigin(window.location.hostname, nextRole)
  }

  async function stopImpersonation(): Promise<void> {
    await apiDelete('/impersonate')
    await load()
    window.location.href = `${cabinetOrigin(window.location.hostname, 'admin')}/companies`
  }

  return { payload, missing, codeAwaited, loading, error, isPartner, hasTeams, isTeamScoped, owesSecondFactor, spend, can, canOpen, markIntegrated, load, refresh, startImpersonation, stopImpersonation }
})
