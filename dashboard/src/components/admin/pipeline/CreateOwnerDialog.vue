<template>
  <FormDialog
    :model-value="prospect !== null"
    :title="prospect ? `Create the account for ${prospect.name}?` : ''"
    hint="Check the matches before you confirm. They are signals, nothing is blocked."
    icon="mdi-account-key-outline"
    submit-label="Create account"
    submit-icon="mdi-check"
    :loading="saving"
    :max-width="520"
    @update:model-value="!$event && emit('close')"
    @submit="prospect && emit('confirm', prospect)"
  >
    <div class="create-owner">
      <OverlapReview :items="found" warning="You can still create the account. Ask them about it, and check the wallets when they appear." />
      <p class="create-owner__note">{{ shown?.contact }} gets an email with a link to set a password. The company moves from KYC to Invited.</p>
    </div>
  </FormDialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { DeskProspect, DeskWorld } from '@/desk'
import { uniqueOverlaps } from '@/components/admin/accounts/accountFacts'
import OverlapReview from '@/components/admin/accounts/OverlapReview.vue'
import { prospectAsAccount } from '@/components/admin/pipeline/pipelineModel'
import { saving } from '@/components/admin/attempt'
import FormDialog from '@/components/FormDialog.vue'

const props = defineProps<{
  prospect: DeskProspect | null
  world: DeskWorld
}>()

const emit = defineEmits<{
  close: []
  confirm: [prospect: DeskProspect]
}>()

const shown = ref<DeskProspect | null>(props.prospect)

watch(() => props.prospect, (value) => {
  if (value) shown.value = value
})

const found = computed(() => (shown.value ? uniqueOverlaps(props.world, prospectAsAccount(shown.value, props.world.now)) : []))
</script>

<style scoped>
.create-owner {
  display: flex;
  flex-direction: column;
  gap: 14px;
  max-width: 100%;
  min-width: 0;
}

.create-owner__note {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: 0;
}
</style>
