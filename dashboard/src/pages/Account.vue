<template>
  <section class="profile-page cabinet-page">
    <header class="profile-page__heading">
      <h1>User settings</h1>
      <p>Manage your account and security</p>
    </header>

    <div v-if="loadError" class="profile-load-error profile-card" role="alert">
      <p>{{ loadError }}</p>
      <UiButton size="sm" variant="outline" @click="reloadAll">Retry</UiButton>
    </div>

    <div class="profile-layout">
      <aside class="profile-summary">
        <div class="profile-summary__identity">
          <span class="profile-summary__avatar" aria-hidden="true">{{ initials }}</span>
          <strong>{{ email }}</strong>
          <span>{{ accountLine }}</span>
          <span class="profile-role">{{ roleName(role) || role }}</span>
        </div>
        <button type="button" class="profile-logout" @click="emitLogout">
          Logout
        </button>
      </aside>

      <div class="profile-settings">
        <div class="profile-settings__panels">
        <section id="profile-details" class="profile-card" tabindex="-1">
          <header class="profile-card__header">
            <v-icon icon="mdi-account-outline" size="26" />
            <div>
              <h2>Profile</h2>
              <p>Your name, time zone and the e-mails you get</p>
            </div>
          </header>
          <form @submit.prevent="saveProfile">
            <UiField label="Name">
              <UiInput v-model="profileName" placeholder="Your name" :disabled="!profile.editable || profileBusy" />
            </UiField>
            <UiField label="Time zone" class="profile-field">
              <UiSelect v-model="profileZone" :items="zoneItems" searchable search-placeholder="Search time zone" :disabled="!profile.editable || profileBusy" />
            </UiField>
            <div class="profile-mail">
              <strong>E-mails</strong>
              <div v-for="topic in mailTopics" :key="topic.key" class="profile-mail__row">
                <span>
                  {{ topic.title }}
                  <small>{{ topic.hint }}</small>
                </span>
                <UiSwitch v-model="profileMail[topic.key]" :aria-label="topic.title" :disabled="!profile.editable || profileBusy" />
              </div>
            </div>
            <p v-if="profileError" class="profile-error">{{ profileError }}</p>
            <p v-if="!profile.editable && profileLoaded" class="profile-mail__note">Only the account owner changes these settings.</p>
            <div class="profile-form-row" style="margin-top: 14px; justify-content: flex-end">
              <UiButton type="submit" :loading="profileBusy" :disabled="profileBusy || !profile.editable">Save</UiButton>
            </div>
          </form>
        </section>

        <section id="profile-security" class="profile-card" tabindex="-1">
          <header class="profile-card__header">
            <v-icon icon="mdi-lock-outline" size="26" />
            <div>
              <h2>Change password</h2>
              <p>Modify your password</p>
            </div>
          </header>
          <form @submit.prevent="savePassword">
            <UiField label="Password" :error="passwordError || undefined">
              <div class="profile-password-wrap">
                <UiInput
                  v-model="password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="Enter your password"
                  :disabled="passwordBusy"
                />
                <button
                  type="button"
                  class="profile-password-toggle"
                  :aria-label="showPassword ? 'Hide password' : 'Show password'"
                  @click="showPassword = !showPassword"
                >
                  <v-icon :icon="showPassword ? 'mdi-eye-off' : 'mdi-eye'" size="19" />
                </button>
              </div>
            </UiField>
            <div class="profile-form-row" style="margin-top: 14px; justify-content: flex-end">
              <UiButton type="submit" :loading="passwordBusy" :disabled="passwordBusy || !password">
                Save
              </UiButton>
            </div>
          </form>
        </section>

        <section
          id="profile-second-factor"
          class="profile-card"
          tabindex="-1"
          data-inspect="account.second-factor"
        >
          <header class="profile-card__header">
            <v-icon icon="mdi-shield-key-outline" size="26" />
            <div>
              <h2>Two-factor authentication</h2>
              <p>A code from an authenticator app on top of your password</p>
            </div>
            <span
              v-if="totp"
              class="profile-totp__state"
              :class="totp.enabled ? 'profile-totp__state--on' : 'profile-totp__state--off'"
              data-inspect="account.second-factor.state"
            >
              {{ totp.enabled ? 'On' : 'Off' }}
            </span>
          </header>

          <p v-if="!totp" class="profile-loading" role="status">
            <v-progress-circular indeterminate size="18" width="2" />
            Loading…
          </p>

          <div v-else-if="totp.enabled" class="profile-totp__summary">
            <p>
              <strong>Two-factor authentication is on.</strong>
              Every sign-in asks for a code from your authenticator app.
            </p>
            <small v-if="factorMandatory">Admins keep it on.</small>
            <UiButton v-else variant="outline" :disabled="totpBusy" @click="confirmTurnOffTotp">Turn off</UiButton>
          </div>

          <div v-else-if="!settingUp" class="profile-totp__summary">
            <p>
              <strong>Two-factor authentication is off.</strong>
              Sign-in asks for the password only.
            </p>
            <UiButton @click="startSetup">Set up</UiButton>
          </div>

          <TotpEnrollment
            v-else
            :totp="totp"
            :busy="totpBusy"
            :error="totpError"
            :note="resumeNote"
            cancellable
            @confirm="turnOnTotp"
            @cancel="cancelSetup"
          />

          <RecoveryCodes v-if="totp?.enabled" />
        </section>

        <section id="profile-sessions" class="profile-card" tabindex="-1">
          <header class="profile-card__header">
            <v-icon icon="mdi-monitor" size="26" />
            <div>
              <h2>Active sessions</h2>
              <p>Devices and browsers currently signed in to your account</p>
            </div>
          </header>

          <p v-if="sessionsLoading" class="profile-loading" role="status">
            <v-progress-circular indeterminate size="18" width="2" />
            Loading sessions…
          </p>

          <template v-else>
            <div class="profile-sessions-table-wrap">
              <table class="profile-sessions-table">
                <thead>
                  <tr>
                    <th>Device</th>
                    <th>Location</th>
                    <th>IP</th>
                    <th>Last active</th>
                    <th><span class="sr-only">Actions</span></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="row in sessions" :key="row.id">
                    <td data-label="Device">
                      <span class="profile-device">
                        <v-icon :icon="deviceIcon(row.kind)" size="20" />
                        <span>{{ row.device }} · {{ row.browser }}</span>
                        <span v-if="row.current" class="profile-current-badge">Current session</span>
                      </span>
                    </td>
                    <td data-label="Location">{{ row.location || 'Unknown location' }}</td>
                    <td data-label="IP">{{ row.ip || '—' }}</td>
                    <td data-label="Last active">
                      <time :datetime="row.lastActive">{{ sessionWhen(row.lastActive) }}</time>
                    </td>
                    <td data-label="Actions">
                      <div class="profile-session-actions">
                        <UiButton
                          variant="ghost"
                          size="sm"
                          :title="row.current ? 'Log out current session' : 'Terminate session'"
                          @click="confirmRevoke(row)"
                        >
                          <v-icon icon="mdi-logout" size="18" />
                        </UiButton>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
              <p v-if="!sessions.length" class="profile-empty">No active sessions found.</p>
            </div>
            <div class="profile-session-footer">
              <small>Terminate sessions you no longer recognize.</small>
              <UiButton
                variant="ghost"
                size="sm"
                :disabled="!otherSessions || sessionsBusy"
                @click="confirmRevokeOthers"
              >
                Log out all other sessions
              </UiButton>
            </div>
          </template>
        </section>
        </div>
      </div>
    </div>

    <v-dialog v-model="confirmOpen" max-width="460">
      <v-card class="pa-5">
        <v-card-title class="text-h6">{{ confirmTitle }}</v-card-title>
        <v-card-text>{{ confirmText }}</v-card-text>
        <p v-if="confirmError" class="profile-error">{{ confirmError }}</p>
        <v-card-actions class="justify-end ga-2">
          <UiButton variant="outline" :disabled="confirmBusy" @click="confirmOpen = false">Cancel</UiButton>
          <UiButton :loading="confirmBusy" @click="runConfirm">Confirm</UiButton>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </section>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import RecoveryCodes from '@/components/RecoveryCodes.vue'
