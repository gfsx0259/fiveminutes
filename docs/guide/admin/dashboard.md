---
role: admin
page: /dashboard
title: Dashboard
---
# Dashboard
The Dashboard shows the health of the marketplace: how many leads came in and were sold, how money moved, and which partners, affiliates and countries drive it. It is the first page a manager sees.

## What you see
At the top you find the page title and a **period picker** with Today, Yesterday, Last 7 days, Last 30 days, This month and Custom range. The default is Last 7 days. Your choice is shared with Performance, Companies, Transactions and Activity and is kept while the browser tab stays open.

**Money banner (dark card)**
- **Partner balances**: the sum of partner balances (accounts that have not signed up yet are not counted), with a line under it. The line reads "Covers ≈ N days at $X/day" or "No partner spend in the last 7 days". The daily figure is the average of the last 7 full days. It turns red when the money covers less than 2 days.
- **Owed to affiliates**: the sum of affiliate balances, with "$X held for payouts" for withdrawals waiting in Balances. Click it to open the affiliate list.
- **Platform fee today**: the fee earned today, with "on $X spend".
- **Requests waiting**: the number and total amount of top-up and withdrawal requests waiting for a decision. Click it to open Balances.
- Buttons **Balances** and **Transactions**.

**Marketplace section** has six cards, each with a change against the previous period: **Leads received**, **Sold to partners**, **Partner spend**, **Paid to affiliates**, **Platform fee** and **Approval rate**. Click a card to open the matching page (Leads, Performance, Transactions or Companies, filtered where it makes sense).

Next to them are two blocks:
- A chart with a switch **Money** or **Leads**. **Money** is shown first and is titled **Spend and platform fee** (partner spend as bars, platform fee as a line). **Leads** is titled **Leads received and sold** (Sold and Unsold as bars, a Sold % line).
- **Lead flow**: the share of received leads that were sold or went to stock, and what happened to the sold ones: **CPL, paid on delivery**, **Approved**, **Rejected**, **Waiting for a decision**. The unsold part is called **Unsold, went to stock**.

**Accounts section** has three top-5 lists: **Top partners** (by spend), **Top affiliates** (by earned) and **Top countries** (by leads sold). Small badges next to a name show Blocked, Paused or the pipeline stage (nothing for companies in the active stage). Affiliates with a high risk score show "Risk N%" instead. A warning icon shows when a partner's balance covers less than 2 days or an affiliate sent no leads for more than a day.

## How the numbers are counted
- Test leads are never counted.
- **Leads received** counts leads affiliates sent. **Sold to partners** counts those that were matched to a partner order. A lead is counted on the day it came in, even if it sold later.
- **Partner spend** is what partners were charged: the catalog price minus the partner's own discount, if it has one. CPL leads are charged on delivery, CPA leads when sold. A rejected CPA lead stays charged.
- **Paid to affiliates** is what affiliates were credited: CPL leads on delivery, CPA leads when the partner approves them.
- **Platform fee** is the organization's revenue. It is counted when the affiliate is credited, so it follows the same rule.
- **Approval rate** = Approved ÷ (Approved + Rejected). Leads still waiting are not counted.
- Days start at midnight in your browser's time zone.
- The page loads the last 60 days. A longer custom period shows only what is inside those 60 days.
- Hour bars for Today, Yesterday or a one-day custom range are estimates. The page has daily totals only, so it spreads each day over the hours with a typical traffic curve. The comparison "vs yesterday, same time" is estimated the same way.
- **Top countries** is also an estimate: each partner's sales are split between the countries set on its company card, and the first country gets the biggest share (1, then 1/2, then 1/3 and so on).
- While the tab is visible, the admin area checks every minute and reloads data that is older than 30 seconds.

## How to …
**Find out why money looks low**
1. Look at the runway line in the banner.
2. In **Top partners**, find a partner with the warning icon.
3. Click the name to open the company card, then use **Ask for a top-up** or check Balances.

**Check a spike in spend**
1. Click the **Partner spend** card. Transactions opens with the type filter set to partner charges.
2. Change the period in the picker if you need to.

## Rules and limits
- Any manager can open the Dashboard, whatever the role.
- The **Requests waiting** tile needs the Money role. For other managers it stays at 0 and says "Nothing to review".
- The page only reads data.
- If one part of the data fails to load, a yellow banner lists what is not up to date. Use **Try again** in the banner.

## Questions
**Why does Approval rate differ from the CR column in Performance?**
Approval rate leaves out leads still waiting for a decision. The CR column in Performance divides Approved by Approved + Rejected + Waiting, so it is usually lower.

**Why is the Platform fee lower than I expected from Partner spend?**
The fee is counted when the affiliate is credited. CPA leads that wait for a partner decision, and rejected ones, bring no fee yet.

**Are the hourly bars real?**
No. For one-day periods they are estimates built from the daily total.

**Why do I see no data for an old date?**
The Dashboard keeps only the last 60 days.
