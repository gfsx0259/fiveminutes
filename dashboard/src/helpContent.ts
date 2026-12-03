import { BALANCE_PATH, fundsRoute } from '@/funds'
import { TEAM_PATH } from '@/team'
import type { RouteLocationRaw } from 'vue-router'

export type HelpRole = 'partner' | 'buyer'

export interface HelpContext {
  role: HelpRole
  methods: string[]
  roles: { label: string, description: string }[]
}

export interface HelpAction {
  label: string
  icon: string
  to: RouteLocationRaw
}

export interface HelpPage {
  title: string
  icon: string
  facts: string[]
  actions: HelpAction[]
}

export interface HelpAnswer {
  q: string
  a: string[]
}

export interface HelpTopic {
  key: string
  title: string
  icon: string
  answers: HelpAnswer[]
}

export interface HelpStep {
  title: string
  text: string
  icon: string
  to: RouteLocationRaw
}

export interface HelpTerm {
  term: string
  meaning: string
}

const partnerPages: Record<string, HelpPage> = {
  '/dashboard': {
    title: 'Dashboard',
    icon: 'mdi-view-dashboard-outline',
    facts: [
      'The upper block is counted by LeadMarket: leads delivered, spend and average cost.',
      'The lower block comes from the statuses you set, so CR changes every time you mark a lead.',
      'Click any card, country or status to open the leads or the report behind it.',
      'The period you pick here is kept on Reports, Transactions and Team.',
    ],
    actions: [{ label: 'Open My leads', icon: 'mdi-account-outline', to: '/leads' }],
  },
  '/stock': {
    title: 'Buy leads',
    icon: 'mdi-cart-outline',
    facts: [
      'Leads in stock are already collected. You get them right away and pay when you buy.',
      'An order brings fresh leads by country, traffic source and hours instead.',
      'To open an order your balance must cover the whole volume. The money is not taken upfront.',
    ],
    actions: [{ label: 'Add funds', icon: 'mdi-plus', to: fundsRoute('deposit') }],
  },
  '/orders': {
    title: 'My orders',
    icon: 'mdi-clipboard-text-outline',
    facts: [
      'Each lead of an order is charged when it arrives: CPL on delivery, CPA when it is sold to you.',
      'Pause stops new leads for that order. Resume brings them back.',
      'An order of a team must fit what is left of the team budget.',
    ],
    actions: [{ label: 'Buy leads', icon: 'mdi-cart-outline', to: '/stock' }],
  },
  '/leads': {
    title: 'My leads',
    icon: 'mdi-account-outline',
    facts: [
      'Approve or reject every CPA lead. A rejection needs a reason.',
      'If your CRM is connected and reports deposits, those leads are approved on their own.',
      'Emails and phones are hidden for people without the right to see contacts.',
    ],
    actions: [{ label: 'Connect CRM', icon: 'mdi-lan-connect', to: '/integration' }],
  },
  '/reports': {
    title: 'Reports',
    icon: 'mdi-chart-timeline-variant',
    facts: [
      'Group leads by up to three levels, for example country, then traffic source, then day.',
      'Conditions keep only the leads you need. Save the setup as a preset to open it in one click.',
      'LeadMarket numbers and your statuses are shown apart, the same way as on the Dashboard.',
    ],
    actions: [],
  },
  [BALANCE_PATH]: {
    title: 'Balance',
    icon: 'mdi-wallet-outline',
    facts: [
      'A top-up is a request: you send the money, paste the hash or reference, and we credit it once the payment arrives.',
      'You can cancel a request while it is in review. Click any row to see every step.',
      'A withdrawal is held from the balance right away and comes back if it is rejected or cancelled.',
    ],
    actions: [
      { label: 'Add funds', icon: 'mdi-plus', to: fundsRoute('deposit') },
      { label: 'Withdraw', icon: 'mdi-arrow-top-right', to: fundsRoute('withdraw') },
    ],
  },
  '/transactions': {
    title: 'Transactions',
    icon: 'mdi-swap-vertical',
    facts: [
      'Every movement of your balance with the balance after it.',
      'Click a card on top to show only top-ups, charges or withdrawals.',
      'Switch to By hour to see charges added up per hour, then open an hour to see each lead.',
    ],
    actions: [],
  },
  [TEAM_PATH]: {
    title: 'Team',
    icon: 'mdi-account-group-outline',
    facts: [
      'Every team sees only its own orders, leads and spend, and everything below it.',
      'A team budget limits new orders: an order opens only if it fits what is left.',
      'Team leads get a warning at 80% and 100% of the budget.',
    ],
    actions: [{ label: 'Invite a person', icon: 'mdi-account-plus-outline', to: { path: TEAM_PATH, query: { invite: '1' } } }],
  },
  '/integration': {
    title: 'Integration',
    icon: 'mdi-code-json',
    facts: [
      'Connect your CRM and every lead you buy is sent there right after the purchase.',
      'You can use one CRM for CPL and CPA orders or a different one for each.',
      'Postbacks tell your tracker when a lead is sold or converted.',
    ],
    actions: [],
  },
}

