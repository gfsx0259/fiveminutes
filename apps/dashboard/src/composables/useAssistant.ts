import { ref } from 'vue'

const open = ref(false)

export function useAssistant() {
  return { open }
}
