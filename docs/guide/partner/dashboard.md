---
role: partner
page: /dashboard
title: Dashboard
---
# Dashboard

The Dashboard shows your spend, your orders and the quality of the leads you bought for one period. Check the balance, see what is running and see which leads still wait for your status.

## What you see

At the top you see the **Dashboard** title with the line "Your spend, orders and lead quality at a glance." and a period picker. The choices are **Today**, **Yesterday**, **Last 7 days**, **Last 30 days**, **This month** and a custom range. The default is Last 7 days.

Under the title the page can show these notices:
- **Get your first leads** is a four-step checklist for a new account: **Add funds**, **Connect your CRM**, **Buy your first leads** and **Set lead statuses**. Once some steps are done its title changes to **Finish setting up your account**. You can dismiss it. It appears only for people who may manage orders and see the wallet, and only while the account has no leads and no orders.
- **Your leads are only in My leads** appears when you already have leads or orders but no CRM is connected, for people who may manage orders and see the wallet. It has a **Connect CRM** button and you can dismiss it.
- A balance warning appears in two cases. Your open orders still expect more money than your balance, or your balance covers less than two days of spend.

The **Wallet balance** panel shows your balance, how many days it lasts, and any top-up that is in review. It has three small figures:
- **Charged today** is the money charged for leads since 00:00 and the number of charges.
- **Open orders need** is what your open day orders can still charge, with the number of open orders and leads left.
- **Last top-up** is the amount and time of your latest top-up or balance adjustment that added money.

The panel also has **Add funds** and **Withdraw** buttons if your role may manage money.

The page then has two sections.

**Leads and spend**:
- Cards **Leads delivered**, **Spent** and **Avg cost per lead**. Each card has a small trend line and a change against the previous period.
- The chart **Spend and leads**: bars for spend, a line for leads.
- **Wallet activity**: your five latest entries, such as top-ups and lead charges. Charges of one hour are one line.
- **Active orders**: up to five open day orders with progress, a **Running**, **Paused** or **Scheduled** label and a pause or resume button. A link shows how many more orders there are.
- **Top countries**: the six countries where you spent most.

**Your lead statuses** comes from the statuses you set:
- Cards **CR**, **Approved**, **Rejected** and **Waiting for status**.
- **CR by country** (six best) and **Recent leads** (your seven latest, with the status you set).

## How the numbers are counted

- Everything is counted for the period you picked. The day starts and ends in the time zone of your browser.
- A lead belongs to the day you bought it. Test leads are not counted.
- **Leads delivered** counts the leads you bought from stock and through orders.
- **Spent** is the price of these leads for you, after your personal discount if you have one. **Avg cost per lead** is Spent divided by the leads.
- The change under each card compares the period with the previous period of the same length. For Today it compares with yesterday at the same time.
- **CR** is **Approved** divided by the leads that are approved, rejected or waiting for a status. A CPL lead that was delivered counts as delivered and stays out of CR.
- **Waiting for status** is the number of leads that are neither approved nor rejected, not counting delivered CPL leads.
- Balance days use your average daily spend of the last seven days.
- The period you choose here is also used on Reports, Transactions and Team while the browser tab is open.

## How to …

**Open the leads or the report behind a card.** Click the card, a country or a status. The **Leads delivered** and **Waiting for status** cards open **My leads**, and **Avg cost per lead** opens Reports. The status cards open Reports with the Statuses preset. The Spent card opens Transactions filtered to lead charges.

**Pause or resume an order.** In **Active orders** click the pause or resume icon. A message with **Undo** appears. You need the right **Buy leads and manage orders**. A paused order does not start again by itself after a top-up. Resume it here or on My orders.

**Top up.** Press **Add funds** in the Wallet balance panel, the warning or the top bar.

## Rules and limits

- The wallet panel, Wallet activity and the balance warnings need the right to see balance and transactions (shown as **See balance and transactions**). People who work inside a team and not at account level do not see them.
- The whole page needs the right **See dashboard and reports**.
- Add funds and Withdraw need the **Add funds** right.
- Leads on the Dashboard follow your team scope: a team sees only its own orders and leads and everything below it.
- CR, Approved, Rejected and Waiting change every time you update a lead status. The first section does not depend on your statuses.

## Questions

**Why is CR empty or zero?** CR divides approved leads by leads that are approved, rejected or waiting. If every lead is a delivered CPL lead, there is nothing to divide. If no lead is approved, CR is zero.

**Why does Spent differ from catalog prices?** Spent uses the price you pay per lead. A personal discount or a stock age discount lowers it.

**Why do I not see the Wallet balance panel?** Your role lacks the right to see the balance, or you work inside a team.

**Why is a warning shown although I have money?** The balance is compared with the money your open orders can still charge, and with your average daily spend.