const buyerPages: Record<string, HelpPage> = {
  '/dashboard': {
    title: 'Dashboard',
    icon: 'mdi-view-dashboard-outline',
    facts: [
      'Paid to you is the money credited to your balance in the period, whenever the leads were sent.',
      'Awaiting partners are CPA leads sold to partners without a decision. You are paid once they are approved.',
      'Click any card, country or demand to open the leads, report or demands behind it.',
      'The period you pick here is kept on Performance, Transactions and Team.',
    ],
    actions: [{ label: 'Open Demands', icon: 'mdi-layers-outline', to: '/demands' }],
  },
  '/performance': {
    title: 'Performance',
    icon: 'mdi-chart-timeline-variant',
    facts: [
      'Your leads by country for the period: sold to partners, approved, rejected and still waiting.',
      'Paid for these leads counts what was paid so far for the leads sent in the period.',
      'CR is approved ÷ CPA leads sold to partners, including the ones still waiting.',
    ],
    actions: [],
  },
  '/leads': {
    title: 'My leads',
    icon: 'mdi-account-outline',
    facts: [
      'Every lead you sent with its status. In stock means no partner order took it yet.',
      'Test leads are marked and do not count in your numbers.',
    ],
    actions: [{ label: 'Open Integration', icon: 'mdi-code-json', to: '/integration' }],
  },
  '/integration': {
    title: 'Integration',
    icon: 'mdi-code-json',
    facts: [
      'Send leads to the API with your key. Send a test lead first to check the fields.',
      'Test leads only check the integration and do not count in your numbers.',
    ],
    actions: [],
  },
  '/demands': {
    title: 'Demands',
    icon: 'mdi-layers-outline',
    facts: ['Demands show what partners buy right now: country, volume, price and payment model.'],
    actions: [],
  },
  [BALANCE_PATH]: {
    title: 'Balance',
    icon: 'mdi-wallet-outline',
    facts: [
      'Your earnings land on the balance as your leads are paid.',
      'A withdrawal is held right away and sent once a manager checks it. If it is rejected or you cancel it, the money comes back.',
    ],
    actions: [{ label: 'Withdraw', icon: 'mdi-arrow-top-right', to: fundsRoute('withdraw') }],
  },
  '/transactions': {
    title: 'Transactions',
    icon: 'mdi-swap-vertical',
    facts: ['Every payout and withdrawal with the balance after it. Switch to By hour to add payouts up per hour.'],
    actions: [],
  },
  [TEAM_PATH]: {
    title: 'Team',
    icon: 'mdi-account-group-outline',
    facts: ['Every team sees only its own leads, demands and earnings, and everything below it.'],
    actions: [],
  },
}

export function pageHelp(role: HelpRole, path: string): HelpPage | null {
  return (role === 'buyer' ? buyerPages : partnerPages)[path] ?? null
}