import TotpEnrollment from '@/components/TotpEnrollment.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiSwitch from '@/components/ui/UiSwitch.vue'
import { apiPut, api } from '@/api'
import { roleName } from '@/roles'
import { browserTimeZone, timeZoneOptions } from '@/timezones'
import {
  listIdentitySessions,
  revokeIdentitySession,
  revokeOtherIdentitySessions,
  sessionWhen,
  type IdentitySession,
} from '@/identity'
import { logout } from '@/host'
import { useSettingsFlow } from '@/composables/useSettingsFlow'
import { showToast } from '@/composables/useToast'
import { useSessionStore } from '@/stores/session'

type ConfirmKind = 'session' | 'others' | 'totp'

const session = useSessionStore()
const { totp, resumeNote, open, change, signInAgain } = useSettingsFlow(() => `${window.location.origin}/account`)

const loadError = ref('')
const sessions = ref<IdentitySession[]>([])
const sessionsLoading = ref(true)
const sessionsBusy = ref(false)

const email = computed(() => session.payload?.user?.email ?? '')
const role = computed(() => session.payload?.user?.role ?? '')
const accountLine = computed(() => {
  const user = session.payload?.user
  const title = roleName(role.value) || role.value
  if (!user?.organization) return title
  return `${title} · ${user.organization.name}`
})

