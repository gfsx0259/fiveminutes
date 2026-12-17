import { Recovery } from "@ory/elements-react/theme"
import { getRecoveryFlow, OryPageParams } from "@ory/nextjs/app"

import CustomCard from "@/components/custom-card";
import { browserConfig } from "@/lib/browser-config";
import { withPublicRedirect } from "@/lib/public-redirect";
import { ensureReturnTo } from "@/lib/return-to";

export default async function RecoveryPage(props: OryPageParams) {
  const config = await browserConfig()
  const publicUrl = config.sdk?.url ?? ""
  const params = await ensureReturnTo("/auth/recovery", props.searchParams)
  const flow = await withPublicRedirect(publicUrl, () => getRecoveryFlow(config, Promise.resolve(params)))

  if (!flow) {
    return null
  }

  return (
    <Recovery
      flow={flow}
      config={config}
      components={{
        Card: {
          Root: CustomCard,
        },
      }}
    />
  )
}
