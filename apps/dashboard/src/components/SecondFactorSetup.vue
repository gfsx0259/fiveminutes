<template>
  <v-card flat border class="factor-setup" data-inspect="second-factor.setup">
    <header class="factor-setup__head">
      <span class="factor-setup__shield" aria-hidden="true"><v-icon icon="mdi-shield-lock" size="34" /></span>
      <h1>Two-factor authentication is required</h1>
      <p>
        We are raising the security of Rider. You are signed in as <strong>{{ email }}</strong>,
        and your role needs a second factor. It takes about a minute.
      </p>
    </header>

    <div class="factor-setup__body">
      <ol class="factor-setup__rail" aria-label="Setup steps">
        <li
          v-for="item in STEPS"
          :key="item.n"
          class="rail"
          :class="{ 'rail--done': step > item.n, 'rail--current': step === item.n }"
          :aria-current="step === item.n ? 'step' : undefined"
        >
          <button type="button" class="rail__btn" :disabled="step <= item.n || busy || enrolled" @click="step = item.n">
            <span class="rail__dot" aria-hidden="true">
              <v-icon v-if="step > item.n" icon="mdi-check" size="16" />
              <template v-else>{{ item.n }}</template>
            </span>
            <span class="rail__title">{{ item.title }}</span>
          </button>
        </li>
      </ol>

      <section class="factor-setup__pane" aria-live="polite">
        <div v-if="loadError" class="profile-load-error" role="alert">
          <p>{{ loadError }}</p>
          <UiButton size="sm" variant="outline" @click="load">Retry</UiButton>
        </div>
        <p v-else-if="!totp" class="profile-loading" role="status">
          <v-progress-circular indeterminate size="18" width="2" />
          Loading…
        </p>

        <template v-else-if="step === 1">
          <h2>Step 1. Install an app</h2>
          <p class="pane__lead">Use any app that makes one-time codes. If you have none, pick one of these:</p>
          <ul class="apps">
            <li v-for="app in APPS" :key="app.name">
              <a :href="app.url" target="_blank" rel="noopener noreferrer" class="app">
                <img :src="app.icon" alt="" width="32" height="32" class="app__icon">
                <span class="app__name">{{ app.name }}</span>
                <v-icon icon="mdi-open-in-new" size="18" class="app__open" />
              </a>
            </li>
          </ul>
          <div class="pane__actions">
            <UiButton class="pane__primary" @click="step = 2">I installed the app</UiButton>
          </div>
        </template>

        <template v-else-if="step === 2">
          <h2>Step 2. Scan the QR code</h2>
          <p class="pane__lead">In the app, add an account and point the camera at this code. It works only for your Rider account.</p>
          <div class="scan">
            <img v-if="totp.qr" class="scan__qr" :src="totp.qr" alt="QR code for the authenticator app" width="176" height="176">
            <div class="scan__manual">
              <button type="button" class="scan__toggle" :aria-expanded="manual" @click="manual = !manual">
                <v-icon :icon="manual ? 'mdi-chevron-down' : 'mdi-chevron-right'" size="18" />
                Cannot scan? Type the key by hand
              </button>
              <span v-if="manual" class="scan__key">
                <code>{{ key }}</code>
                <button type="button" class="scan__copy" aria-label="Copy the key" @click="copyKey">
                  <v-icon icon="mdi-content-copy" size="15" />
                </button>
              </span>
            </div>
          </div>
          <div class="pane__actions">
            <UiButton variant="outline" @click="step = 1">Back</UiButton>
            <UiButton class="pane__primary" @click="step = 3">I scanned the code</UiButton>
          </div>
        </template>

        <template v-else-if="step === 3">
          <h2>Step 3. Enter the code</h2>
          <p class="pane__lead">Type the 6-digit code the app shows now. When it checks out, two-factor turns on.</p>
          <p v-if="resumeNote" class="pane__note" role="status">
            <v-icon icon="mdi-information-outline" size="18" />
            {{ resumeNote }}
          </p>
          <form class="confirm" @submit.prevent="confirm">
            <div class="confirm__code">
              <UiOtpInput
                v-model="code"
                label="Code from the app"
                autofocus
                :disabled="busy"
                :invalid="Boolean(complaint || error)"
              />
              <p v-if="complaint || error" class="confirm__error" role="alert">{{ complaint || error }}</p>
            </div>
            <div class="pane__actions">
              <UiButton type="button" variant="outline" :disabled="busy" @click="step = 2">Back</UiButton>
              <UiButton class="pane__primary" type="submit" :loading="busy" :disabled="busy || code.length < 6">Verify code</UiButton>
            </div>
          </form>
        </template>

        <template v-else>
          <h2>Step 4. Keep recovery codes</h2>
          <p class="pane__lead">Two-factor authentication is on. Create recovery codes now: they open your account if the phone is lost.</p>
          <RecoveryCodes :return-to="returnTo" />
          <div class="pane__actions">
            <UiButton class="pane__primary" :loading="busy" @click="finish">Open the cabinet</UiButton>
          </div>
        </template>
      </section>
    </div>

    <footer class="factor-setup__footer">
      <button type="button" class="factor-setup__logout" @click="signOut">Log out</button>
    </footer>
  </v-card>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import authyIcon from '@/assets/authenticators/authy.png'