interface ProfilePayload {
  name: string
  timezone: string
  mail: Record<string, boolean>
  editable: boolean
}

const mailTopics = [
  { key: 'money', title: 'Money', hint: 'Top-ups, payouts, balance changes' },
  { key: 'orders', title: 'Orders and deliveries', hint: 'Stopped orders, CRM failures' },
  { key: 'decisions', title: 'Decisions', hint: 'Offers, wallets, account status' },
]
const profile = reactive({ editable: false })
const profileLoaded = ref(false)
const profileName = ref('')
const profileZone = ref(browserTimeZone())
const profileMail = reactive<Record<string, boolean>>({ money: true, orders: true, decisions: true })
const profileBusy = ref(false)
const profileError = ref('')
const zoneItems = computed(() => timeZoneOptions(profileZone.value))

function applyProfile(payload: ProfilePayload): void {
  profileName.value = payload.name
  profileZone.value = payload.timezone
  Object.assign(profileMail, payload.mail)
  profile.editable = payload.editable
  profileLoaded.value = true
}

async function loadProfile(): Promise<void> {
  const response = await api('/profile')
  if (response.ok) {
    applyProfile(await response.json() as ProfilePayload)
  }
}

async function saveProfile(): Promise<void> {
  profileBusy.value = true
  profileError.value = ''
  try {
    applyProfile(await apiPut<ProfilePayload>('/profile', { name: profileName.value.trim(), timezone: profileZone.value, mail: { ...profileMail } }))
    showToast('Profile saved')
  } catch (err) {
    profileError.value = err instanceof Error ? err.message : 'The profile was not saved'
  } finally {
    profileBusy.value = false
  }
}

const initials = computed(() => {
  const local = email.value.split('@')[0] ?? ''
  const parts = local.split(/[._-]/).filter(Boolean)
  const letters = `${parts[0]?.[0] ?? ''}${parts[1]?.[0] ?? ''}`
  return (letters || local.slice(0, 2) || 'R').toUpperCase()
})

const otherSessions = computed(() => sessions.value.filter((row) => !row.current).length)

const factorMandatory = computed(() => session.payload?.secondFactor?.mandatory === true)
const totpBusy = ref(false)
const totpError = ref('')
/** The QR code and the code field show up on request. */
const settingUp = ref(false)

const password = ref('')
const passwordBusy = ref(false)
const passwordError = ref('')
const showPassword = ref(false)

const confirmOpen = ref(false)
const confirmBusy = ref(false)
const confirmError = ref('')
const confirmTitle = ref('')
const confirmText = ref('')
const confirmKind = ref<ConfirmKind>('session')
const confirmTarget = ref<IdentitySession | null>(null)

function deviceIcon(kind: IdentitySession['kind']): string {
  if (kind === 'phone') return 'mdi-cellphone'
  if (kind === 'laptop') return 'mdi-laptop'
  return 'mdi-monitor'
}

function emitLogout() {
  logout(window.location.hostname)
}

/** A fresh sign-in is on the way; the setup, when it is open, shows up again on the way back. */
function handleIdentityError(err: unknown): boolean {
  return signInAgain(err, settingUp.value && !totp.value?.enabled)
}

function startSetup() {
  totpError.value = ''
  settingUp.value = true
}

function cancelSetup() {
  settingUp.value = false
  resumeNote.value = ''
  totpError.value = ''
}

async function turnOnTotp(code: string) {
  totpError.value = ''
  totpBusy.value = true
  try {
    await change({ method: 'totp', code })
    cancelSetup()
    showToast('Two-factor authentication is on')
  } catch (err) {
    if (!handleIdentityError(err)) {
      totpError.value = err instanceof Error ? err.message : 'Could not turn on two-factor authentication'
    }
  } finally {
    totpBusy.value = false
  }
}

