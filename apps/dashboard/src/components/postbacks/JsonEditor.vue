<template>
  <div ref="host" class="json-editor" />
</template>

<script setup lang="ts">
import { defaultKeymap, history, historyKeymap } from '@codemirror/commands'
import { json } from '@codemirror/lang-json'
import { EditorState, Prec } from '@codemirror/state'
import { oneDark } from '@codemirror/theme-one-dark'
import { EditorView, keymap, placeholder } from '@codemirror/view'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps<{
  modelValue: string
  id?: string
  label?: string
  placeholder?: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
}>()

const host = ref<HTMLElement | null>(null)
let view: EditorView | null = null

function hint(text: string): HTMLElement {
  const node = document.createElement('span')
  node.style.whiteSpace = 'pre-wrap'
  node.textContent = text
  return node
}

onMounted(() => {
  if (!host.value) return
  view = new EditorView({
    parent: host.value,
    state: EditorState.create({
      doc: props.modelValue,
      extensions: [
        json(),
        history(),
        oneDark,
        EditorView.lineWrapping,
        keymap.of([...defaultKeymap, ...historyKeymap]),
        placeholder(hint(props.placeholder ?? '')),
        EditorView.contentAttributes.of({
          ...(props.id ? { id: props.id } : {}),
          ...(props.label ? { 'aria-label': props.label } : {}),
          spellcheck: 'false',
        }),
        EditorView.updateListener.of((update) => {
          if (update.docChanged) emit('update:modelValue', update.state.doc.toString())
        }),
        Prec.highest(EditorView.theme({
          '&': { backgroundColor: '#10132d', fontSize: '13.5px', height: '100%' },
          '&.cm-focused': { outline: 'none' },
          '.cm-scroller': {
            fontFamily: 'ui-monospace, SFMono-Regular, Menlo, monospace',
            lineHeight: '1.5',
            overflow: 'auto',
          },
          '.cm-content': { padding: '10px 4px' },
          '.cm-line': { padding: '0 12px' },
          '.cm-activeLine': { backgroundColor: 'transparent' },
          '.cm-placeholder': { color: '#6c7194' },
        })),
      ],
    }),
  })
})

onBeforeUnmount(() => {
  view?.destroy()
  view = null
})

watch(() => props.modelValue, (value) => {
  if (!view || view.state.doc.toString() === value) return
  view.dispatch({ changes: { from: 0, to: view.state.doc.length, insert: value } })
})

/** Put text where the caret is (replacing any selection) and keep typing from there. */
function insertAtCursor(text: string): void {
  if (!view) return
  view.dispatch(view.state.replaceSelection(text))
  view.focus()
}

defineExpose({ insertAtCursor })
</script>

<style scoped>
.json-editor {
  border: 1px solid #10132d;
  border-radius: 9px;
  height: 190px;
  min-height: 96px;
  overflow: hidden;
  resize: vertical;
}

.json-editor:focus-within {
  border-color: var(--lm-primary);
}

.json-editor :deep(.cm-editor) {
  height: 100%;
}
</style>
