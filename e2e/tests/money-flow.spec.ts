import { test, expect } from '@playwright/test'
import { Api, KeyApi } from '../fixtures/api'
import type { Role } from '../fixtures/env'
import { freeGeo, type Geo } from '../fixtures/geo'
import { newCast, openInvites, register, type Cast } from '../fixtures/organization'
import { dialog, field, openMenu, pick, signIn, snap } from '../fixtures/ui'

/**
 * The main road of the marketplace, told through the cabinets.
 *
 * The admin of an organization opens a preset. A partner orders leads on it and a buyer promises to deliver them.
 * The admin lets the buyer in, the buyer sends leads, the leads are sold to the order and the money moves:
 * the partner pays the order price, the buyer gets it minus the platform fee.
 */
test.describe.configure({ mode: 'serial' })

const QUANTITY = 4
const ORDER_PRICE = 50
const BASE_PRICE = 40
const FEE_PERCENT = 10

let cast: Cast
let geo: Geo
const sessions: Record<string, string> = {}
/** The authenticator key of whoever signs in with a second factor: the admin. */
const secrets: Record<string, string | undefined> = {}

test.beforeAll(async () => {
  // The organization and its people are a fixture: the story starts with everybody signed up.
  cast = newCast()
  openInvites(cast)
  for (const role of Object.keys(cast.emails) as Role[]) {
    const person = await register(cast.emails[role], role)
    sessions[role] = person.session
    secrets[role] = person.secret
  }
  const used = await new Api(sessions.admin).get('/presets')
  geo = freeGeo(new Set<string>((used.body.presets ?? []).map((p: { country: string }) => p.country)))
})