import googleIcon from '@/assets/authenticators/google.svg'
import microsoftIcon from '@/assets/authenticators/microsoft.png'
import UiButton from '@/components/ui/UiButton.vue'
import RecoveryCodes from '@/components/RecoveryCodes.vue'
import UiOtpInput from '@/components/ui/UiOtpInput.vue'
import { useSettingsFlow } from '@/composables/useSettingsFlow'
import { showToast } from '@/composables/useToast'
import { copyText } from '@/copyText'
import { logout } from '@/host'
import { useSessionStore } from '@/stores/session'

/**
 * The last step of a sign-in for a role that works only with a second factor.
 * It stands in place of the cabinet until the authenticator app is set up:
 * pick an app, scan the code, type the first code.
 */
const STEPS = [
  { n: 1, title: 'Install an authenticator app' },
  { n: 2, title: 'Scan the QR code' },
  { n: 3, title: 'Enter the code and turn on' },
  { n: 4, title: 'Keep recovery codes' },
]

const APPS = [
  { name: 'Google Authenticator', icon: googleIcon, url: 'https://support.google.com/accounts/answer/1066447' },
  { name: 'Microsoft Authenticator', icon: microsoftIcon, url: 'https://www.microsoft.com/en-us/security/mobile-authenticator-app' },
  { name: 'Authy', icon: authyIcon, url: 'https://authy.com/download/' },
]

const session = useSessionStore()
// A fresh sign-in brings the person back to the page they were opening.
const returnTo = window.location.href
const { totp, resumeNote, open, change, signInAgain } = useSettingsFlow(() => returnTo)

const email = computed(() => session.payload?.user?.email ?? '')
/** The key in groups of four: easier to type into the app by hand. */
const key = computed(() => totp.value?.secret?.match(/.{1,4}/g)?.join(' ') ?? '')
const step = ref(1)
const enrolled = ref(false)
/** The key for typing by hand stays folded: most people scan. */
const manual = ref(false)
const code = ref('')
const complaint = ref('')
const loadError = ref('')
const busy = ref(false)
const error = ref('')

// A new try starts clean: the red boxes and the message go away with the first change.
watch(code, () => {
  complaint.value = ''
  error.value = ''
})

// Back from a new sign-in the app is already set up: only the code is left.
watch(resumeNote, (note) => {
  if (note !== '') step.value = 3
})

async function load() {
  loadError.value = ''
  try {
    await open()
  } catch (err) {
    loadError.value = err instanceof Error ? err.message : 'Could not load the setup'
  }
}

async function copyKey() {
  if (totp.value?.secret && await copyText(totp.value.secret)) {
    showToast('Key copied')
  }
}

function confirm() {
  const digits = code.value.replace(/\s/g, '')
  if (!/^\d{6}$/.test(digits)) {
    complaint.value = 'Enter the 6 digits the app shows.'
    return
  }
  complaint.value = ''
  void turnOn(digits)
}

async function turnOn(digits: string) {
  error.value = ''
  busy.value = true
  try {
    await change({ method: 'totp', code: digits })
    showToast('Two-factor authentication is on')
    enrolled.value = true
    step.value = 4
  } catch (err) {
    if (!signInAgain(err, true)) {
      error.value = err instanceof Error ? err.message : 'Could not turn on two-factor authentication'
    }
  } finally {
    busy.value = false
  }
}

async function finish() {
  busy.value = true
  try {
    await session.load()
  } finally {
    busy.value = false
  }
}

function signOut() {
  logout(window.location.hostname)
}

onMounted(() => {
  void load()
})
</script>

