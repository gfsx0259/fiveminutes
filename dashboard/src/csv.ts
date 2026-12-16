const FORMULA = /^[=@\t\r]/
const SIGNED = /^[+-]/
const NUMBER = /^[+-]?[$€£]?\s?\d[\d\s,.]*%?$/

function csvCell(value: string): string {
  const formula = FORMULA.test(value) || (SIGNED.test(value) && !NUMBER.test(value))
  const safe = formula ? `'${value}` : value
  return `"${safe.replaceAll('"', '""')}"`
}

export function downloadCsv(filename: string, rows: string[][]): void {
  const lines = rows.map((row) => row.map(csvCell).join(',')).join('\r\n')
  const blob = new Blob([lines], { type: 'text/csv;charset=utf-8' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  link.click()
  URL.revokeObjectURL(url)
}