test('A lead is sold to an order and the money moves', async ({ page }) => {
  await test.step('The admin opens a preset', async () => {
    await signIn(page, 'admin', cast.emails.admin, secrets.admin)
    await openMenu(page, 'Presets')
    await page.getByRole('button', { name: 'Create' }).click()

    const form = dialog(page)
    await pick(page, field(form, 'Country'), new RegExp(`^\\s*${geo.code}\\s*—`), geo.name)
    await pick(page, field(form, 'Vertical'), 'Gambling')
    await pick(page, field(form, 'Traffic source'), 'Facebook')
    await pick(page, field(form, 'Payment model'), 'CPL')
    await field(form, 'Age').locator('input').fill('25-34')
    await pick(page, field(form, 'Gender'), 'Male')
    await field(form, 'CR').locator('input').fill('20')
    await field(form, 'Base price').locator('input').fill(String(BASE_PRICE))
    await snap(page, 'Preset form')
    await form.getByRole('button', { name: 'Save' }).click()

    const row = page.locator('table tbody tr').filter({ hasText: new RegExp(`${geo.code}.*Facebook.*\\$${BASE_PRICE}\\.00`) })
    await expect(row).toBeVisible()
    await snap(page, 'The preset is in the catalog')
  })

  await test.step('The partner tops up the wallet and orders leads on the preset', async () => {
    await signIn(page, 'partner', cast.emails.partner)
    // One click adds $100, an order of four leads at $50 needs two.
    for (const balance of ['$100.00', '$200.00']) {
      await page.locator('.lm-topbar-wallet__deposit').click()
      await expect(page.locator('.lm-topbar-wallet__amount')).toHaveText(balance)
    }

    await openMenu(page, 'Buy leads')
    await page.locator('table tbody tr').filter({ hasText: geo.name }).getByRole('button', { name: 'Order' }).click()

    const form = dialog(page)
    await field(form, 'Quantity').locator('input').fill(String(QUANTITY))
    await field(form, 'Price').locator('input').fill(String(ORDER_PRICE))
    // The default opening is the next full hour, which near midnight leaves no room before closing.
    await form.getByLabel('Opens', { exact: true }).fill('00:00')
    await form.getByLabel('Closes', { exact: true }).fill('23:59')
    await form.getByLabel('Closes', { exact: true }).press('Tab')
    await expect(form).toContainText('Total cost')
    await snap(page, 'Order form')
    await form.getByRole('button', { name: 'Create order' }).click()
    await expect(form).toBeHidden()

    await openMenu(page, 'My orders')
    const order = page.locator('table tbody tr').filter({ hasText: geo.name })
    await expect(order).toContainText(`0 / ${QUANTITY}`)
    await expect(order).toContainText('In progress')
    await snap(page, 'The order is open')
  })

  await test.step('The buyer sees the cap and offers to fill it', async () => {
    await signIn(page, 'buyer', cast.emails.buyer)
    await openMenu(page, 'Demands')
    // A row is found by its country cell: the row text has no spaces between the cells.
    const cap = page.locator('table tbody tr').filter({ has: page.locator('td', { hasText: new RegExp(`^\\s*${geo.code}\\s*$`) }) })
    await expect(cap).toContainText(`0 / ${QUANTITY}`)
    await snap(page, 'The cap formed from the orders')

    await cap.getByRole('button', { name: 'Accept' }).click()
    await dialog(page).locator('#demand-daily-cap').fill(String(QUANTITY))
    await snap(page, 'The offer')
    await dialog(page).getByRole('button', { name: 'Accept' }).click()
    await expect(dialog(page)).toBeHidden()

    await page.getByText('My Accepted', { exact: false }).first().click()
    await expect(page.locator('table tbody tr').filter({ hasText: 'Under Review' })).toBeVisible()
    await snap(page, 'The offer waits for the admin')
  })

  await test.step('The admin approves the offer', async () => {
    await signIn(page, 'admin', cast.emails.admin, secrets.admin)
    await openMenu(page, 'Offers')
    const offer = page.locator('table tbody tr').filter({ hasText: cast.emails.buyer })
    await expect(offer).toContainText('pending')
    await offer.getByRole('button', { name: 'Approve' }).click()
    await expect(offer).toContainText('approved')
    await snap(page, 'The offer is approved')
  })

  let apiKey = ''
  await test.step('The buyer takes an API key', async () => {
    await signIn(page, 'buyer', cast.emails.buyer)
    await openMenu(page, 'Integration')
    await page.getByRole('button', { name: 'Generate API key' }).click()
    apiKey = (await page.locator('.key-row__value').innerText()).trim()
    expect(apiKey.length).toBeGreaterThan(16)
    await snap(page, 'The key')
  })

  const sent: string[] = []
  await test.step('The buyer sends the leads from their server', async () => {
    const server = new KeyApi(apiKey)
    for (let n = 0; n < QUANTITY; n++) {
      const reply = await server.post('/v1/lead', lead(geo.code, n))
      expect(reply.status, JSON.stringify(reply.body)).toBe(200)
      sent.push(reply.body.uuid)
    }
  })

  await test.step('The leads are sold to the order', async () => {
    const partner = new Api(sessions.partner)
    await expect
      .poll(
        async () => {
          const reply = await partner.get('/leads')
          const mine = (reply.body.leads ?? []).filter((l: { uuid: string }) => sent.includes(l.uuid))
          return mine.map((l: { status: string }) => l.status).sort()
        },
        { timeout: 60_000, intervals: [1000] },
      )
      .toEqual(Array(QUANTITY).fill('sold'))
  })

  await test.step('The partner paid and the buyer was paid', async () => {
    const balance = async (role: string): Promise<number> => {
      const reply = await new Api(sessions[role]).get('/session')
      return reply.body.user.balanceCents
    }
    const charged = QUANTITY * ORDER_PRICE
    const paid = (charged * (100 - FEE_PERCENT)) / 100
    // The settlement goes through Kafka and a worker, so the balances catch up a moment after the sale.
    await expect.poll(() => balance('partner'), { timeout: 60_000, intervals: [1000] }).toBe(200 * 100 - charged * 100)
    await expect.poll(() => balance('buyer'), { timeout: 60_000, intervals: [1000] }).toBe(paid * 100)

    await signIn(page, 'partner', cast.emails.partner)
    await expect(page.locator('.lm-topbar-wallet__amount')).toHaveText('$0.00')
    await openMenu(page, 'Transactions')
    await expect(page.locator('main')).toContainText(new RegExp(`Lead charges\\s*−\\$${charged}\\.00\\s*${QUANTITY} transactions`))
    await snap(page, 'The partner wallet')

    await signIn(page, 'buyer', cast.emails.buyer)
    await expect(page.locator('.lm-topbar-wallet__amount')).toHaveText(`$${paid}.00`)
    await openMenu(page, 'Transactions')
    await expect(page.locator('main')).toContainText(new RegExp(`Lead payouts\\s*\\+\\$${paid}\\.00\\s*${QUANTITY} transactions`))
    await snap(page, 'The buyer wallet')
  })
})

/** A lead of the preset. The phone is a valid number, different for every lead. */
function lead(country: string, n: number) {
  return {
    phone: `+1650253${String(1000 + n * 37).padStart(4, '0')}`,
    email: `lead-${Date.now().toString(36)}-${n}@example.com`,
    country_code: country,
    ip: '203.0.113.10',
    first_name: 'Ada',
    last_name: 'Lovelace',
    vertical: 'gambling',
    traffic_source: 'facebook',
    age: '25-34',
    gender: 'm',
  }
}