function confirmTurnOffTotp() {
  confirmKind.value = 'totp'
  confirmTarget.value = null
  confirmTitle.value = 'Turn off two-factor authentication?'
  confirmText.value = 'Sign-in will ask for the password only.'
  confirmError.value = ''
  confirmOpen.value = true
}

async function savePassword() {
  passwordError.value = ''
  if (!password.value) {
    passwordError.value = 'Enter a new password.'
    return
  }
  passwordBusy.value = true
  try {
    await change({ method: 'password', password: password.value })
    password.value = ''
    showToast('Password updated')
  } catch (err) {
    if (!handleIdentityError(err)) {
      passwordError.value = err instanceof Error ? err.message : 'Could not update password'
    }
  } finally {
    passwordBusy.value = false
  }
}

async function loadSessions() {
  sessionsLoading.value = true
  try {
    sessions.value = await listIdentitySessions()
  } catch (err) {
    loadError.value = err instanceof Error ? err.message : 'Sessions could not be loaded'
  } finally {
    sessionsLoading.value = false
  }
}

async function reloadAll() {
  loadError.value = ''
  try {
    await open()
    settingUp.value = resumeNote.value !== ''
    await loadSessions()
  } catch (err) {
    loadError.value = err instanceof Error ? err.message : 'Could not load account settings'
  }
}

function confirmRevoke(row: IdentitySession) {
  confirmKind.value = 'session'
  confirmTarget.value = row
  confirmTitle.value = row.current ? 'Log out current session?' : 'Terminate session?'
  confirmText.value = row.current
    ? 'You will be signed out on this device.'
    : `${row.device} · ${row.browser} will be signed out.`
  confirmError.value = ''
  confirmOpen.value = true
}

function confirmRevokeOthers() {
  confirmKind.value = 'others'
  confirmTarget.value = null
  confirmTitle.value = 'Log out all other sessions?'
  confirmText.value = `${otherSessions.value} other session(s) will be removed; this one stays active.`
  confirmError.value = ''
  confirmOpen.value = true
}

async function runConfirm() {
  confirmBusy.value = true
  confirmError.value = ''
  sessionsBusy.value = true
  try {
    if (confirmKind.value === 'totp') {
      await change({ method: 'totp_unlink' })
      showToast('Two-factor authentication is off')
      confirmOpen.value = false
      return
    }
    if (confirmKind.value === 'others') {
      const count = await revokeOtherIdentitySessions()
      await loadSessions()
      showToast(`Removed ${count} session(s)`)
      confirmOpen.value = false
      return
    }
    const target = confirmTarget.value
    if (!target) return
    await revokeIdentitySession(target.id)
    if (target.current) {
      emitLogout()
      return
    }
    await loadSessions()
    showToast('Session terminated')
    confirmOpen.value = false
  } catch (err) {
    if (!handleIdentityError(err)) {
      confirmError.value = err instanceof Error ? err.message : 'Action failed'
    }
  } finally {
    confirmBusy.value = false
    sessionsBusy.value = false
  }
}

onMounted(() => {
  void reloadAll()
  void loadProfile()
})
</script>

<style scoped>
.profile-mail {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 16px;
}

.profile-mail__row {
  align-items: center;
  border-top: 1px solid var(--lm-lavender);
  display: flex;
  gap: 16px;
  justify-content: space-between;
  padding: 10px 0;
}

.profile-mail__row small {
  color: var(--lm-muted);
  display: block;
  font-size: 12px;
}

.profile-mail__note {
  color: var(--lm-muted);
  font-size: 12.5px;
  margin: 8px 0 0;
}

.profile-field {
  margin-top: 12px;
}

.profile-password-wrap {
  position: relative;
}

.profile-password-wrap .ui-input {
  padding-right: 40px;
}

.profile-password-toggle {
  align-items: center;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: #2a1e62;
  cursor: pointer;
  display: flex;
  height: 34px;
  justify-content: center;
  padding: 0;
  position: absolute;
  right: 2px;
  top: 2px;
  width: 34px;
}

.profile-password-toggle:hover {
  background: #f7f4ff;
}

.profile-password-toggle:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 1px;
}

.sr-only {
  border: 0;
  clip: rect(0, 0, 0, 0);
  height: 1px;
  margin: -1px;
  overflow: hidden;
  padding: 0;
  position: absolute;
  white-space: nowrap;
  width: 1px;
}
</style>