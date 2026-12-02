<template>
  <div class="lm-topbar-wallet" :class="[{ 'lm-topbar-wallet--compact': compact }, `lm-topbar-wallet--${tone}`]">
    <div class="lm-topbar-wallet__pill">
      <v-icon icon="mdi-wallet-outline" size="18" class="lm-topbar-wallet__icon" />
      <span class="lm-topbar-wallet__label">{{ session.spend?.team ? `${session.spend.label}:` : 'Wallet balance:' }}</span>
      <strong class="lm-topbar-wallet__amount">{{ balance }}</strong>
      <button
        v-if="session.payload?.user?.role === 'partner' && session.can('wallet.manage') && !session.isTeamScoped"
        type="button"
        class="lm-topbar-wallet__deposit"
        title="Add funds"
        aria-label="Add funds"
        @click="router.push(fundsRoute('deposit'))"
      >
        <v-icon icon="mdi-plus" size="20" />
      </button>
    </div>
    <UiButton
      v-if="canBuyLeads"
      variant="primary"
      icon="mdi-cart-outline"
      class="lm-topbar-wallet__buy"
      @click="router.push('/stock')"
    >
      Buy leads
    </UiButton>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import UiButton from '@/components/ui/UiButton.vue'
import { fundsRoute } from '@/funds'
import { dollars } from '@/money'
import { useSessionStore } from '@/stores/session'
import { budgetTone } from '@/team'

defineProps<{
  compact?: boolean
}>()

const router = useRouter()
const session = useSessionStore()

// Buyers supply leads, they don't buy them.
const canBuyLeads = computed(() => session.payload?.user?.role !== 'buyer' && session.can('orders.manage'))

const balance = computed(() => dollars((session.spend?.cents ?? 0) / 100))
const tone = computed(() => budgetTone(session.payload?.budget))
</script>