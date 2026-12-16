<template>
  <div class="ui-banner" :data-tone="tone" role="status">
    <span class="ui-banner__icon"><v-icon :icon="icon" size="20" /></span>
    <div class="ui-banner__text">
      <strong>{{ title }}</strong>
      <span v-if="text">{{ text }}</span>
    </div>
    <div v-if="$slots.default" class="ui-banner__actions">
      <slot />
    </div>
    <button v-if="dismissible" type="button" class="ui-banner__close" aria-label="Dismiss" @click="emit('dismiss')">
      <v-icon icon="mdi-close" size="18" />
    </button>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  title: string
  text?: string
  icon?: string
  tone?: 'warning' | 'danger' | 'info' | 'success'
  dismissible?: boolean
}>(), {
  text: '',
  icon: 'mdi-alert-outline',
  tone: 'warning',
  dismissible: false,
})

const emit = defineEmits<{
  dismiss: []
}>()
</script>

<style scoped>
.ui-banner {
  --banner-bg: var(--yellow-soft);
  --banner-fg: var(--yellow-strong);
  --banner-border: #f3d9a6;
  align-items: center;
  background: var(--banner-bg);
  border: 1px solid var(--banner-border);
  border-radius: 14px;
  display: flex;
  gap: 14px;
  padding: 12px 14px 12px 16px;
  position: relative;
}

.ui-banner[data-tone='danger'] {
  --banner-bg: #fff0f3;
  --banner-fg: #b82732;
  --banner-border: #f7c6d1;
}

.ui-banner[data-tone='info'] {
  --banner-bg: #f3f1ff;
  --banner-fg: var(--lm-primary-deep);
  --banner-border: var(--lm-border);
}

.ui-banner[data-tone='success'] {
  --banner-bg: var(--success-soft);
  --banner-fg: var(--success-strong);
  --banner-border: #bfe5ca;
}

.ui-banner__icon {
  align-items: center;
  background: #fff;
  border-radius: 10px;
  color: var(--banner-fg);
  display: inline-flex;
  flex: 0 0 36px;
  height: 36px;
  justify-content: center;
}

.ui-banner__text {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.ui-banner__text strong {
  color: var(--banner-fg);
  font-size: 14px;
  font-weight: 700;
}

.ui-banner__text span {
  color: var(--lm-foreground);
  font-size: 13px;
}

.ui-banner__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.ui-banner__close {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  height: 30px;
  justify-content: center;
  width: 30px;
}

.ui-banner__close:hover {
  background: rgb(255 255 255 / 60%);
}

@media (max-width: 640px) {
  .ui-banner {
    align-items: flex-start;
    flex-wrap: wrap;
  }

  .ui-banner__actions {
    padding-left: 50px;
    width: 100%;
  }

  .ui-banner__close {
    position: absolute;
    right: 8px;
    top: 8px;
  }

  .ui-banner:has(.ui-banner__close) .ui-banner__text {
    padding-right: 28px;
  }
}
</style>
