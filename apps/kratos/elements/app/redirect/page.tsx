"use client"

import { useEffect } from "react"

import AuthShell from "@/components/auth-shell"

type SessionResponse = {
  user?: { role?: string }
  secondFactorPending?: boolean
}

function apexOf(hostname: string): string {
  return hostname.split(".").slice(-2).join(".")
}

function cabinetHost(role: string): string | null {
  if (role === "partner") return "partner"
  if (role === "buyer") return "affiliate"
  if (role === "admin") return "admin"
  return null
}

export default function RedirectPage() {
  useEffect(() => {
    const apex = apexOf(window.location.hostname)
    const here = `${window.location.origin}/redirect`

    fetch(`https://api.${apex}/session`, { credentials: "include" })
      .then(async (response) => {
        if (response.status === 401) {
          const body = await response.json().catch(() => null) as SessionResponse | null
          const login = body?.secondFactorPending
            ? `/auth/login?aal=aal2&return_to=${encodeURIComponent(here)}`
            : "/auth/login"
          window.location.replace(login)
          return
        }
        if (!response.ok) {
          window.location.replace("/auth/no-access")
          return
        }

        const body = await response.json() as SessionResponse
        const host = cabinetHost(body.user?.role ?? "")
        if (!host) {
          window.location.replace("/auth/no-access")
          return
        }
        window.location.replace(`https://${host}.${apex}/`)
      })
      .catch(() => {
        window.location.replace("/auth/login")
      })
  }, [])

  return (
    <AuthShell>
      <div className="flex flex-col items-center gap-4 py-16" role="status" aria-live="polite">
        <span className="h-8 w-8 animate-spin rounded-full border-2 border-gray-200 border-t-gray-900" />
        <p className="text-sm text-gray-500">Redirecting…</p>
      </div>
    </AuthShell>
  )
}
