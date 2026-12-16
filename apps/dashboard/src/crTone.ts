/** Declared / affiliate CR → StatusChip tone (same bands as Presets). */
export function crTone(cr: number): string {
  if (cr < 10) return 'error'
  if (cr < 15) return 'warning'
  return 'success'
}
