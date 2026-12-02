import { execFileSync } from 'node:child_process'
import { API_CONTAINER, APEX, host, PASSWORD, type Role } from './env'
import { Http } from './http'
import { totpCode } from './totp'

export interface Cast {
  run: string
  emails: Record<Role, string>
}

/** One run, one set of people. The organization stays, the people are new each time. */
export function newCast(): Cast {
  const run = Date.now().toString(36)
  return {
    run,
    emails: {
      admin: `admin-${run}@${APEX}`,
      partner: `partner-${run}@${APEX}`,
      buyer: `buyer-${run}@${APEX}`,
    },
  }
}

/** Creates the organization if it is missing and opens an invite for every person. */
export function openInvites(cast: Cast): void {
  const invites = (Object.keys(cast.emails) as Role[]).map((role) => `${cast.emails[role]}:${role}`)
  execFileSync('docker', ['exec', API_CONTAINER, 'php', 'yii', 'dev:org', APEX, '--name=E2E', ...invites], {
    stdio: 'pipe',
  })
}

export interface Person {
  /** The session cookie. */
  session: string
  /** The key of the authenticator app, for a person who signs in with a second factor. */
  secret?: string
}

/**
 * Signs a person up through Kratos exactly like the registration page does. The API accepts it by invite.
 * An admin works only with a second factor, so the admin sets it up right away, like the cabinet asks at the first sign-in.
 */
export async function register(email: string, role: Role): Promise<Person> {
  const http = new Http()
  const flow = await http.get(`${host('id')}/self-service/registration/browser`)
  const nodes: any[] = flow.body?.ui?.nodes ?? []
  const csrf = nodes.find((n) => n.attributes?.name === 'csrf_token')?.attributes?.value ?? ''
  const done = await http.post(flow.body.ui.action, {
    csrf_token: csrf,
    method: 'password',
    password: PASSWORD,
    'traits.email': email,
  })
  if (done.status !== 200) {
    throw new Error(`Registration of ${email} failed: ${done.status} ${JSON.stringify(done.body).slice(0, 400)}`)
  }

  const session = done.cookies.ory_kratos_session

  return role === 'admin' ? { session, secret: await turnOnSecondFactor(http, email) } : { session }
}

/** Reads the key of a fresh settings flow and confirms it with a code. The session of the jar gets the second factor at once. */
async function turnOnSecondFactor(http: Http, email: string): Promise<string> {
  const flow = await http.get(`${host('id')}/self-service/settings/browser`)
  const nodes: any[] = flow.body?.ui?.nodes ?? []
  const csrf = nodes.find((n) => n.attributes?.name === 'csrf_token')?.attributes?.value ?? ''
  const secret: string = nodes.find((n) => n.attributes?.id === 'totp_secret_key')?.attributes?.text?.text ?? ''
  const done = await http.post(flow.body.ui.action, { csrf_token: csrf, method: 'totp', totp_code: totpCode(secret) })
  if (done.status !== 200 || done.body?.state !== 'success') {
    throw new Error(`Second factor of ${email} failed: ${done.status} ${JSON.stringify(done.body).slice(0, 400)}`)
  }

  return secret
}
