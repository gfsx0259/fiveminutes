import { ref } from 'vue'

const open = ref(false)

export function useHelp() {
  return { open }
}
