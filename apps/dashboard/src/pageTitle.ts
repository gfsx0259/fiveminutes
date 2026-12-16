import { navPage } from '@/navigation'

export const APP_NAME = 'Rider'

/** Sidebar / browser tab label for a route path. */
export function routePageTitle(path: string, role?: string): string | null {
  const byPath: Record<string, string> = {
    '/': 'Home',
    '/dashboard': 'Dashboard',
    '/reports': 'Reports',
    '/transactions': 'Transactions',
    '/balance': 'Balance',
    '/balances': 'Balances',
    '/stock': 'Buy leads',
    '/orders': role === 'partner' ? 'My orders' : 'Orders',
    '/leads': role === 'admin' ? 'Leads' : 'My leads',
    '/performance': 'Performance',
    '/presets': 'Presets',
    '/settings': 'Settings',
    '/offers': 'Offers',
    '/demands': 'Demands',
    '/integration': role === 'admin' ? 'Postbacks' : 'Integration',
    '/caps': 'Demands',
    '/users': 'Users',
    '/adapters': 'Adapters',
    '/dummy/leads': 'Dummy leads',
    '/dummy/contracts': 'Dummy contracts',
    '/team': 'Team',
    '/account': 'User settings',
  }

  return byPath[path] ?? navPage(path, role)?.title ?? null
}

export function documentTitle(path: string, role?: string): string {
  const page = routePageTitle(path, role)
  return page ? `${APP_NAME} | ${page}` : APP_NAME
}