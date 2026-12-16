<template>
  <section class="crm-step" :class="[`crm-step--${state}`, { 'crm-step--last': last, 'crm-step--locked': locked }]" :aria-current="state === 'current' ? 'step' : undefined">
    <span class="crm-step__dot" aria-hidden="true">
      <v-icon v-if="state === 'done'" icon="mdi-check" size="16" />
      <template v-else>{{ n }}</template>
    </span>
    <div class="crm-step__main">
      <div class="crm-step__head">
        <h3 class="crm-step__title">
          {{ title }}
          <span v-if="state === 'done'" class="crm-step__status">, done</span>
        </h3>
        <slot name="aside" />
      </div>
      <div class="crm-step__body">
        <slot />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
defineProps<{
  n: number
  title: string
  state: 'done' | 'current' | 'todo'
  /** The step cannot be used yet: its controls stay visible but dimmed. */
  locked?: boolean
  last?: boolean
}>()
</script>

<style scoped>
.crm-step {
  column-gap: 12px;
  display: grid;
  grid-template-columns: 28px minmax(0, 1fr);
  padding-bottom: 24px;
  position: relative;
}

.crm-step--last {
  padding-bottom: 0;
}

/* The rail that joins a step to the next one. */
.crm-step:not(.crm-step--last)::before {
  background: var(--lm-border);
  bottom: 4px;
  content: '';
  left: 13px;
  position: absolute;
  top: 34px;
  width: 2px;
}

.crm-step__dot {
  align-items: center;
  background: #fff;
  border: 2px solid var(--lm-border);
  border-radius: 50%;
  color: var(--lm-muted);
  display: grid;
  font-size: 13px;
  font-weight: 700;
  height: 28px;
  place-items: center;
  transition: background 0.15s, border-color 0.15s, color 0.15s;
  width: 28px;
}

.crm-step--current .crm-step__dot {
  background: var(--lm-primary);
  border-color: var(--lm-primary);
  color: #fff;
}

/* The green of a finished step in the buyer cabinet (SendLead). */
.crm-step--done .crm-step__dot {
  background: #1f9d6b;
  border-color: #1f9d6b;
  color: #fff;
}

.crm-step__main {
  display: grid;
  gap: 10px;
  min-width: 0;
}

.crm-step__head {
  align-items: center;
  display: flex;
  gap: 12px;
  justify-content: space-between;
  min-height: 28px;
}

.crm-step__title {
  color: var(--lm-muted);
  font-size: 14px;
  font-weight: 700;
  line-height: 28px;
  margin: 0;
}

.crm-step--current .crm-step__title,
.crm-step--done .crm-step__title {
  color: var(--lm-foreground);
}

.crm-step__status {
  border: 0;
  clip: rect(0 0 0 0);
  height: 1px;
  margin: -1px;
  overflow: hidden;
  padding: 0;
  position: absolute;
  white-space: nowrap;
  width: 1px;
}

.crm-step__body {
  display: grid;
  gap: 10px;
  min-width: 0;
}

.crm-step--locked .crm-step__body {
  opacity: 0.5;
  pointer-events: none;
}
</style>
