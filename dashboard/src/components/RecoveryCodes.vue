<template>
  <div class="recovery-codes" data-inspect="second-factor.recovery-codes">
    <v-icon icon="mdi-lifebuoy" size="22" class="recovery-codes__icon" />
    <div class="recovery-codes__text">
      <strong>Recovery codes</strong>
      <p>
        One-time codes for the day the phone is lost or broken. Enter one instead of the app code at sign-in; each works once.
        Create them, download the file and keep it somewhere safe.
      </p>
    </div>
    <UiButton variant="outline" icon="mdi-download" @click="open">Create and download</UiButton>
  </div>
</template>

<script setup lang="ts">
import UiButton from '@/components/ui/UiButton.vue'
import { apexOf } from '@/host'

const props = defineProps<{
  returnTo?: string
}>()

function open() {
  const back = props.returnTo ?? window.location.href
  window.location.href = `https://id.${apexOf(window.location.hostname)}/settings?return_to=${encodeURIComponent(back)}`
}
</script>

<style scoped>
.recovery-codes {
  align-items: center;
  border-top: 1px solid var(--lm-border);
  display: grid;
  gap: 8px 14px;
  grid-template-columns: auto minmax(0, 1fr) auto;
  margin-top: 16px;
  padding-top: 16px;
}

.recovery-codes__icon {
  color: var(--lm-muted);
}

.recovery-codes__text {
  text-align: left;
}

.recovery-codes__text p {
  color: var(--lm-muted);
  font-size: 13px;
  line-height: 1.5;
  margin: 2px 0 0;
}

@media (max-width: 640px) {
  .recovery-codes {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .recovery-codes .ui-btn {
    grid-column: 1 / -1;
    justify-self: start;
  }
}
</style>
