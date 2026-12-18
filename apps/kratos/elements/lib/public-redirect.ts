import { redirect } from "next/navigation"

import { rewriteInternalKratos } from "@/lib/public-kratos"

const REDIRECT_PREFIX = "NEXT_REDIRECT;"

export async function withPublicRedirect<T>(publicUrl: string, run: () => Promise<T>): Promise<T> {
  try {
    return await run()
  } catch (error) {
    const digest = (error as { digest?: unknown } | null)?.digest
    if (typeof digest !== "string" || !digest.startsWith(REDIRECT_PREFIX)) {
      throw error
    }

    const target = digest.split(";").find((part) => part.startsWith("http"))
    if (!target) {
      throw error
    }

    const rewritten = rewriteInternalKratos(target, publicUrl)
    if (rewritten === target) {
      throw error
    }

    return redirect(rewritten)
  }
}
