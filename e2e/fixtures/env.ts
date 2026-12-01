/** The organization the acceptance run lives in. Needs `*.e2e.io` on Traefik and in Kratos. */
export const APEX = process.env.E2E_APEX ?? 'e2e.io'
export const PASSWORD = 'rider-local'
export const API_CONTAINER = process.env.E2E_API_CONTAINER ?? 'rider-api-api-1'

export type Role = 'admin' | 'partner' | 'buyer'

export const host = (sub: 'id' | 'api' | Role): string => `https://${sub}.${APEX}`
