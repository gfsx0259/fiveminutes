/** Kratos builds logout_url on its listen port. Replacing the host keeps that port. */
export function publicLogoutUrl(
  logoutUrl: string,
  page: { origin: string; protocol: string; hostname: string },
): string {
  const url = new URL(logoutUrl, page.origin)
  url.protocol = page.protocol
  url.hostname = page.hostname
  url.port = ""

  return url.toString()
}
