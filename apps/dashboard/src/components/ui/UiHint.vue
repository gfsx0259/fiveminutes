<template>
  <v-tooltip location="top" max-width="280" :text="text">
    <template #activator="{ props: activator }">
      <span class="ui-hint" v-bind="activator" tabindex="0" role="img" :aria-label="text">
        <v-icon icon="mdi-help-circle-outline" :size="size" />
      </span>
    </template>
  </v-tooltip>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  text: string
  size?: number
}>(), {
  size: 15,
})
</script>

<style scoped>
.ui-hint {
  align-items: center;
  border-radius: 50%;
  color: #9a98c4;
  cursor: help;
  display: inline-flex;
  flex: 0 0 auto;
  justify-content: center;
  vertical-align: middle;
}

.ui-hint:hover,
.ui-hint:focus-visible {
  color: var(--lm-primary);
  outline: none;
}
</style>
