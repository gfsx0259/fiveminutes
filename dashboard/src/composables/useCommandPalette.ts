import { ref } from 'vue'

const open = ref(false)

export const paletteShortcut = typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘K' : 'Ctrl K'

export function useCommandPalette() {
  return { open }
}
