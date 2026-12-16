<template>
  <component
    :is="tag"
    v-bind="linkAttrs"
    class="stat-card"
    :class="{
      'stat-card--hero': hero,
      'stat-card--main': main,
      'stat-card--action': clickable,
      'stat-card--pressed': pressed === true,
      'stat-card--quiet': quiet,
      'stat-card--dense': dense,
    }"
    :data-tone="tone"
    @click="onClick"
  >
    <svg v-if="hero" class="stat-card__art" viewBox="0 0 132 104" aria-hidden="true">
      <defs>
        <radialGradient :id="`${uid}-glow`">
          <stop offset="0" stop-color="#c9bfff" stop-opacity=".95" />
          <stop offset="1" stop-color="#c9bfff" stop-opacity="0" />
        </radialGradient>
        <linearGradient :id="`${uid}-body`" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stop-color="#8f7bff" />
          <stop offset="1" stop-color="#5b45e8" />
        </linearGradient>
        <linearGradient :id="`${uid}-card`" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stop-color="#e4defd" />
          <stop offset="1" stop-color="#b3a6ff" />
        </linearGradient>
      </defs>
      <ellipse cx="68" cy="58" rx="64" ry="44" :fill="`url(#${uid}-glow)`" />
      <path d="M36 36 86 18c5-2 10 1 11 6l5 16H36Z" :fill="`url(#${uid}-card)`" />
      <rect x="26" y="34" width="82" height="56" rx="14" :fill="`url(#${uid}-body)`" />
      <rect x="26" y="34" width="82" height="12" rx="6" fill="#fff" fill-opacity=".12" />
      <rect x="78" y="52" width="36" height="22" rx="9" fill="#a796ff" />
      <circle cx="89" cy="63" r="4.5" fill="#f1edff" />
    </svg>
    <svg v-else-if="trendPath" class="stat-card__trend" viewBox="0 0 300 60" preserveAspectRatio="none" aria-hidden="true">
      <path :d="`${trendPath}L300 60L0 60Z`" :fill="trendColor" fill-opacity=".08" />
      <path :d="trendPath" fill="none" :stroke="trendColor" stroke-opacity=".55" stroke-width="1.6" vector-effect="non-scaling-stroke" stroke-linejoin="round" />
    </svg>
    <svg v-else class="stat-card__wave" viewBox="0 0 300 90" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 80C70 86 120 40 190 46S260 20 300 8V90H0Z" fill="#7b64f5" fill-opacity=".05" />
      <path d="M0 86C80 88 140 58 210 62S275 40 300 30V90H0Z" fill="#7b64f5" fill-opacity=".05" />
    </svg>

    <span v-if="icon" class="stat-card__icon"><v-icon :icon="icon" size="22" /></span>
    <span class="stat-card__body">
      <span class="stat-card__label">
        <span class="stat-card__label-text">{{ label }}</span>
        <UiHint v-if="hint" :text="hint" />
      </span>
      <template v-if="loading">
        <UiSkeleton class="stat-card__skeleton" width="62%" height="26px" />
        <UiSkeleton width="80%" height="12px" />
      </template>
      <template v-else>
        <strong class="stat-card__value">{{ value }}</strong>
        <span v-if="note || $slots.delta" class="stat-card__foot">
          <slot name="delta" />
          <span v-if="note" class="stat-card__note">{{ note }}</span>
        </span>
      </template>
    </span>
    <v-icon v-if="clickable" class="stat-card__go" icon="mdi-arrow-top-right" size="16" />
  </component>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue'
import type { RouteLocationRaw } from 'vue-router'
import UiHint from '@/components/ui/UiHint.vue'
import UiSkeleton from '@/components/ui/UiSkeleton.vue'

const props = withDefaults(defineProps<{
  icon?: string
  label: string
  value: string
  note?: string
  hint?: string
  tone?: 'primary' | 'success' | 'danger' | 'warning' | 'info'
  trend?: number[]
  trendColor?: string
  to?: RouteLocationRaw | null
  pressed?: boolean | null
  loading?: boolean
  hero?: boolean
  main?: boolean
  quiet?: boolean
  dense?: boolean
}>(), {
  icon: '',
  note: '',
  hint: '',
  tone: 'primary',
  trend: () => [],
  trendColor: '#5b45e8',
  to: null,
  pressed: null,
  loading: false,
  hero: false,
  main: false,
  quiet: false,
  dense: false,
})

const emit = defineEmits<{
  click: []
}>()

const uid = `stat-${useId()}`

const tag = computed(() => {
  if (props.to) return 'router-link'
  if (props.pressed !== null) return 'button'
  return 'div'
})

const clickable = computed(() => tag.value !== 'div')

const linkAttrs = computed(() => {
  if (props.to) return { to: props.to }
  if (props.pressed !== null) return { type: 'button', 'aria-pressed': props.pressed }
  return {}
})

const trendPath = computed(() => {
  const values = props.trend
  if (values.length < 2 || values.every((value) => value === values[0])) return ''
  const max = Math.max(...values)
  const min = Math.min(...values)
  return values
    .map((value, index) => {
      const x = index * (300 / (values.length - 1))
      const y = 56 - ((value - min) / ((max - min) || 1)) * 44
      return `${index ? 'L' : 'M'}${x.toFixed(1)} ${y.toFixed(1)}`
    })
    .join('')
})

