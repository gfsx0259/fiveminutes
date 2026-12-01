import { Agent, fetch as undiciFetch } from 'undici'
import { APEX } from './env'

// Node does not know the local test domain, so every connection to it goes to this machine.
const local = new Agent({
  connect: {
    rejectUnauthorized: false,
    lookup: (hostname, options, callback) => {
      const address = hostname.endsWith(`.${APEX}`) ? '127.0.0.1' : undefined
      if (address === undefined) {
        throw new Error(`Refusing to resolve ${hostname}`)
      }
      if (typeof options === 'object' && options.all) {
        callback(null, [{ address, family: 4 }] as never, undefined as never)
        return
      }
      callback(null, address, 4)
    },
  },
})

export interface Reply {
  status: number
  body: any
  cookies: Record<string, string>
}

/** A tiny client with a cookie jar. Enough for Kratos flows and for the API with a bearer key. */
export class Http {
  private jar: Record<string, string> = {}

  constructor(private readonly headers: Record<string, string> = {}) {}

  async request(method: string, url: string, body?: unknown, headers: Record<string, string> = {}): Promise<Reply> {
    const cookie = Object.entries(this.jar).map(([k, v]) => `${k}=${v}`).join('; ')
    const response = await undiciFetch(url, {
      method,
      dispatcher: local,
      redirect: 'manual',
      headers: {
        Accept: 'application/json',
        ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
        ...(cookie === '' ? {} : { Cookie: cookie }),
        ...this.headers,
        ...headers,
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    })

    for (const line of response.headers.getSetCookie()) {
      const [pair] = line.split(';')
      const at = pair.indexOf('=')
      this.jar[pair.slice(0, at).trim()] = pair.slice(at + 1).trim()
    }

    const text = await response.text()
    let parsed: unknown = text
    try {
      parsed = JSON.parse(text)
    } catch {
      // not JSON, keep the text
    }

    return { status: response.status, body: parsed, cookies: { ...this.jar } }
  }

  get(url: string, headers?: Record<string, string>) {
    return this.request('GET', url, undefined, headers)
  }

  post(url: string, body?: unknown, headers?: Record<string, string>) {
    return this.request('POST', url, body ?? {}, headers)
  }
}
