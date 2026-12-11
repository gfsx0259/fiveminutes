import { redirect } from "next/navigation"

const REDIRECT_PREFIX = "NEXT_REDIRECT;"

export async function withPublicRedirect<T>(publicUrl: string, run: () => Promise<T>): Promise<T> {
  try {
    return await run()
  } catch (error) {
    const digest = (error as { digest?: unknown } | null)?.digest
    const internal = (process.env.NEXT_PUBLIC_ORY_SDK_URL ?? "").replace(/\/$/, "")
    if (typeof digest !== "string" || !digest.startsWith(REDIRECT_PREFIX) || internal === "") {
      throw error
    }

    const target = digest.split(";").slice(2, -2).join(";")
    if (!target.startsWith(internal)) {
      throw error
    }

    return redirect(publicUrl.replace(/\/$/, "") + target.slice(internal.length))
  }
}
