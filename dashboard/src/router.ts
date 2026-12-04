import { documentTitle } from '@/pageTitle'
import { useSessionStore } from '@/stores/session'
import { BALANCE_PATH, BALANCES_PATH } from '@/funds'
import { TEAM_PATH } from '@/team'
import { DUMMY_CONTRACTS_PATH, DUMMY_LEADS_PATH, showTrackingDummy } from '@/trackingDummy'
import { createRouter, createWebHistory } from 'vue-router'
import DashboardHome from '@/pages/DashboardHome.vue'
import Demands from '@/pages/Demands.vue'
import Integration from '@/pages/Integration.vue'
import Home from '@/pages/Home.vue'
import Leads from '@/pages/Leads.vue'
import Offers from '@/pages/Offers.vue'
import Orders from '@/pages/Orders.vue'
import OrganizationSettings from '@/pages/OrganizationSettings.vue'
import Performance from '@/pages/Performance.vue'
import PresetPage from '@/pages/PresetPage.vue'
import ReportsHome from '@/pages/ReportsHome.vue'
import Stock from '@/pages/Stock.vue'
import Team from '@/pages/Team.vue'
import Transactions from '@/pages/Transactions.vue'
import Balance from '@/pages/Balance.vue'
import Balances from '@/pages/Balances.vue'
import User from '@/pages/User.vue'
import Users from '@/pages/Users.vue'
import Account from '@/pages/Account.vue'
import Adapters from '@/pages/Adapters.vue'
import DummyContracts from '@/pages/DummyContracts.vue'
import DummyLeads from '@/pages/DummyLeads.vue'

/** The mock CRM is a local tool of the admin: no address, no pages. */
function adminOnly(): string | undefined {
  const role = useSessionStore().payload?.user?.role
  if (role !== undefined && role !== 'admin') {
    return '/'
  }
}

const dummyRoutes = showTrackingDummy
  ? [
      { path: DUMMY_LEADS_PATH, component: DummyLeads, beforeEnter: adminOnly },
      { path: DUMMY_CONTRACTS_PATH, component: DummyContracts, beforeEnter: adminOnly },
    ]
  : []

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', component: Home },
    { path: '/dashboard', component: DashboardHome },
    { path: '/reports', component: ReportsHome },
    { path: '/transactions', component: Transactions },
    {
      path: BALANCE_PATH,
      component: Balance,
      beforeEnter: () => {
        if (useSessionStore().payload?.user?.role === 'admin') {
          return BALANCES_PATH
        }
      },
    },
    { path: BALANCES_PATH, component: Balances, beforeEnter: adminOnly },
    { path: '/leads', component: Leads },
    { path: '/connections', redirect: '/demands' },
    { path: '/send-lead', redirect: '/demands' },
    { path: '/presets', component: PresetPage },
    { path: '/settings', component: OrganizationSettings, beforeEnter: adminOnly },
    { path: '/rotation', redirect: '/orders' },
    { path: '/orders', component: Orders },
    { path: '/stock', component: Stock },
    { path: '/demands', component: Demands },
    { path: '/integration', component: Integration },
    { path: '/postbacks', redirect: '/integration?tab=subscribe' },
    { path: '/caps', redirect: '/demands' },
    {
      path: '/offers',
      component: Offers,
      beforeEnter: () => {
        if (useSessionStore().payload?.user?.role === 'buyer') {
          return '/demands'
        }
      },
    },
    { path: '/performance', component: Performance },
    { path: '/users', component: Users },
    { path: '/users/:id', component: User },
    {
      path: '/adapters',
      component: Adapters,
      beforeEnter: () => {
        const role = useSessionStore().payload?.user?.role
        if (role !== undefined && role !== 'admin') {
          return '/'
        }
      },
    },
    ...dummyRoutes,
    { path: '/account', component: Account },
    { path: TEAM_PATH, component: Team },
  ],
})

router.beforeEach((to) => {
  const session = useSessionStore()
  if (session.payload?.user && !session.canOpen(to.path)) {
    return '/'
  }
})

router.afterEach((to) => {
  const role = useSessionStore().payload?.user?.role
  document.title = documentTitle(to.path, role)
})
