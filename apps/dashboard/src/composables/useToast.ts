import { ref } from 'vue'

export type ToastTone = 'default' | 'error'

export type ToastAction = {
  label: string
  run: () => void
}

export type ToastLinePart = {
  text: string
  icon?: string
  iconColor?: string
  flag?: string
}

export type ToastLine = string | { parts: ToastLinePart[] }

export type ToastContent = {
  title: string
  lines?: ToastLine[]
  tone?: ToastTone
  action?: ToastAction
}

const open = ref(false)
const content = ref<ToastContent>({ title: '', lines: [], tone: 'default' })
const timeoutMs = ref(2500)
const refreshHandler = ref<(() => void) | null>(null)
const action = ref<ToastAction | null>(null)

export function useToastState() {
  return { open, content, timeoutMs, refreshHandler, action }
}

export function hideToast(): void {
  open.value = false
  refreshHandler.value = null
}

export function dismissErrorToastIfOpen(): void {
  if (content.value.tone === 'error') {
    hideToast()
  }
}

export function showToast(text: string | ToastContent): void {
  refreshHandler.value = null
  action.value = null
  if (typeof text === 'string') {
    content.value = { title: text, lines: [], tone: 'default' }
    timeoutMs.value = 2500
  } else {
    content.value = {
      title: text.title,
      lines: text.lines ?? [],
      tone: text.tone ?? 'default',
    }
    action.value = text.action ?? null
    timeoutMs.value = text.action ? 6000 : text.lines?.length ? 4500 : 2800
  }
  open.value = true
}

export function showErrorToast(message: string, onRefresh?: () => void): void {
  action.value = null
  content.value = { title: message, lines: [], tone: 'error' }
  refreshHandler.value = onRefresh ?? null
  timeoutMs.value = onRefresh ? -1 : 6000
  open.value = true
}
