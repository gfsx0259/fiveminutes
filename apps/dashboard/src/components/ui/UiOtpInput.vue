<template>
  <div class="otp" role="group" :aria-label="label" @paste.prevent="onPaste">
    <input
      v-for="(digit, index) in digits"
      :key="index"
      :ref="(el) => (boxes[index] = el as HTMLInputElement | null)"
      class="otp__box"
      :class="{ 'otp__box--filled': digit !== '', 'otp__box--invalid': invalid }"
      type="text"
      inputmode="numeric"
      pattern="[0-9]*"
      maxlength="1"
      :value="digit"
      :autocomplete="index === 0 ? 'one-time-code' : 'off'"
      :aria-label="`${label}, digit ${index + 1} of ${length}`"
      :disabled="disabled"
      @input="onInput(index, $event)"
      @keydown="onKeydown(index, $event)"
      @focus="select(index)"
    >
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'

/** A one-time code in separate boxes: type, paste or let the phone fill it in. The value is the digits typed so far. */
const props = withDefaults(defineProps<{
  modelValue: string
  length?: number
  label?: string
  disabled?: boolean
  invalid?: boolean
  autofocus?: boolean
}>(), { length: 6, label: 'Code', disabled: false, invalid: false, autofocus: false })

const emit = defineEmits<{
  'update:modelValue': [value: string]
  complete: [value: string]
}>()

const boxes = ref<Array<HTMLInputElement | null>>([])

const digits = computed(() => Array.from({ length: props.length }, (_, index) => props.modelValue[index] ?? ''))

function commit(value: string) {
  const clean = value.replace(/\D/g, '').slice(0, props.length)
  emit('update:modelValue', clean)
  if (clean.length === props.length) emit('complete', clean)
}

function focus(index: number) {
  const at = Math.min(Math.max(index, 0), props.length - 1)
  void nextTick(() => boxes.value[at]?.focus())
}

function select(index: number) {
  boxes.value[index]?.select()
}

function onInput(index: number, event: Event) {
  const box = event.target as HTMLInputElement
  const typed = box.value.replace(/\D/g, '')
  // Several digits at once: the phone filled the code in, or a paste went through the input.
  const next = [...digits.value]
  if (typed === '') {
    next[index] = ''
    box.value = ''
    commit(next.join(''))
    return
  }
  for (const [offset, digit] of [...typed].entries()) {
    if (index + offset < props.length) next[index + offset] = digit
  }
  box.value = next[index] ?? ''
  commit(next.join(''))
  focus(index + typed.length)
}

function onKeydown(index: number, event: KeyboardEvent) {
  if (event.key === 'Backspace' && digits.value[index] === '' && index > 0) {
    event.preventDefault()
    const next = [...digits.value]
    next[index - 1] = ''
    commit(next.join(''))
    focus(index - 1)
  } else if (event.key === 'ArrowLeft') {
    event.preventDefault()
    focus(index - 1)
  } else if (event.key === 'ArrowRight') {
    event.preventDefault()
    focus(index + 1)
  }
}

function onPaste(event: ClipboardEvent) {
  const text = event.clipboardData?.getData('text') ?? ''
  const clean = text.replace(/\D/g, '').slice(0, props.length)
  if (clean === '') return
  commit(clean)
  focus(clean.length)
}

onMounted(() => {
  if (props.autofocus) focus(props.modelValue.length)
})

defineExpose({ focus: () => focus(props.modelValue.length) })
</script>

<style scoped>
.otp {
  display: flex;
  gap: 12px;
}

.otp__box {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  caret-color: var(--lm-primary);
  color: var(--lm-foreground);
  font: inherit;
  font-size: 28px;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  height: 68px;
  min-width: 0;
  padding: 0;
  text-align: center;
  transition: border-color 0.15s, box-shadow 0.15s, background 0.15s;
  width: 56px;
}

.otp__box::placeholder {
  color: #c4c6da;
}

.otp__box--filled {
  background: #f7f4ff;
  border-color: #cfc8ff;
}

.otp__box:focus {
  border-color: var(--lm-primary);
  box-shadow: 0 0 0 3px rgb(91 69 232 / 16%);
  outline: none;
}

.otp__box--invalid {
  background: #fff7f8;
  border-color: #e5484d;
}

.otp__box--invalid:focus {
  border-color: #e5484d;
  box-shadow: 0 0 0 3px rgb(229 72 77 / 16%);
}

.otp__box:disabled {
  opacity: 0.6;
}

@media (max-width: 520px) {
  /* On a phone the boxes share the row evenly, so the code fills the width. */
  .otp { gap: 8px; width: 100%; }
  .otp__box { flex: 1 1 0; font-size: 26px; height: 60px; max-width: 56px; width: auto; }
}
</style>
