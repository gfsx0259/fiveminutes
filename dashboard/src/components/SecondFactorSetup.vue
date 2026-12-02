<template>
  <v-card flat border class="pa-6 factor-setup" data-inspect="second-factor.setup">
    <h1 class="text-h5 mb-2">Rider</h1>
    <h2 class="factor-setup__title">Set up two-factor authentication</h2>
    <p class="factor-setup__lead">
      An admin signs in with a code from an authenticator app. Set it up once and the cabinet opens.
    </p>

    <div v-if="loadError" class="profile-load-error" role="alert">
      <p>{{ loadError }}</p>
      <UiButton size="sm" variant="outline" @click="load">Retry</UiButton>
    </div>
    <p v-else-if="!totp" class="profile-loading" role="status">
      <v-progress-circular indeterminate size="18" width="2" />
      Loading…
    </p>
    <TotpEnrollment
      v-else
      :totp="totp"
      :busy="busy"
      :error="error"
      :note="resumeNote"
      @confirm="turnOn"
    />

    <footer class="factor-setup__footer">
      <span>Signed in as <strong>{{ email }}</strong></span>
      <button type="button" class="factor-setup__logout" @click="signOut">Log out</button>
    </footer>
  </v-card>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import TotpEnrollment from '@/components/TotpEnrollment.vue'
import UiButton from '@/components/ui/UiButton.vue'
import { useSettingsFlow } from '@/composables/useSettingsFlow'
import { showToast } from '@/composables/useToast'
import { logout } from '@/host'
import { useSessionStore } from '@/stores/session'

/**
 * The last step of a sign-in for a role that works only with a second factor.
 * It stands in place of the cabinet until the authenticator app is set up.
 */
const session = useSessionStore()
// A fresh sign-in brings the person back to the page they were opening.
const { totp, resumeNote, open, change, signInAgain } = useSettingsFlow(() => window.location.href)

const email = computed(() => session.payload?.user?.email ?? '')
const loadError = ref('')
const busy = ref(false)
const error = ref('')

async function load() {
  loadError.value = ''
  try {
    await open()
  } catch (err) {
    loadError.value = err instanceof Error ? err.message : 'Could not load the setup'
  }
}

async function turnOn(code: string) {
  error.value = ''
  busy.value = true
  try {
    await change({ method: 'totp', code })
    showToast('Two-factor authentication is on')
    await session.load()
  } catch (err) {
    if (!signInAgain(err, true)) {
      error.value = err instanceof Error ? err.message : 'Could not turn on two-factor authentication'
    }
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
.factor-setup {
  border-radius: var(--lm-radius);
}

.factor-setup__title {
  font-size: 16px;
  font-weight: 600;
}

.factor-setup__lead {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 4px 0 20px;
}

.factor-setup__footer {
  align-items: center;
  border-top: 1px solid var(--lm-border);
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 12px;
  justify-content: space-between;
  margin-top: 20px;
  padding-top: 14px;
}

.factor-setup__logout {
  background: transparent;
  border: 0;
  color: #2a1e62;
  cursor: pointer;
  font-size: 13px;
  font-weight: 600;
  padding: 0;
}

.factor-setup__logout:hover {
  text-decoration: underline;
}

.factor-setup__logout:focus-visible {
  outline: 2px solid #9486ff;
  outline-offset: 2px;
}
</style>