function onClick(): void {
  if (props.pressed !== null) emit('click')
}
</script>

<style scoped>
.stat-card {
  --tile-bg: var(--lm-lavender);
  --tile-fg: var(--lm-primary);
  align-items: flex-start;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: var(--lm-radius);
  box-shadow: var(--lm-shadow);
  color: inherit;
  container-type: inline-size;
  display: flex;
  font: inherit;
  gap: 16px;
  min-height: 118px;
  min-width: 0;
  overflow: hidden;
  padding: 20px 22px;
  position: relative;
  text-align: left;
  text-decoration: none;
  transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
}

.stat-card[data-tone='success'] {
  --tile-bg: var(--success-soft);
  --tile-fg: var(--success-strong);
}

.stat-card[data-tone='danger'] {
  --tile-bg: #ffe7eb;
  --tile-fg: #c42f50;
}

.stat-card[data-tone='warning'] {
  --tile-bg: var(--yellow-soft);
  --tile-fg: var(--yellow-strong);
}

.stat-card[data-tone='info'] {
  --tile-bg: #e8efff;
  --tile-fg: #345caa;
}

.stat-card--main {
  border-color: color-mix(in srgb, var(--lm-primary) 35%, var(--lm-border));
}

.stat-card--hero {
  background: linear-gradient(110deg, #fff 40%, #f1eeff);
  box-shadow: 0 10px 28px #5b45e81a, var(--lm-shadow);
}

.stat-card--hero .stat-card__body {
  padding-right: 120px;
}

.stat-card--action {
  cursor: pointer;
}

.stat-card--action:hover,
.stat-card--action:focus-visible {
  border-color: color-mix(in srgb, var(--lm-primary) 45%, var(--lm-border));
  box-shadow: 0 10px 24px #5b45e81f, var(--lm-shadow);
  outline: none;
  transform: translateY(-1px);
}

.stat-card--pressed {
  background: #f6f4ff;
  border-color: var(--lm-primary);
}

.stat-card__wave,
.stat-card__trend {
  bottom: 0;
  pointer-events: none;
  position: absolute;
}

.stat-card__wave {
  height: 70%;
  left: 0;
  width: 100%;
}

.stat-card__trend {
  height: 44px;
  -webkit-mask-image: linear-gradient(90deg, transparent, #000 35%);
  mask-image: linear-gradient(90deg, transparent, #000 35%);
  right: 0;
  width: 42%;
}

.stat-card:has(.stat-card__trend) .stat-card__body {
  padding-right: 18%;
}

.stat-card__art {
  height: 92px;
  pointer-events: none;
  position: absolute;
  right: 14px;
  top: 50%;
  transform: translateY(-50%);
  width: 116px;
}

.stat-card__icon {
  align-items: center;
  background: var(--tile-bg);
  border-radius: 12px;
  color: var(--tile-fg);
  display: inline-flex;
  flex: 0 0 46px;
  height: 46px;
  justify-content: center;
  position: relative;
}

.stat-card__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  position: relative;
}

.stat-card__label {
  align-items: flex-start;
  color: var(--lm-foreground);
  display: flex;
  font-size: 14px;
  font-weight: 600;
  gap: 6px;
  line-height: 1.3;
}

.stat-card__label-text {
  min-width: 0;
}

.stat-card__value {
  color: var(--lm-foreground);
  font-size: 26px;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  letter-spacing: -0.5px;
  line-height: 1.2;
  margin-top: 4px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.stat-card--quiet .stat-card__value {
  color: #9a98c4;
}

.stat-card__skeleton {
  margin: 8px 0 6px;
}

.stat-card__foot {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex-wrap: wrap;
  font-size: 12.5px;
  gap: 6px;
  margin-top: 4px;
}

.stat-card__note {
  min-width: 0;
}

.stat-card__go {
  color: var(--lm-primary);
  opacity: 0;
  position: absolute;
  right: 14px;
  top: 14px;
  transition: opacity 0.15s ease;
}

.stat-card--action:hover .stat-card__go,
.stat-card--action:focus-visible .stat-card__go {
  opacity: 1;
}

.stat-card--dense {
  gap: 0;
  min-height: 96px;
  padding: 14px 16px;
}

.stat-card--dense .stat-card__icon {
  display: none;
}

.stat-card--dense .stat-card__label {
  color: var(--lm-muted);
  font-size: 12.5px;
}

.stat-card--dense .stat-card__value {
  font-size: 21px;
}

.stat-card--dense .stat-card__foot {
  font-size: 12px;
}

@container (max-width: 300px) {
  .stat-card__value {
    font-size: 23px;
  }
}

@container (max-width: 250px) {
  .stat-card__value {
    font-size: 21px;
  }
}

@container (max-width: 200px) {
  .stat-card__icon {
    display: none;
  }
}

@container (max-width: 330px) {
  .stat-card--hero .stat-card__body {
    padding-right: 0;
  }

  .stat-card__art {
    display: none;
  }
}
</style>
