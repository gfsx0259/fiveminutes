<template>
  <section class="sheet-rules">
    <header>
      <h3>Lead rules</h3>
      <p>
        {{ account.name }} follows the base rules from
        <RouterLink to="/settings">Settings</RouterLink>. Switch a rule here to change it for this company only.
      </p>
    </header>
    <LeadRuleList :rows="rules.companyRows(account.id)" @change="(rule, checks, on) => rules.setOwn(account.id, rule, checks, on)" />
    <div v-if="ownCount" class="sheet-rules__foot">
      <span>{{ ownCount }} own {{ ownCount === 1 ? 'choice' : 'choices' }}</span>
      <UiButton variant="outline" icon="mdi-restore" @click="rules.reset(account.id)">Back to base rules</UiButton>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import type { DeskAccount } from '@/desk'
import LeadRuleList from '@/components/admin/leadRules/LeadRuleList.vue'
import UiButton from '@/components/ui/UiButton.vue'
import { useLeadRulesStore } from '@/stores/leadRules'

const props = defineProps<{
  account: DeskAccount
}>()

const rules = useLeadRulesStore()
const ownCount = computed(() => rules.ownChecks(props.account.id).length)
</script>

<style scoped>
.sheet-rules {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.sheet-rules h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.sheet-rules header p {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.45;
  margin: 3px 0 0;
}

.sheet-rules header a {
  color: var(--lm-primary-deep);
  font-weight: 600;
}

.sheet-rules__foot {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 8px 12px;
  justify-content: flex-end;
}

.sheet-rules__foot span {
  color: var(--lm-muted);
  font-size: 12.5px;
  font-weight: 600;
}
</style>
