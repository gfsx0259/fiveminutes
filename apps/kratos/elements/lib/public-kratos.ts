/** Kratos builds some browser URLs on its own hostname and listen port. */
export function isInternalKratosHost(hostname: string, port = ""): boolean {
  const host = hostname.toLowerCase()
  if (host.includes("kratos") || host === "localhost" || host.endsWith(".local")) {
    return true
  }

  return (port === "4433" || port === "4434") && !host.startsWith("id.")
}

/** Replace an internal Kratos origin with the public id host. Other text stays. */
export function rewriteInternalKratos(value: string, publicOrigin: string): string {
  const origin = publicOrigin.replace(/\/$/, "")

  return value.replace(/https?:\/\/[^\s"'<>\\]+/g, (match) => {
    let url: URL
    try {
      url = new URL(match)
    } catch {
      return match
    }
    if (!isInternalKratosHost(url.hostname, url.port)) {
      return match
    }

    return origin + url.pathname + url.search + url.hash
  })
}
