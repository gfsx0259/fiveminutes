import { PropsWithChildren } from "react"

import AuthShell from "@/components/auth-shell"

export default function SettingsLayout({ children }: PropsWithChildren) {
  return <AuthShell>{children}</AuthShell>
}
