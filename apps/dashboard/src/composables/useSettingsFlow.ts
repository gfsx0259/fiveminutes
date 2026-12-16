import { computed, ref } from 'vue'
import { identityReauthUrl, reauthUrl } from '@/host'
import {
  fetchSettingsFlow,
  updateIdentitySettings,
  type IdentityError,
  type IdentitySettingsUpdate,
  type SettingsFlow,
} from '@/identity'

/** The settings flow a person leaves to sign in again, and whether the authenticator setup was open in it. */
interface PausedFlow {
  flowId: string
  settingUp: boolean
}

const PAUSED_FLOW = 'rider.account.paused-flow'

function takePausedFlow(): PausedFlow | null {
  const raw = window.sessionStorage.getItem(PAUSED_FLOW)
  window.sessionStorage.removeItem(PAUSED_FLOW)
  try {
    const paused = JSON.parse(raw ?? 'null') as PausedFlow | null
    return typeof paused?.flowId === 'string' ? paused : null
  } catch {
    return null
  }
}

/**
 * The Kratos settings flow of one screen: the password and the authenticator app go through it.
 * `returnTo` is the address a fresh sign-in brings the person back to; the flow waits and is reopened there.
 */
export function useSettingsFlow(returnTo: () => string) {
  const flow = ref<SettingsFlow | null>(null)
  const totp = computed(() => flow.value?.totp ?? null)
  /** What to tell a person who is back from a sign-in in the middle of the authenticator setup. */
  const resumeNote = ref('')

  /** Opens the flow left for a sign-in, a new one otherwise. The same flow keeps the key the app already holds. */
  async function open(): Promise<void> {
    resumeNote.value = ''
    flow.value = null
    const paused = takePausedFlow()
    flow.value = await fetchSettingsFlow(returnTo(), paused?.flowId)
    if (!paused?.settingUp || flow.value.totp.enabled) return
    resumeNote.value = flow.value.flowId === paused.flowId
      ? 'Almost done. Enter the current code from the app to turn it on.'
      : 'The key has changed. Remove the earlier Rider entry from the app, scan this code and enter the new code.'
  }

  /** Sends one change to the flow and keeps the flow Kratos answers with. */
  async function change(update: IdentitySettingsUpdate): Promise<void> {
    const current = flow.value ?? await fetchSettingsFlow(returnTo())
    flow.value = await updateIdentitySettings({ flowId: current.flowId, csrfToken: current.csrfToken, ...update })
  }

  /**
   * Kratos asks for a fresh sign-in before a security change. Sends the person there and tells whether it did.
   * `settingUp` says the authenticator setup is open, so the way back shows it again.
   */
  function signInAgain(err: unknown, settingUp: boolean): boolean {
    const identity = err as IdentityError
    if (!identity?.reauth) {
      return false
    }
    if (flow.value?.flowId) {
      const paused: PausedFlow = { flowId: flow.value.flowId, settingUp }
      window.sessionStorage.setItem(PAUSED_FLOW, JSON.stringify(paused))
    }
    window.location.href = identity.redirectBrowserTo
      ? identityReauthUrl(window.location.hostname, identity.redirectBrowserTo)
      : reauthUrl(window.location.hostname, returnTo())
    return true
  }

  return { totp, resumeNote, open, change, signInAgain }
}
