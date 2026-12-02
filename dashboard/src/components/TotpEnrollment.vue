<template>
  <div class="profile-totp">
    <p v-if="note" class="profile-totp__note" role="status">
      <v-icon icon="mdi-information-outline" size="18" />
      {{ note }}
    </p>
    <img
      v-if="totp.qr"
      class="profile-totp__qr"
      :src="totp.qr"
      alt="QR code for the authenticator app"
      width="176"
      height="176"
    >
    <div class="profile-totp__steps">
      <ol>
        <li>Open Google Authenticator, 1Password or another authenticator app.</li>
        <li>
          Scan the QR code or type the key by hand:
          <span class="profile-totp__key">
            <code>{{ key }}</code>
            <button type="button" class="profile-totp__copy" aria-label="Copy the key" @click="copyKey">
              <v-icon icon="mdi-content-copy" size="15" />
            </button>
          </span>
        </li>
        <li>Enter the 6-digit code the app shows.</li>
      </ol>
    </div>
    <form class="profile-form-row profile-totp__confirm" @submit.prevent="confirm">
      <UiField label="Code from the app" :error="complaint || error || undefined">
        <UiInput
          v-model="code"
          inputmode="numeric"
          autocomplete="one-time-code"
          maxlength="6"
          placeholder="123456"
          aria-label="Code from the app"
          :disabled="busy"
        />
      </UiField>
      <UiButton type="submit" :loading="busy" :disabled="busy || !code">
        Turn on
      </UiButton>
      <UiButton v-if="cancellable" type="button" variant="ghost" :disabled="busy" @click="emit('cancel')">
        Cancel
      </UiButton>
    </form>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiField from '@/components/ui/UiField.vue'
import UiInput from '@/components/ui/UiInput.vue'
import { showToast } from '@/composables/useToast'
import { copyText } from '@/copyText'
import type { TotpSetup } from '@/identity'

/** The one-time setup of an authenticator app: the QR code, the key and the code that proves the app holds it. */
const props = defineProps<{
  totp: TotpSetup
  busy: boolean
  /** Why the last code was refused. */
  error: string
  note?: string
  cancellable?: boolean
}>()

const emit = defineEmits<{
  confirm: [code: string]
  cancel: []
}>()

const code = ref('')
const complaint = ref('')
/** The key in groups of four: easier to type into the app by hand. */
const key = computed(() => props.totp.secret?.match(/.{1,4}/g)?.join(' ') ?? '')

function confirm() {
  const digits = code.value.replace(/\s/g, '')
  if (!/^\d{6}$/.test(digits)) {
    complaint.value = 'Enter the 6 digits the app shows.'
    return
  }
  complaint.value = ''
  emit('confirm', digits)
}

async function copyKey() {
  if (props.totp.secret && await copyText(props.totp.secret)) {
    showToast('Key copied')
  }
}
</script>
