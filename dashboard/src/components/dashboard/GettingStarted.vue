<template>
  <section class="getting-started" aria-label="Getting started">
    <header class="getting-started__head">
      <div>
        <h2>{{ doneCount ? 'Finish setting up your account' : firstTitle }}</h2>
        <p>{{ doneCount }} of {{ steps.length }} done</p>
      </div>
      <div class="getting-started__progress" role="progressbar" :aria-valuenow="doneCount" aria-valuemin="0" :aria-valuemax="steps.length">
        <i :style="{ width: `${(doneCount / steps.length) * 100}%` }" />
      </div>
      <button type="button" class="getting-started__close" aria-label="Hide the checklist" title="Hide" @click="emit('dismiss')">
        <v-icon icon="mdi-close" size="18" />
      </button>
    </header>
    <ol class="getting-started__steps">
      <li
        v-for="(step, index) in steps"
        :key="step.key"
        class="getting-started__step"
        :class="{ 'getting-started__step--done': step.done, 'getting-started__step--next': step.key === nextKey }"
      >
        <span class="getting-started__mark">
          <v-icon v-if="step.done" icon="mdi-check" size="16" />
          <template v-else>{{ index + 1 }}</template>
        </span>
        <div class="getting-started__body">
          <strong>{{ step.title }}</strong>
          <span>{{ step.done ? step.doneText : step.text }}</span>
          <UiButton
            v-if="!step.done"
            :variant="step.key === nextKey ? 'primary' : 'outline'"
            :icon="step.icon"
            class="getting-started__action"
            @click="router.push(step.to)"
          >
            {{ step.action }}
          </UiButton>
        </div>
      </li>
    </ol>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import UiButton from '@/components/ui/UiButton.vue'

export interface StartStep {
  key: string
  title: string
  text: string
  doneText: string
  action: string
  icon: string
  to: RouteLocationRaw
  done: boolean
}

const props = withDefaults(defineProps<{
  steps: StartStep[]
  firstTitle?: string
}>(), {
  firstTitle: 'Get your first leads',
})

const emit = defineEmits<{
  dismiss: []
}>()

const router = useRouter()

const doneCount = computed(() => props.steps.filter((step) => step.done).length)
const nextKey = computed(() => props.steps.find((step) => !step.done)?.key ?? '')
</script>

<style scoped>
.getting-started {
  background:
    radial-gradient(circle at 100% 0%, #ece8ff 0, transparent 42%),
    #fff;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  padding: 18px 20px 20px;
}

.getting-started__head {
  align-items: center;
  display: flex;
  gap: 18px;
}

.getting-started__head h2 {
  font-size: 18px;
  letter-spacing: -0.3px;
  margin: 0;
}

.getting-started__head p {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 2px 0 0;
}

.getting-started__progress {
  background: var(--lm-lavender);
  border-radius: 999px;
  flex: 1;
  height: 6px;
  max-width: 260px;
  margin-left: auto;
  overflow: hidden;
}

.getting-started__progress i {
  background: linear-gradient(90deg, #6650ee, #5339e5);
  border-radius: 999px;
  display: block;
  height: 100%;
  transition: width 0.3s ease;
}

.getting-started__close {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  height: 32px;
  justify-content: center;
  width: 32px;
}

.getting-started__close:hover {
  background: var(--lm-lavender);
  color: var(--lm-primary);
}

.getting-started__steps {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  list-style: none;
  margin: 16px 0 0;
  padding: 0;
}

.getting-started__step {
  background: #fbfbff;
  border: 1px solid var(--lm-lavender);
  border-radius: 12px;
  display: flex;
  gap: 12px;
  padding: 14px;
}

.getting-started__step--next {
  background: #fff;
  border-color: color-mix(in srgb, var(--lm-primary) 40%, var(--lm-border));
  box-shadow: 0 8px 20px #5b45e814;
}

.getting-started__mark {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 50%;
  color: var(--lm-primary-deep);
  display: inline-flex;
  flex: 0 0 28px;
  font-size: 13px;
  font-weight: 700;
  height: 28px;
  justify-content: center;
}

.getting-started__step--done .getting-started__mark {
  background: var(--success-soft);
  color: var(--success-strong);
}

.getting-started__body {
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}

.getting-started__body strong {
  font-size: 14px;
}

.getting-started__body span {
  color: var(--lm-muted);
  font-size: 12.5px;
  line-height: 1.4;
}

.getting-started__step--done .getting-started__body strong {
  color: var(--lm-muted);
}

.getting-started__action {
  align-self: flex-start;
  margin-top: 8px;
}

@media (max-width: 1180px) {
  .getting-started__steps {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .getting-started__head {
    flex-wrap: wrap;
  }

  .getting-started__progress {
    flex-basis: 100%;
    margin-left: 0;
    max-width: none;
    order: 3;
  }

  .getting-started__steps {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
