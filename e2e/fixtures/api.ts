import { host } from './env'
import { Http } from './http'

/** Reads and prepares things over the API as one signed-in person. For checks and setup, not for the story itself. */
export class Api {
  private readonly http: Http

  constructor(session: string, extra: Record<string, string> = {}) {
    this.http = new Http({ Cookie: `ory_kratos_session=${session}`, ...extra })
  }

  get(path: string) {
    return this.http.get(`${host('api')}${path}`)
  }

  post(path: string, body?: unknown) {
    return this.http.post(`${host('api')}${path}`, body)
  }
}

/** The key of a person is a bearer token and has no session. */
export class KeyApi {
  private readonly http: Http

  constructor(key: string) {
    this.http = new Http({ Authorization: `Bearer ${key}` })
  }

  post(path: string, body?: unknown) {
    return this.http.post(`${host('api')}${path}`, body)
  }
}
