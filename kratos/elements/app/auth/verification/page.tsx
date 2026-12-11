import { Verification } from "@ory/elements-react/theme"
import { getVerificationFlow, OryPageParams } from "@ory/nextjs/app"

import CustomCard from "@/components/custom-card";
import { browserConfig } from "@/lib/browser-config";
import { ensureReturnTo } from "@/lib/return-to";

export default async function VerificationPage(props: OryPageParams) {
  const config = await browserConfig()
  const params = await ensureReturnTo("/auth/verification", props.searchParams)
  const flow = await getVerificationFlow(config, Promise.resolve(params))

  if (!flow) {
    return null
  }

  return (
    <Verification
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
