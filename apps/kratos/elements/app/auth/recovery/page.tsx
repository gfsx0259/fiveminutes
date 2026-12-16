import { Recovery } from "@ory/elements-react/theme"
import { getRecoveryFlow, OryPageParams } from "@ory/nextjs/app"

import CustomCard from "@/components/custom-card";
import { browserConfig } from "@/lib/browser-config";
import { ensureReturnTo } from "@/lib/return-to";

export default async function RecoveryPage(props: OryPageParams) {
  const config = await browserConfig()
  const params = await ensureReturnTo("/auth/recovery", props.searchParams)
  const flow = await getRecoveryFlow(config, Promise.resolve(params))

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
