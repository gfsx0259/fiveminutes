<template>
  <div class="funds-figures">
    <div v-for="figure in figures" :key="figure.label" class="funds-figures__tile" :class="{ 'funds-figures__tile--main': figure.main }">
      <div class="funds-figures__label">
        <v-icon :icon="figure.icon" size="16" />
        {{ figure.label }}
      </div>
      <strong class="funds-figures__value">{{ figure.value }}</strong>
      <span class="funds-figures__note">{{ figure.note }}</span>
    </div>
  </div>
</template>

<script setup lang="ts">
export interface FundsFigure {
  label: string
  value: string
  note: string
  icon: string
  main?: boolean
}

defineProps<{
  figures: FundsFigure[]
}>()
</script>

<style scoped>
.funds-figures {
  display: grid;
  gap: 14px;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
}

.funds-figures__tile {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
  padding: 14px 16px;
}

.funds-figures__tile--main {
  border-color: color-mix(in srgb, var(--lm-primary) 35%, var(--lm-border));
}

.funds-figures__label {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  font-size: 12px;
  font-weight: 600;
  gap: 6px;
}

.funds-figures__label .v-icon {
  color: var(--lm-primary);
}

.funds-figures__value {
  color: var(--lm-foreground);
  font-size: 24px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  line-height: 1.2;
}

.funds-figures__note {
  color: var(--lm-muted);
  font-size: 12px;
}
</style>
