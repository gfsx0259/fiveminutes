import { defineConfig } from '@playwright/test'
import { APEX } from './fixtures/env'

// The browser resolves the test organization itself, so nothing has to be added to /etc/hosts.
const resolveLocally = `--host-resolver-rules=MAP *.${APEX} 127.0.0.1`

export default defineConfig({
  testDir: './tests',
  outputDir: './results',
  timeout: 5 * 60_000,
  expect: { timeout: 30_000 },
  workers: 1,
  fullyParallel: false,
  reporter: [['list'], ['html', { open: 'never', outputFolder: 'report' }]],
  use: {
    ignoreHTTPSErrors: true,
    // The order form takes the browser zone, so the day of the run must not depend on the machine.
    timezoneId: 'UTC',
    locale: 'en-US',
    viewport: { width: 1440, height: 900 },
    video: { mode: 'on', size: { width: 1440, height: 900 } },
    screenshot: 'on',
    trace: 'on',
    actionTimeout: 30_000,
    launchOptions: { args: [resolveLocally], slowMo: 150 },
  },
})
