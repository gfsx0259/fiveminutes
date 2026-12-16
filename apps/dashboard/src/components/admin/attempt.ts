import { readonly, ref } from 'vue'
import { showToast } from '@/composables/useToast'

const running = ref(false)

export const saving = readonly(running)

export async function attempt(action: () => Promise<unknown>, title = 'Not saved'): Promise<boolean> {
  if (running.value) return false
  running.value = true
  try {
    await action()
    return true
  } catch (failure) {
    showToast({ title, lines: [failure instanceof Error ? failure.message : 'Something went wrong, try again'], tone: 'error' })
    return false
  } finally {
    running.value = false
  }
}