<style scoped>
/* Glass: the card shows the dark gradient of the page through a blur. The tokens below turn the text and lines light for everything inside. */
.factor-setup {
  --lm-foreground: #fff;
  --lm-muted: #b9bdde;
  --lm-border: rgb(255 255 255 / 14%);
  background: rgb(255 255 255 / 8%) !important;
  backdrop-filter: blur(24px) saturate(150%);
  border-color: rgb(255 255 255 / 20%) !important;
  border-radius: var(--lm-radius);
  box-shadow: 0 24px 80px rgb(8 6 30 / 45%), inset 0 1px 0 rgb(255 255 255 / 16%) !important;
  color: #fff;
  overflow: hidden;
}

/* The main button is light: a violet one would melt into the violet glass. */
.factor-setup :deep(.ui-btn--primary) {
  background: #fff !important;
  box-shadow: 0 6px 24px rgb(8 6 30 / 35%), 0 0 0 1px rgb(255 255 255 / 40%) !important;
  color: #2a1e62 !important;
}

.factor-setup :deep(.ui-btn--primary:hover) {
  background: #f1eeff !important;
}

.factor-setup :deep(.ui-btn--primary.v-btn--disabled) {
  background: rgb(255 255 255 / 12%) !important;
  box-shadow: none !important;
  color: rgb(255 255 255 / 45%) !important;
  opacity: 1;
}

.factor-setup :deep(.ui-btn--outline) {
  background: rgb(255 255 255 / 6%) !important;
  border-color: rgb(255 255 255 / 34%) !important;
  color: #fff !important;
}

.factor-setup :deep(.ui-btn--outline:hover) {
  background: rgb(255 255 255 / 14%) !important;
}

.factor-setup :deep(.otp__box) {
  background: rgb(255 255 255 / 8%);
  border-color: rgb(255 255 255 / 24%);
}

.factor-setup :deep(.otp__box--filled) {
  background: rgb(255 255 255 / 16%);
  border-color: #a89cff;
}

.factor-setup :deep(.otp__box--invalid) {
  background: rgb(229 72 77 / 16%);
  border-color: #ff7a80;
}

.factor-setup :deep(.otp__box::placeholder) {
  color: rgb(255 255 255 / 30%);
}

.factor-setup__head {
  display: grid;
  gap: 8px;
  justify-items: center;
  padding: 32px 32px 24px;
  text-align: center;
}

.factor-setup__head h1 {
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -0.3px;
  margin: 8px 0 0;
}

.factor-setup__head p {
  color: var(--lm-muted);
  font-size: 14px;
  line-height: 1.6;
  margin: 0;
  max-width: 520px;
}

.factor-setup__head strong {
  color: var(--lm-foreground);
}

/* A gold tile, like the badges of the project. */
.factor-setup__shield {
  align-items: center;
  background: var(--yellow-soft);
  border-radius: 50%;
  box-shadow: 0 0 0 8px rgb(255 214 120 / 14%), 0 8px 32px rgb(224 169 58 / 35%);
  color: var(--yellow-strong);
  display: grid;
  height: 68px;
  place-items: center;
  width: 68px;
}

.factor-setup__body {
  border-top: 1px solid var(--lm-border);
  display: grid;
  grid-template-columns: 220px minmax(0, 1fr);
}

.factor-setup__rail {
  border-right: 1px solid var(--lm-border);
  display: grid;
  align-content: start;
  gap: 4px;
  list-style: none;
  margin: 0;
  padding: 24px 16px 24px 24px;
}

.rail__btn {
  align-items: flex-start;
  background: transparent;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: default;
  display: flex;
  font: inherit;
  gap: 12px;
  padding: 8px 8px 8px 0;
  text-align: left;
  width: 100%;
}

.rail--done .rail__btn:not(:disabled) {
  cursor: pointer;
}

.rail__dot {
  align-items: center;
  background: rgb(255 255 255 / 8%);
  border: 2px solid rgb(255 255 255 / 26%);
  border-radius: 50%;
  display: grid;
  flex-shrink: 0;
  font-size: 13px;
  font-weight: 700;
  height: 28px;
  place-items: center;
  width: 28px;
}

.rail__title {
  font-size: 14px;
  font-weight: 600;
  line-height: 20px;
  padding-top: 4px;
}

.rail--current .rail__dot {
  background: var(--lm-primary);
  border-color: var(--lm-primary);
  color: #fff;
}

.rail--current .rail__title {
  color: #d3ccff;
}

/* The green of a finished step in the buyer cabinet. */
.rail--done .rail__dot {
  background: #1f9d6b;
  border-color: #1f9d6b;
  color: #fff;
}

.rail--done .rail__title {
  color: var(--lm-foreground);
}

.factor-setup__pane {
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-height: 445px;
  padding: 24px 32px 28px;
  text-align: center;
}

