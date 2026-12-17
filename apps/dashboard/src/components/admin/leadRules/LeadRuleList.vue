<template>
  <div class="lead-rules">
    <p class="lead-rules__lead">Block a lead if one of these is true</p>
    <ul>
      <li v-for="rule in rows" :key="rule.id" class="lead-rules__rule" :class="{ 'lead-rules__rule--off': !rule.on }">
        <div class="lead-rules__copy">
          <div class="lead-rules__title">
            <strong>{{ rule.title }}</strong>
            <StatusChip v-if="rule.planned" status="planned" label="Soon" :dot="false" />
            <StatusChip v-else-if="rule.own && rule.checks.length === 1" status="own" :label="ownLabel(rule.on)" tone="lavender" :dot="false" />
          </div>
          <small>{{ rule.description }}</small>
          <div v-if="rule.checks.length > 1" class="lead-rules__checks">
            <label v-for="check in rule.checks" :key="check.id" :class="{ 'lead-rules__check--planned': check.planned }">
              <input
                type="checkbox"
                :checked="check.on"
                :disabled="check.planned"
                @change="emit('change', rule.id, [check.id], ($event.target as HTMLInputElement).checked)"
              >
              <span>{{ check.title }}</span>
              <StatusChip v-if="check.planned" status="planned" label="Soon" :dot="false" />
              <StatusChip v-else-if="check.own" status="own" :label="ownLabel(check.on)" tone="lavender" :dot="false" />
            </label>
          </div>
        </div>
        <UiSwitch
          :model-value="rule.on"
          :disabled="rule.planned"
          :aria-label="`Block a lead: ${rule.title}`"
          @update:model-value="emit('change', rule.id, available(rule), $event)"
        />
      </li>
    </ul>
    <p class="lead-rules__demo">
      <v-icon icon="mdi-flask-outline" size="16" />
      <span>Demo: the choice is kept in this browser only. The API does not read it yet.</span>
    </p>
  </div>
</template>

<script setup lang="ts">
import StatusChip from '@/components/StatusChip.vue'
import UiSwitch from '@/components/ui/UiSwitch.vue'
import type { LeadRuleRow } from '@/leadRules'

defineProps<{
  rows: LeadRuleRow[]
}>()

const emit = defineEmits<{
  change: [rule: string, checks: string[], on: boolean]
}>()

function available(rule: LeadRuleRow): string[] {
  return rule.checks.filter((check) => !check.planned).map((check) => check.id)
}

function ownLabel(on: boolean): string {
  return on ? 'Own: on, base is off' : 'Own: off, base is on'
}
</script>

<style scoped>
.lead-rules__lead {
  font-size: 13.5px;
  font-weight: 650;
  margin: 0 0 8px;
}

.lead-rules ul {
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.lead-rules__rule {
  align-items: flex-start;
  display: flex;
  gap: 16px;
  justify-content: space-between;
  padding: 12px 14px;
}

.lead-rules__rule + .lead-rules__rule {
  border-top: 1px solid var(--lm-lavender);
}

.lead-rules__copy {
  flex: 1;
  min-width: 0;
}

.lead-rules__title {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 4px 8px;
}

.lead-rules__title strong {
  font-size: 14px;
  font-weight: 650;
}

.lead-rules__rule--off .lead-rules__title strong {
  color: var(--lm-muted);
}

.lead-rules__copy small {
  color: var(--lm-muted);
  display: block;
  font-size: 12.5px;
  line-height: 1.4;
  margin-top: 2px;
}

.lead-rules__checks {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 20px;
  margin-top: 10px;
}

.lead-rules__checks label {
  align-items: center;
  cursor: pointer;
  display: inline-flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 4px 8px;
  min-height: 24px;
}

.lead-rules__checks input {
  accent-color: var(--lm-primary);
  flex: 0 0 auto;
  height: 16px;
  margin: 0;
  width: 16px;
}

.lead-rules__checks .lead-rules__check--planned {
  color: var(--lm-muted);
  cursor: default;
}

.lead-rules__demo {
  align-items: flex-start;
  color: var(--lm-muted);
  display: flex;
  font-size: 12.5px;
  gap: 6px;
  line-height: 1.4;
  margin: 10px 0 0;
}

.lead-rules__demo .v-icon {
  flex: 0 0 auto;
}
</style>
