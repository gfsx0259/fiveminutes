import { redirect } from "next/navigation"

const REDIRECT_PREFIX = "NEXT_REDIRECT;"

export async function withPublicRedirect<T>(publicUrl: string, run: () => Promise<T>): Promise<T> {
  try {
    return await run()
  } catch (error) {
    const digest = (error as { digest?: unknown } | null)?.digest
    // ORY_SDK_URL is read at runtime. NEXT_PUBLIC_* is baked in at build and was empty.
    const internal = (process.env.ORY_SDK_URL ?? "http://rider-kratos:4433").replace(/\/$/, "")
    if (typeof digest !== "string" || !digest.startsWith(REDIRECT_PREFIX)) {
      throw error
    }

    const target = digest.split(";").find((part) => part.startsWith(internal))
    if (!target) {
      throw error
    }

    return redirect(publicUrl.replace(/\/$/, "") + target.slice(internal.length))
  }
}