.factor-setup__pane h2 {
  font-size: 18px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.pane__lead {
  color: var(--lm-muted);
  font-size: 14px;
  line-height: 1.6;
  margin: 0;
}

/* The main button runs the full width of the content, so its edges line up with the list and the code above. */
.pane__actions {
  display: flex;
  gap: 10px;
  margin-top: auto;
  padding-top: 20px;
}

.pane__primary {
  flex: 1;
}

.pane__note {
  align-items: flex-start;
  justify-content: center;
  text-align: left;
  background: rgb(255 255 255 / 9%);
  border-radius: 10px;
  color: #d3ccff;
  display: flex;
  font-size: 13px;
  gap: 8px;
  margin: 0;
  padding: 10px 12px;
}

.apps {
  display: grid;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.app {
  align-items: center;
  background: rgb(255 255 255 / 6%);
  border: 1px solid rgb(255 255 255 / 18%);
  border-radius: 12px;
  color: var(--lm-foreground);
  display: flex;
  gap: 12px;
  padding: 10px 14px;
  text-decoration: none;
  transition: background 0.15s, border-color 0.15s;
}

.app:hover,
.app:focus-visible {
  background: rgb(255 255 255 / 14%);
  border-color: #a89cff;
  outline: none;
}

/* A white tile keeps every logo readable on the dark glass. */
.app__icon {
  background: #fff;
  border-radius: 8px;
  box-sizing: border-box;
  flex-shrink: 0;
  object-fit: contain;
  padding: 3px;
}

.app__name {
  flex: 1;
  text-align: left;
  font-size: 14px;
  font-weight: 600;
}

.app__open {
  color: var(--lm-muted);
}

.scan {
  align-items: center;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.scan__qr {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  flex-shrink: 0;
  padding: 6px;
}

.scan__manual {
  color: var(--lm-muted);
  display: grid;
  font-size: 13px;
  gap: 8px;
  justify-items: center;
  min-width: 0;
}

.scan__toggle {
  align-items: center;
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: #d3ccff;
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  gap: 2px;
  padding: 4px 8px 4px 4px;
}

.scan__toggle:hover {
  background: rgb(255 255 255 / 10%);
}

.scan__toggle:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 1px;
}

.scan__key {
  align-items: center;
  background: rgb(255 255 255 / 12%);
  border-radius: 8px;
  color: var(--lm-foreground);
  display: inline-flex;
  gap: 8px;
  padding: 4px 8px;
}

.scan__key code {
  font-size: 13px;
  letter-spacing: 0.5px;
  overflow-wrap: anywhere;
}

.scan__copy {
  background: transparent;
  border: 0;
  border-radius: 6px;
  color: #e0e2fb;
  cursor: pointer;
  display: inline-flex;
  padding: 2px;
}

.scan__copy:hover {
  background: rgb(255 255 255 / 16%);
}

.scan__copy:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 1px;
}

.confirm {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 12px;
}

/* The code sits in the middle of the free space between the text and the buttons. */
.confirm__code {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 12px;
  justify-content: center;
  /* The buttons keep 20px of their own above them: the same on this side, so the code is centred between text and buttons. */
  padding-top: 20px;
}

.confirm :deep(.otp) {
  justify-content: center;
}

.confirm__error {
  color: #ff9aa2;
  font-size: 13px;
  margin: 0;
}

.factor-setup__footer {
  border-top: 1px solid var(--lm-border);
  display: flex;
}

/* The whole row is the button, not only the words. */
.factor-setup__logout {
  background: transparent;
  border: 0;
  color: #e0e2fb;
  cursor: pointer;
  flex: 1;
  font-size: 13px;
  font-weight: 600;
  padding: 14px 24px;
  transition: background 0.15s;
}

.factor-setup__logout:hover {
  background: rgb(255 255 255 / 8%);
}

.factor-setup__logout:focus-visible {
  background: rgb(255 255 255 / 8%);
  outline: 2px solid #9486ff;
  outline-offset: -2px;
}

@media (max-width: 640px) {
  .factor-setup__body {
    grid-template-columns: minmax(0, 1fr);
  }

  .factor-setup__pane {
    min-width: 0;
  }

  .factor-setup__rail {
    border-bottom: 1px solid var(--lm-border);
    border-right: 0;
    padding: 16px;
  }

  /* A phone needs no extra height: the code and the buttons follow the text with ordinary gaps. */
  .factor-setup__pane {
    min-height: 0;
    padding: 20px 16px 24px;
  }

  .confirm__code {
    flex: none;
    padding: 28px 0 32px;
  }
}
</style>
