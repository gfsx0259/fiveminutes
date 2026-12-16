<template>
  <section class="decisions">
    <header>
      <h3>Decisions</h3>
      <p>Caps, payout wallets and matches the team has already decided.</p>
    </header>
    <ul v-if="items.length" class="decisions__list">
      <li v-for="item in items" :key="item.key">
        <span class="decisions__icon" :data-tone="item.tone"><v-icon :icon="item.icon" size="16" /></span>
        <span class="decisions__text">
          <strong>{{ item.title }}</strong>
          <small>{{ item.line }}</small>
          <q v-if="item.note">{{ item.note }}</q>
        </span>
        <RouterLink v-if="item.to" :to="item.to" class="decisions__link">{{ item.toLabel }}</RouterLink>
      </li>
    </ul>
    <p v-else class="decisions__none">No decisions yet. Approved or rejected caps, wallets and checked matches appear here.</p>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import type { DeskAccount } from '@/desk'
import { personName } from '@/components/admin/accounts/accountFacts'
import { checksOf, decidedCaps, decidedWallets } from '@/components/admin/accounts/accountStory'
import { shortAddress } from '@/components/admin/wallets/walletModel'
import { countryName } from '@/countries'
import { stamp } from '@/dates'
import { useDeskStore } from '@/stores/desk'

interface Item {
  key: string
  at: number
  icon: string
  tone: 'success' | 'danger' | 'info'
  title: string
  line: string
  note: string
  to: string
  toLabel: string
}

const props = defineProps<{
  account: DeskAccount
}>()

const desk = useDeskStore()

const items = computed((): Item[] => {
  const list: Item[] = []
  const name = (value: string | null): string => personName(desk.world, value ?? '')
  for (const { cap, asked } of decidedCaps(desk.world, props.account)) {
    const label = `${countryName(cap.country)} · ${cap.vertical} · ${cap.model}`
    const smaller = asked !== null && asked !== cap.capPerDay
    list.push({
      key: cap.id,
      at: cap.decidedAt ?? cap.requestedAt,
      icon: cap.status === 'approved' ? 'mdi-check-circle-outline' : 'mdi-close-circle-outline',
      tone: cap.status === 'approved' ? 'success' : 'danger',
      title: `Cap ${cap.status === 'approved' ? 'approved' : 'rejected'}: ${label}`,
      line: `${cap.capPerDay} a day${smaller ? ` (asked ${asked})` : ''} · by ${name(cap.decidedBy)}`,
      note: cap.decisionNote,
      to: '/approvals?tab=decided',
      toLabel: 'Approvals',
    })
  }
  for (const wallet of decidedWallets(props.account)) {
    list.push({
      key: wallet.id,
      at: wallet.decidedAt ?? wallet.addedAt,
      icon: 'mdi-wallet-outline',
      tone: wallet.state === 'verified' ? 'success' : 'danger',
      title: `Payout wallet ${wallet.state === 'verified' ? 'verified' : 'rejected'}: ${shortAddress(wallet.address)}`,
      line: `${wallet.network}${wallet.verifiedBy ? ` · by ${name(wallet.verifiedBy)}` : ''}`,
      note: wallet.note,
      to: `/wallets?account=${props.account.id}&wallet=${wallet.id}`,
      toLabel: 'Wallet',
    })
  }
  for (const { check, otherId } of checksOf(desk.world, props.account)) {
    list.push({
      key: check.key,
      at: check.at,
      icon: 'mdi-vector-intersection',
      tone: 'info',
      title: `Match with ${desk.account(otherId)?.name ?? 'another company'} checked`,
      line: `${stamp(check.at)} · by ${name(check.by)}`,
      note: check.note,
      to: '/approvals?tab=decided',
      toLabel: 'Approvals',
    })
  }
  return list.sort((left, right) => right.at - left.at)
})
</script>

<style scoped>
.decisions {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 14px 16px;
}

.decisions h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.decisions header p {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 2px 0 0;
}

.decisions__none {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 0;
}

.decisions__list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.decisions__list li {
  align-items: flex-start;
  display: flex;
  gap: 10px;
}

.decisions__icon {
  align-items: center;
  background: #f1f1fb;
  border-radius: 8px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: 0 0 28px;
  height: 28px;
  justify-content: center;
}

.decisions__icon[data-tone='success'] {
  background: var(--success-soft);
  color: var(--success-strong);
}

.decisions__icon[data-tone='danger'] {
  background: #fff0f2;
  color: #c42f50;
}

.decisions__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 1px;
  min-width: 0;
}

.decisions__text strong {
  font-size: 13px;
  line-height: 1.35;
}

.decisions__text small {
  color: var(--lm-muted);
  font-size: 12px;
}

.decisions__text q {
  font-size: 12.5px;
  quotes: none;
}

.decisions__text q::before {
  content: '“';
}

.decisions__text q::after {
  content: '”';
}

.decisions__link {
  color: var(--lm-primary-deep);
  flex: 0 0 auto;
  font-size: 12.5px;
  font-weight: 600;
  text-decoration: none;
}
</style>
