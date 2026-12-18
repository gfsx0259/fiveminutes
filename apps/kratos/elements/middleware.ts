// Copyright © 2024 Ory Corp
// SPDX-License-Identifier: Apache-2.0

import { NextRequest, NextResponse } from "next/server"
import { createOryMiddleware } from "@ory/nextjs/middleware"
import oryConfig from "@/ory.config"
import { rewriteInternalKratos } from "@/lib/public-kratos"

const ory = createOryMiddleware(oryConfig)

function publicOrigin(request: NextRequest): string {
  const host = request.headers.get("x-forwarded-host") || request.headers.get("host") || ""
  const proto = request.headers.get("x-forwarded-proto") || "https"

  return `${proto}://${host}`
}

function proxied(pathname: string): boolean {
  return pathname.startsWith("/self-service") || pathname.startsWith("/sessions/")
}

export async function middleware(request: NextRequest) {
  const response = await ory(request)
  if (!proxied(request.nextUrl.pathname)) {
    return response
  }

  const origin = publicOrigin(request)
  const location = response.headers.get("location")
  if (location) {
    response.headers.set("location", rewriteInternalKratos(location, origin))
  }

  const type = response.headers.get("content-type") ?? ""
  if (!type.includes("json") && !type.includes("text/")) {
    return response
  }

  const body = await response.text()
  const rewritten = rewriteInternalKratos(body, origin)
  if (rewritten === body) {
    return new NextResponse(body, { status: response.status, headers: response.headers })
  }

  const headers = new Headers(response.headers)
  headers.delete("content-length")

  return new NextResponse(rewritten, { status: response.status, headers })
}

// See "Matching Paths" below to learn more
export const config = {
  matcher: ["/((?!api|_next/static|_next/image|favicon.ico).*)"],
}