export function steps(role: HelpRole): HelpStep[] {
  if (role === 'buyer') {
    return [
      { title: 'Connect', text: 'Get your API key and send a test lead', icon: 'mdi-code-json', to: '/integration' },
      { title: 'Send leads', text: 'Fill the demands partners open', icon: 'mdi-layers-outline', to: '/demands' },
      { title: 'Get paid', text: 'Payouts land on your balance', icon: 'mdi-cash-plus', to: '/transactions' },
      { title: 'Withdraw', text: 'Take your earnings out', icon: 'mdi-arrow-top-right', to: BALANCE_PATH },
    ]
  }
  return [
    { title: 'Top up', text: 'Send a top-up request', icon: 'mdi-wallet-plus-outline', to: fundsRoute('deposit') },
    { title: 'Buy leads', text: 'From stock or by an order', icon: 'mdi-cart-outline', to: '/stock' },
    { title: 'Get leads', text: 'They go to your CRM', icon: 'mdi-lan-connect', to: '/integration' },
    { title: 'Set statuses', text: 'Approve or reject CPA leads', icon: 'mdi-check-decagram-outline', to: '/leads' },
  ]
}

export function topics(context: HelpContext): HelpTopic[] {
  const methods = context.methods.length ? context.methods.join(', ') : 'the methods your manager opened'
  const roles = context.roles.map((role) => `${role.label}: ${role.description.charAt(0).toLowerCase()}${role.description.slice(1)}.`)
  if (context.role === 'buyer') {
    return [
      {
        key: 'money',
        title: 'Finance',
        icon: 'mdi-wallet-outline',
        answers: [
          { q: 'When am I paid for a lead?', a: ['A CPL lead is paid when it is delivered to the partner.', 'A CPA lead is paid when the partner approves it.'] },
          { q: 'Why is a CPA lead not paid yet?', a: ['The partner has not set its status yet, or rejected it. You are paid only for approved CPA leads.', 'A partner with a connected CRM gets deposits approved on their own, so those leads are paid without waiting.'] },
          { q: 'How do I withdraw?', a: [`Balance → Withdraw. Pick how you receive the money (${methods}) and give the wallet or bank details.`, 'The amount is held right away. A manager checks the request and sends the money, then you see the payout reference.', 'If the request is rejected or you cancel it while it is held, the money comes back to your balance.'] },
        ],
      },
      {
        key: 'leads',
        title: 'Leads',
        icon: 'mdi-account-multiple-outline',
        answers: [
          { q: 'Which leads count in my numbers?', a: ['Every lead you send, except test leads. Test leads only check the integration.'] },
          { q: 'What does a demand mean for me?', a: ['A demand is what a partner wants right now: country, volume, price and payment model. Your leads that match it are sold to that partner.'] },
        ],
      },
      {
        key: 'team',
        title: 'Team',
        icon: 'mdi-account-group-outline',
        answers: [
          { q: 'Who sees what?', a: ['Every team sees only its own leads, demands and earnings, and everything below it. The owner sees the whole account.'] },
          { q: 'What do the roles mean?', a: roles.length ? roles : ['Open Team to see the roles of your account.'] },
        ],
      },
    ]
  }
  return [
    {
      key: 'money',
      title: 'Finance',
      icon: 'mdi-wallet-outline',
      answers: [
        { q: 'How do I top up?', a: [`Balance → Add funds. You can pay with ${methods}.`, 'Send the money to the details shown in the form, then paste the transaction hash or the payment reference so we can find it.', 'Any amount from $1 to $1,000,000. We credit it once the payment arrives and you follow every step in the request.'] },
        { q: 'When is my balance charged?', a: ['Each lead is charged once. A CPL lead when it is delivered to you, a CPA lead when it is sold to you.', 'Approving a CPA lead does not charge you again.'] },
        { q: 'What does “open orders need” mean?', a: ['To open an order your balance must cover its whole volume. Nothing is taken at that moment.', 'The figure shows what your open orders can still charge as their leads arrive, so you know whether the balance is enough. Nothing is reserved or blocked on the balance.'] },
        { q: 'What if the balance runs out?', a: ['A lead that the balance cannot pay for is not delivered. Leads come again after a top-up.', 'The Dashboard and the bell warn you when the balance covers less than two days of spend.'] },
        { q: 'How do I withdraw?', a: ['Balance → Withdraw. The amount is held right away and sent once a manager checks the request.', 'If the request is rejected or you cancel it, the held money comes back.'] },
      ],
    },
    {
      key: 'leads',
      title: 'Leads',
      icon: 'mdi-account-multiple-outline',
      answers: [
        { q: 'Stock or order?', a: ['Stock: leads already collected, you get them right away and pay when you buy.', 'Order: fresh leads by country, traffic source and hours of your call center, up to the volume you set.'] },
        { q: 'How do I set up an order?', a: ['Pick the country, traffic source and payment model, then the day, the hours your call center works and its time zone, the volume and the price per lead.', 'Leads come only inside those hours. Your balance must cover the whole volume when you open the order.'] },
        { q: 'Can I stop an order?', a: ['Pause stops new leads and Resume brings them back. Finish closes the order for good.', 'Nothing was taken upfront, so there is nothing to return. You paid only for the leads that already came.'] },
        { q: 'Where do bought leads go?', a: ['To your CRM right after the purchase, if it is connected on the Integration page.', 'They are always in My leads too, with the order they came from.'] },
        { q: 'CPL or CPA?', a: ['CPL: you pay for every delivered lead, no status needed.', 'CPA: you pay when the lead is sold to you and then mark it approved or rejected, so the supplier knows which leads worked.'] },
      ],
    },
    {
      key: 'statuses',
      title: 'Statuses',
      icon: 'mdi-check-decagram-outline',
      answers: [
        { q: 'How do I set a status?', a: ['In My leads approve or reject a CPA lead. A rejection needs a reason, for example not interested or invalid data.', 'If your CRM is connected and reports deposits, those leads are approved on their own.'] },
        { q: 'How is CR counted?', a: ['Approved CPA leads divided by all CPA leads with a status or waiting for one. CPL leads are not counted.'] },
        { q: 'Why are LeadMarket numbers and my statuses shown apart?', a: ['Leads, spend and cost come from LeadMarket and do not change.', 'Approved, rejected and CR come from your marks, so they change every time you update a status.'] },
      ],
    },
    {
      key: 'team',
      title: 'Team',
      icon: 'mdi-account-group-outline',
      answers: [
        { q: 'Who sees what?', a: ['Every team sees only its own orders, leads and spend, and everything below it. The owner sees the whole account.'] },
        { q: 'What do the roles mean?', a: roles.length ? roles : ['Open Team to see the roles of your account.'] },
        { q: 'How do team budgets work?', a: ['A budget is set per week, per month or in total. A team can open an order only if it fits what is left.', 'Orders that are already open keep running. Team leads get a warning at 80% and at 100%.'] },
        { q: 'Who can add funds?', a: ['The owner and people whose role lets them manage money. Open Team and hover a role to see its rights.'] },
      ],
    },
  ]
}

