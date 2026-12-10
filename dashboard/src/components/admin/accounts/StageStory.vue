<template>
  <section class="story">
    <header class="story__head">
      <div>
        <h3>How they got here</h3>
        <p>{{ steps.length > 1 ? `${steps.length} stages so far` : 'Only the current stage so far' }}</p>
      </div>
      <UiButton variant="ghost" icon="mdi-view-column-outline" :to="pipelineLink">Open in Pipeline</UiButton>
    </header>
    <ol class="story__list">
      <li v-for="(item, index) in steps" :key="`${item.stage}:${item.at}:${index}`" :data-current="item.current">
        <span class="story__dot" aria-hidden="true" />
        <div class="story__body">
          <p class="story__title">
            <strong>{{ item.title }}</strong>
            <span>{{ item.current ? (item.days === 0 ? 'since today' : `${item.days} d so far`) : (item.days === 0 ? 'less than a day' : `${item.days} d`) }}</span>
          </p>
          <small>{{ stamp(item.at) }}<template v-if="item.by"> · {{ personName(demo.world, item.by) }}</template></small>
          <q v-if="item.note">{{ item.note }}</q>
        </div>
      </li>
    </ol>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { DemoAccount } from '@/adminDemo'
import { personName, queryOfType } from '@/components/admin/accounts/accountFacts'
import { storyOf } from '@/components/admin/accounts/accountStory'
import { useNow } from '@/components/admin/accounts/useNow'
import UiButton from '@/components/ui/UiButton.vue'
import { stamp } from '@/dates'
import { useAdminDemoStore } from '@/stores/adminDemo'

const props = defineProps<{
  account: DemoAccount
}>()

const demo = useAdminDemoStore()
const now = useNow()

const steps = computed(() => storyOf(props.account, demo.world.pipelines[props.account.role], now.value))
const pipelineLink = computed(() => `/pipeline?type=${queryOfType(props.account.role)}`)
</script>

<style scoped>
.story {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 14px 16px;
}

.story__head {
  align-items: flex-start;
  display: flex;
  flex-wrap: wrap;
  gap: 6px 12px;
  justify-content: space-between;
}

.story__head h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.story__head p {
  color: var(--lm-muted);
  font-size: 12px;
  margin: 2px 0 0;
}

.story__list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.story__list li {
  display: flex;
  gap: 12px;
  padding-bottom: 12px;
  position: relative;
}

.story__list li:last-child {
  padding-bottom: 0;
}

.story__list li:not(:last-child)::before {
  background: var(--lm-border);
  bottom: 0;
  content: '';
  left: 4px;
  position: absolute;
  top: 14px;
  width: 2px;
}

.story__dot {
  background: #fff;
  border: 2px solid var(--lm-border);
  border-radius: 50%;
  flex: 0 0 10px;
  height: 10px;
  margin-top: 5px;
}

.story__list li[data-current='true'] .story__dot {
  background: var(--lm-primary);
  border-color: var(--lm-primary);
}

.story__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.story__title {
  align-items: baseline;
  display: flex;
  flex-wrap: wrap;
  gap: 2px 8px;
  margin: 0;
}

.story__title strong {
  font-size: 13.5px;
}

.story__title span,
.story__body small {
  color: var(--lm-muted);
  font-size: 12px;
}

.story__body q {
  color: var(--lm-foreground);
  font-size: 12.5px;
  line-height: 1.4;
  quotes: none;
}

.story__body q::before {
  content: '“';
}

.story__body q::after {
  content: '”';
}
</style>
