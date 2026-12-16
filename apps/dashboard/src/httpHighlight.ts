/**
 * Colours the text of a CRM request or response for the dark code blocks:
 * keys stay plain, values glow yellow (like a postback preview), numbers and literals get their own tint.
 * Every piece is escaped here, so the result is safe for `v-html`.
 */

export function escapeHtml(text: string): string {
  return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
}

function value(text: string): string {
  return text === '' ? '' : `<mark>${escapeHtml(text)}</mark>`
}

const JSON_TOKEN = /("(?:\\.|[^"\\])*")(\s*:)?|(-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?\b|\btrue\b|\bfalse\b|\bnull\b)/g

function json(body: string): string {
  let html = ''
  let last = 0
  for (const match of body.matchAll(JSON_TOKEN)) {
    html += escapeHtml(body.slice(last, match.index))
    const [all, text, colon, literal] = match
    if (text !== undefined && colon !== undefined) {
      html += `<span class="k">${escapeHtml(text)}</span>${escapeHtml(colon)}`
    } else if (text !== undefined) {
      html += `"${value(text.slice(1, -1))}"`
    } else if (literal !== undefined) {
      html += `<span class="n">${escapeHtml(literal)}</span>`
    } else {
      html += escapeHtml(all)
    }
    last = match.index + all.length
  }

  return html + escapeHtml(body.slice(last))
}

/** `a=1&b=2` (form or query string): the part after each `=` is the value. */
function pairs(text: string): string {
  return text
    .split('&')
    .map((pair) => {
      const at = pair.indexOf('=')
      return at === -1 ? escapeHtml(pair) : `<span class="k">${escapeHtml(pair.slice(0, at))}</span>=${value(pair.slice(at + 1))}`
    })
    .join('&amp;')
}

/** A JSON document, a form body, or anything else (shown as it came). */
export function highlightBody(body: string): string {
  const text = body.trim()
  if (text.startsWith('{') || text.startsWith('[') || text.startsWith('"')) return json(body)
  if (/^[^\s=&]+=[^\s]*$/.test(text)) return pairs(text)

  return escapeHtml(body)
}

/** The query string of a URL carries values too. */
export function highlightUrl(url: string): string {
  const at = url.indexOf('?')

  return at === -1 ? escapeHtml(url) : `${escapeHtml(url.slice(0, at + 1))}${pairs(url.slice(at + 1))}`
}

export function highlightHeader(name: string, content: string): string {
  return `<span class="k">${escapeHtml(name)}</span>: ${value(content)}`
}
