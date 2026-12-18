---
role: admin
page: /performance
title: Performance
---
# Performance
Performance breaks the organization's leads and money down by country, company, vertical, traffic source or payment model. It compares each row with the previous period of the same length.

## What you see
- A **period picker** (Today, Yesterday, Last 7 days, Last 30 days, This month, Custom range) and an **Export CSV** button. The export saves the table as it is on screen.
- Four cards, each with a change against the previous period:
  - **Leads sent**: leads affiliates sent. Test leads are not counted.
  - **Sold to partners**: leads matched to a partner order, with the share of all leads.
  - **Partner spend**: what partners were charged, the catalog price minus the partner's own discount if it has one. A rejected CPA lead stays charged.
  - **Platform profit**: the fee on paid leads only (delivered CPL and approved CPA).
- Two switches above the table:
  - A side switch with **Partners buy** and **Affiliates earn**.
  - **Group by**: **Country**, **Company**, **Vertical**, **Source** or **Model**.
- The table, sorted by leads, then by money. A row with no value in the chosen group is named **Unknown**.

Columns on **Partners buy**: the group name, **Leads bought**, **Sold**, **Approved**, **Rejected**, **Waiting**, **CR**, **Partner spend**.
Columns on **Affiliates earn**: the group name, **Leads sent**, **Sold**, **Approved**, **Rejected**, **Waiting**, **CR**, **Paid to affiliates**, **Platform profit**.

Leads and money columns carry a small change chip against the previous period. When you group by Company, the name opens the company card.

## How the numbers are counted
- Test leads are excluded everywhere.
- On **Affiliates earn**, a lead is counted on the day it was received. On **Partners buy**, it is counted on the day it was sold to the partner.
- **Sold** on the affiliate side counts leads that reached a partner. On the partner side every bought lead is sold.
- **Approved**, **Rejected** and **Waiting** describe sold leads. Waiting means the partner has not decided yet (CPA), or the lead is not delivered yet (CPL). A CPL lead that was simply delivered is in none of the three.
- **CR** = Approved ÷ (Approved + Rejected + Waiting). It shows "—" when there is nothing to divide.
- **Partner spend** and **Paid to affiliates** are summed by the date of the money movement. CPL is charged and paid on delivery. CPA is charged when sold and paid to the affiliate when the partner approves it.
- **Platform profit** is the platform fee of the leads that were paid out. It is shown on the affiliate side only.
- **Source** is the traffic source, **Model** is CPL or CPA. Counts take country, vertical and source from the lead, and money takes them from the order's preset.
- The previous period is the period just before the chosen one, with the same length. For Today it is yesterday up to the same time of day, and for This month it is the same number of days before the 1st.
- Dates follow the time zone of your browser.

## How to …
**See which countries earn the most**
1. Choose **Partners buy** and, under **Group by**, **Country**.
2. Read **Partner spend**, or switch to **Affiliates earn** to see **Platform profit** per country.

**Find a weak affiliate**
1. Choose **Affiliates earn** and, under **Group by**, **Company**.
2. Look for a low **CR** or a high **Rejected** count. Click the name to open the card.

**Take the table to a spreadsheet**
1. Set the side, grouping and period.
2. Click **Export CSV**. The file is `performance.csv`.

## Rules and limits
- Any manager can open Performance, whatever the role.
- The page only reads data. Exports from this page are not written to Activity.
- If the report fails to load, a red banner shows the reason and a **Retry** button.
- Only managers can group by **Company** and **Model**. Affiliates open this page for their own leads and do not get these two groupings.

## Questions
**Why is CR lower here than Approval rate on the Dashboard?**
CR also counts Waiting leads in the base. The Dashboard leaves them out.

**Why is Platform profit zero when Partner spend is high?**
Profit is counted only on leads that were paid out. CPA leads wait for the partner's approval.

**Why do the sums differ between the two sides?**
The sides use different dates and different leads. Partners buy counts sales and charges. Affiliates earn counts leads received and payouts. The platform fee and approvals can also arrive on later days.

**What does Unknown mean?**
The lead or preset has no value for this grouping, for example no traffic source.
