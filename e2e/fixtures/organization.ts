import { execFileSync } from 'node:child_process'
import { API_CONTAINER, APEX, host, PASSWORD, type Role } from './env'
import { Http } from './http'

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

/** Signs a person up through Kratos exactly like the registration page does. The API accepts it by invite. Returns the session cookie. */
export async function register(email: string): Promise<string> {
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

  return done.cookies.ory_kratos_session
}
