// Copyright © 2024 Ory Corp
// SPDX-License-Identifier: Apache-2.0

import { Settings } from "@ory/elements-react/theme"
import { SessionProvider } from "@ory/elements-react/client"
import { getSettingsFlow, OryPageParams } from "@ory/nextjs/app"
import "@ory/elements-react/theme/styles.css"

import { browserConfig } from "@/lib/browser-config"
import { withPublicRedirect } from "@/lib/public-redirect"

export default async function SettingsPage(props: OryPageParams) {
  const config = await browserConfig()
  const publicUrl = config.sdk?.url ?? ""
  const flow = await withPublicRedirect(publicUrl, () => getSettingsFlow(config, props.searchParams))

  if (!flow) {
    return null
  }

  return (
    <div className="flex flex-col gap-8 items-center mb-8">
      <SessionProvider baseUrl={publicUrl}>
        <Settings
          flow={flow}
          config={config}
          components={{
            Card: {},
          }}
        />
      </SessionProvider>
    </div>
  )
}
