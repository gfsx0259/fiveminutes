"use client"

import { useEffect } from "react"
import { publicLogoutUrl } from "@/lib/public-logout"

export default function LogoutPage() {
  useEffect(() => {
    // A cabinet address brings the person back to the signed-out card. Sign-out ends on the login form.
    const returnTo = `${window.location.origin}/auth/login`

    fetch(`/self-service/logout/browser?return_to=${encodeURIComponent(returnTo)}`, {
      credentials: "include",
      headers: { accept: "application/json" },
    })
      .then(async (response) => {
        if (!response.ok) {
          window.location.replace(returnTo)
          return
        }
        const body = await response.json() as { logout_url?: string }
        if (!body.logout_url) {
          window.location.replace(returnTo)
          return
        }
        window.location.replace(publicLogoutUrl(body.logout_url, window.location))
      })
      .catch(() => {
        window.location.replace(returnTo)
      })
  }, [])

  return (
    <main style={{ fontFamily: "ui-sans-serif, system-ui, sans-serif", padding: 32 }}>
      Signing out…
    </main>
  )
}
