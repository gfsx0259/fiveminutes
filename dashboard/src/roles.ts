const ROLE_NAMES: Record<string, string> = {
  admin: 'Admin',
  partner: 'Partner',
  buyer: 'Affiliate',
}

export function roleName(role: string | null | undefined): string {
  return ROLE_NAMES[role ?? ''] ?? ''
}
