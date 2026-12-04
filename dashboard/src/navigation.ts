import { BALANCE_PATH, BALANCES_PATH } from '@/funds'
import { TEAM_PATH, type TeamPermission } from '@/team'
import { DUMMY_CONTRACTS_PATH, DUMMY_LEADS_PATH, showTrackingDummy } from '@/trackingDummy'

export interface NavPage {
  title: string
  to: string
  icon: string
  note: string
  permission?: TeamPermission
}

export interface NavSection {
  title: string
  pages: NavPage[]
}

const DASHBOARD_ICON = 'mdi-view-dashboard-outline'
const LEADS_ICON = 'mdi-account-outline'
const REPORT_ICON = 'mdi-chart-timeline-variant'
const INTEGRATION_ICON = 'mdi-code-json'

const transactions: NavPage = { title: 'Transactions', to: '/transactions', icon: 'mdi-swap-vertical', note: 'Every movement of your wallet' }
const team: NavPage = { title: 'Team', to: TEAM_PATH, icon: 'mdi-account-group-outline', note: 'Teams, people, budgets' }

const partner: NavSection[] = [
  {
    title: 'Overview',
    pages: [
      { title: 'Dashboard', to: '/dashboard', icon: DASHBOARD_ICON, note: 'Spend, leads and statuses at a glance' },
      { title: 'Reports', to: '/reports', icon: REPORT_ICON, note: 'Group and filter your leads' },
    ],
  },
  {
    title: 'Leads',
    pages: [
      { title: 'Buy leads', to: '/stock', icon: 'mdi-cart-outline', note: 'Leads in stock and new orders' },
      { title: 'My orders', to: '/orders', icon: 'mdi-clipboard-text-outline', note: 'Open, paused and finished orders' },
      { title: 'My leads', to: '/leads', icon: LEADS_ICON, note: 'Every lead you bought, set statuses' },
    ],
  },
  {
    title: 'Finance',
    pages: [
      { title: 'Balance', to: BALANCE_PATH, icon: 'mdi-wallet-outline', note: 'Top-ups, withdrawals and requests' },
      transactions,
    ],
  },
  {
    title: 'Workspace',
    pages: [
      { title: 'Integration', to: '/integration', icon: INTEGRATION_ICON, note: 'Connect your CRM and postbacks', permission: 'leads.manage' },
      team,
    ],
  },
]

const buyer: NavSection[] = [
  {
    title: 'Overview',
    pages: [
      { title: 'Dashboard', to: '/dashboard', icon: DASHBOARD_ICON, note: 'Leads, payouts and partner decisions' },
      { title: 'Performance', to: '/performance', icon: REPORT_ICON, note: 'Sold, approved and paid by country' },
    ],
  },
  {
    title: 'Leads',
    pages: [
      { title: 'Demands', to: '/demands', icon: 'mdi-layers-outline', note: 'What partners buy right now' },
      { title: 'My leads', to: '/leads', icon: LEADS_ICON, note: 'Leads you sent and partner decisions' },
    ],
  },
  {
    title: 'Finance',
    pages: [
      { title: 'Balance', to: BALANCE_PATH, icon: 'mdi-wallet-outline', note: 'Withdrawals and their requests' },
      transactions,
    ],
  },
  {
    title: 'Workspace',
    pages: [
      { title: 'Integration', to: '/integration', icon: INTEGRATION_ICON, note: 'Send leads by API' },
      team,
    ],
  },
]

const admin: NavSection[] = [
  {
    title: 'Analytics',
    pages: [
      { title: 'Dashboard', to: '/dashboard', icon: DASHBOARD_ICON, note: '' },
      { title: 'Performance', to: '/performance', icon: REPORT_ICON, note: '' },
    ],
  },
  {
    title: 'Organization',
    pages: [
      { title: 'Presets', to: '/presets', icon: 'mdi-shape-outline', note: '' },
      { title: 'Settings', to: '/settings', icon: 'mdi-cog-outline', note: '' },
    ],
  },
  {
    title: 'Management',
    pages: [
      { title: 'Rotation', to: '/rotation', icon: 'mdi-file-tree-outline', note: '' },
      { title: 'Orders', to: '/orders', icon: 'mdi-clipboard-text-outline', note: '' },
      { title: 'Leads', to: '/leads', icon: 'mdi-format-list-bulleted', note: '' },
      { title: 'Offers', to: '/offers', icon: 'mdi-check-decagram-outline', note: '' },
    ],
  },
  {
    title: 'Accounts',
    pages: [
      { title: 'Balances', to: BALANCES_PATH, icon: 'mdi-scale-balance', note: '' },
      { title: 'Users', to: '/users', icon: 'mdi-account-group-outline', note: '' },
    ],
  },
  {
    title: 'Integrations',
    pages: [
      { title: 'Adapters', to: '/adapters', icon: 'mdi-puzzle-outline', note: '' },
      { title: 'Postbacks', to: '/integration', icon: INTEGRATION_ICON, note: '', permission: 'leads.manage' },
    ],
  },
  ...(showTrackingDummy
    ? [{
        title: 'Test CRM',
        pages: [
          { title: 'Dummy leads', to: DUMMY_LEADS_PATH, icon: 'mdi-test-tube', note: '' },
          { title: 'Dummy contracts', to: DUMMY_CONTRACTS_PATH, icon: 'mdi-file-cog-outline', note: '' },
        ],
      }]
    : []),
]

interface Access {
  canOpen(path: string): boolean
  can(permission: TeamPermission): boolean
}

export function pageAllowed(page: NavPage, access: Access): boolean {
  return access.canOpen(page.to) && (!page.permission || access.can(page.permission))
}

export function navSections(role: string | undefined): NavSection[] {
  if (role === 'admin') return admin
  if (role === 'partner') return partner
  return buyer
}
