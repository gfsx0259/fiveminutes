import { expect, test, type Locator, type Page } from '@playwright/test'
import { host, PASSWORD, type Role } from './env'
import { totpCode } from './totp'

/**
 * Opens the cabinet of a role and signs in on the identity page like a person would.
 * The identity page is a dev server and now and then fails on a cold start, so a failed attempt is repeated.
 * A person with a second factor passes the key of the authenticator app and is asked for a code after the password.
 */
export async function signIn(page: Page, role: Role, email: string, secret?: string): Promise<void> {
  await signOut(page)
  for (let attempt = 1; ; attempt++) {
    try {
      await attemptSignIn(page, role, email, secret)
      return
    } catch (failure) {
      if (attempt === 3) {
        throw failure
      }
      await page.context().clearCookies()
    }
  }
}

async function attemptSignIn(page: Page, role: Role, email: string, secret?: string): Promise<void> {
  await page.goto(host(role))
  const enter = page.getByRole('button', { name: 'Sign in', exact: true })
  // The cabinet dev server sometimes serves a blank page on a cold start. A reload fixes it.
  await reloadIfBlank(page, enter)
  await enter.click({ timeout: 40_000 })
  // The form must hydrate before it is sent, or the browser posts it without the CSRF token.
  await page.locator('input[name=identifier]').waitFor({ timeout: 60_000 })
  await page.waitForLoadState('networkidle')
  await page.locator('input[name=identifier]').fill(email)
  await page.locator('input[name=password]').fill(PASSWORD)
  await page.locator('button[type=submit]').click()
  if (secret !== undefined) {
    const code = page.locator('input[name=totp_code]')
    await code.waitFor({ timeout: 60_000 })
    await page.waitForLoadState('networkidle')
    await code.fill(totpCode(secret))
    await page.locator('button[type=submit]').click()
  }
  await page.waitForURL(new RegExp(`^${host(role).replace(/\./g, '\\.')}/`), { timeout: 20_000 })
  await expect(page.getByText(email)).toBeVisible()
}

/** Opens a page from the left menu. */
export async function openMenu(page: Page, title: string): Promise<void> {
  await page.locator('nav, aside').getByText(title, { exact: true }).first().click()
}

/** A form row of the cabinet: label on top, control below. */
export function field(scope: Page | Locator, label: string): Locator {
  return scope.locator('.ui-field').filter({ hasText: new RegExp(`^\\s*${label}`) })
}

/** Picks an option in the cabinet select. The menu is rendered in an overlay, so it is searched on the page. */
export async function pick(page: Page, row: Locator, option: string | RegExp, search?: string): Promise<void> {
  await row.locator('button.ui-select').click()
  if (search !== undefined) {
    await page.locator('.ui-select__search').fill(search)
  }
  await page.locator('.ui-select-menu .ui-select__option').filter({ hasText: option }).first().click()
}

/** The open dialog. */
export function dialog(page: Page): Locator {
  return page.locator('.v-overlay--active .v-card').last()
}

/** Leaves through the Logout of the menu when somebody is signed in. */
async function signOut(page: Page): Promise<void> {
  const logout = page.getByText('Logout', { exact: true })
  if (await logout.isVisible().catch(() => false)) {
    await logout.click()
    // The cabinet dev server sometimes serves a blank page after the redirect. A reload fixes it.
    const enter = page.getByRole('button', { name: 'Sign in', exact: true })
    await reloadIfBlank(page, enter)
    await enter.waitFor({ timeout: 60_000 })
  }
  await page.context().clearCookies()
}

/** Puts a screenshot of the moment into the report, under the step that is running. */
export async function snap(page: Page, title: string): Promise<void> {
  await test.info().attach(title, { body: await page.screenshot(), contentType: 'image/png' })
}

/** Waits a while for the element and reloads once when the page stays blank. */
async function reloadIfBlank(page: Page, element: Locator): Promise<void> {
  const shown = await element.waitFor({ timeout: 20_000 }).then(() => true, () => false)
  if (!shown) {
    await page.reload()
  }
}
