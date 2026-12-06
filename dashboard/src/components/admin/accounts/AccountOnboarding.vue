<template>
  <section class="onboarding">
    <header>
      <h3>Getting started</h3>
      <p>What has to happen before {{ account.name }} {{ account.role === 'partner' ? 'buys its first lead' : 'sends its first lead' }}</p>
    </header>
    <ol class="onboarding__steps">
      <li v-for="step in steps" :key="step.title" :data-state="step.state">
        <span class="onboarding__dot"><v-icon v-if="step.state === 'done'" icon="mdi-check" size="14" /></span>
        <div>
          <strong>{{ step.title }}</strong>
          <small>{{ step.text }}</small>
        </div>
      </li>
    </ol>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { DemoAccount } from '@/adminDemo'
import { stamp } from '@/dates'

interface Step {
  title: string
  text: string
  state: 'done' | 'now' | 'next'
}

const props = defineProps<{
  account: DemoAccount
}>()

const steps = computed((): Step[] => {
  const first: Step[] = [
    { title: 'Invitation sent', text: `${stamp(props.account.createdAt)} to ${props.account.email}`, state: 'done' },
    { title: 'The owner sets a password', text: 'Resend the invitation if they cannot find the email.', state: 'now' },
  ]
  if (props.account.role === 'partner') {
    return [
      ...first,
      { title: 'Tops up the balance', text: 'A top-up shows up in Balances for you to credit.', state: 'next' },
      { title: 'Connects a CRM', text: 'Without it leads only stay in the partner’s lead list.', state: 'next' },
      { title: 'Opens the first order', text: 'Leads start arriving and the balance is charged per lead.', state: 'next' },
    ]
  }
  return [
    ...first,
    { title: 'Puts the API key into their system', text: 'The key is waiting in their cabinet under Integration.', state: 'next' },
    { title: 'Sends the first lead', text: 'It shows up in Leads and the affiliate starts earning.', state: 'next' },
  ]
})
</script>

<style scoped>
.onboarding {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 14px 16px 2px;
}

.onboarding h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.onboarding header p {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 2px 0 0;
}

.onboarding__steps {
  display: flex;
  flex-direction: column;
  list-style: none;
  margin: 0;
  padding: 0;
}

.onboarding__steps li {
  display: flex;
  gap: 12px;
  padding-bottom: 16px;
  position: relative;
}

.onboarding__steps li:not(:last-child)::before {
  background: var(--lm-border);
  bottom: 0;
  content: '';
  left: 11px;
  position: absolute;
  top: 26px;
  width: 2px;
}

.onboarding__steps li[data-state='done']:not(:last-child)::before {
  background: #9fd8b0;
}

.onboarding__dot {
  align-items: center;
  background: #fff;
  border: 2px solid var(--lm-border);
  border-radius: 50%;
  color: #fff;
  display: inline-flex;
  flex: 0 0 24px;
  height: 24px;
  justify-content: center;
  position: relative;
}

.onboarding__steps li[data-state='done'] .onboarding__dot {
  background: var(--success-strong);
  border-color: var(--success-strong);
}

.onboarding__steps li[data-state='now'] .onboarding__dot {
  border-color: var(--lm-primary);
  box-shadow: 0 0 0 4px #5b45e824;
}

.onboarding__steps li[data-state='now'] .onboarding__dot::after {
  background: var(--lm-primary);
  border-radius: 50%;
  content: '';
  height: 8px;
  width: 8px;
}

.onboarding__steps strong {
  display: block;
  font-size: 14px;
}

.onboarding__steps li[data-state='next'] strong {
  color: var(--lm-muted);
}

.onboarding__steps small {
  color: var(--lm-muted);
  display: block;
  font-size: 12.5px;
  margin-top: 2px;
}
</style>