export function glossary(role: HelpRole): HelpTerm[] {
  const shared: HelpTerm[] = [
    { term: 'CPL', meaning: 'Cost per lead. Paid for every delivered lead.' },
    { term: 'CPA', meaning: 'Cost per action. Paid when the lead is sold, then approved or rejected by the partner.' },
    { term: 'CR', meaning: 'Approved CPA leads ÷ CPA leads with a status or waiting for one.' },
    { term: 'Top-up', meaning: 'Money you add to your balance by a request.' },
    { term: 'Held', meaning: 'Money set aside for a withdrawal until it is paid or returned.' },
  ]
  if (role === 'buyer') {
    return [
      ...shared,
      { term: 'Demand', meaning: 'What a partner wants to buy: country, volume, price and model.' },
      { term: 'Payout', meaning: 'What you earn for a paid lead: catalog price minus the platform fee.' },
      { term: 'Awaiting partners', meaning: 'CPA leads sold to partners without a decision yet. Paid once approved.' },
      { term: 'In stock', meaning: 'A lead no partner order took yet. It waits for a matching demand.' },
    ]
  }
  return [
    ...shared,
    { term: 'Stock', meaning: 'Leads already collected and ready to buy right now.' },
    { term: 'Order', meaning: 'A request for fresh leads by country, traffic source, hours and volume.' },
    { term: 'Open orders need', meaning: 'What your open orders can still charge. Not reserved or taken from the balance in advance.' },
    { term: 'Lead charge', meaning: 'The payment for one lead taken from your balance.' },
  ]
}
