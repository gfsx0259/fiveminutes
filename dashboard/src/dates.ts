export function stamp(at: number | string | null, now = Date.now()): string {
  if (at === null || at === '') return '—'
  const moment = new Date(typeof at === 'number' ? at : Date.parse(at))
  if (Number.isNaN(moment.getTime())) return '—'
  const sameYear = moment.getFullYear() === new Date(now).getFullYear()
  const day = moment.toLocaleDateString('en-GB', sameYear ? { day: 'numeric', month: 'short' } : { day: 'numeric', month: 'short', year: 'numeric' })
  const time = moment.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })
  return `${day}, ${time}`
}

export function dayTitle(at: number, now = Date.now()): string {
  const day = new Date(at)
  day.setHours(0, 0, 0, 0)
  const today = new Date(now)
  today.setHours(0, 0, 0, 0)
  const diff = Math.round((today.getTime() - day.getTime()) / 86_400_000)
  if (diff === 0) return 'Today'
  if (diff === 1) return 'Yesterday'
  const sameYear = day.getFullYear() === today.getFullYear()
  return day.toLocaleDateString('en-GB', sameYear ? { weekday: 'short', day: 'numeric', month: 'short' } : { day: 'numeric', month: 'short', year: 'numeric' })
}
