---
role: buyer
page: /performance
title: Performance
---
# Performance

Performance shows your leads grouped by country, vertical or traffic source: how many were sold to partners, what partners decided and how much you were paid. Use it to see which traffic works.

## What you see

At the top right: the date picker and an **Export CSV** button. Under the title are four cards, then a table.

- **Leads sent**: leads you sent in the period. Click it to open My leads.
- **Sold to partners**: leads matched to a partner order, with the share of your leads in the note.
- **Paid for these leads**: money paid so far for the leads sent in the period. The note says "CPL on delivery, CPA on approval". Click it to open Transactions filtered to payouts.
- **Awaiting partners**: money and number of CPA leads waiting for a partner decision.

The first three cards show the change against the previous period of the same length.

Next to **Group by** you choose **Country**, **Vertical** or **Source** (traffic source). The table is titled with the grouping and the period. Columns:

| Column | Meaning |
| --- | --- |
| first column | the country, vertical or source |
| **Leads sent** | leads in the group, with change vs the previous period |
| **Sold** | leads matched to a partner order |
| **Sold %** | Sold divided by Leads sent |
| **Approved** | leads where the partner confirmed the deposit |
| **Rejected** | leads the partner rejected |
| **Waiting** | CPA leads sold and not yet decided |
| **CR** | approval rate; shows a dash when nothing is decided yet |
| **Paid** | money paid to you for the group, with change vs the previous period |
| **Waiting $** | money you will get if the waiting leads are approved |
| **EPL** | Paid divided by Leads sent: earnings per lead |

Rows are sorted by Leads sent, then by Paid. A lead without a value in the grouping field goes to a row called Unknown.

## How the numbers are counted

- Everything is counted by the day the lead came in, in your browser's time zone. This differs from My leads, which filters by the day of the sale.
- Test leads are never counted.
- **Paid** is the amount that reached your balance for those leads: the price the partner paid minus the platform fee. A CPL lead is paid right after it is sold. A CPA lead is paid when the partner confirms the deposit.
- **Waiting $** uses the same formula for leads still waiting.
- **CR** is Approved divided by Approved plus Rejected plus Waiting. CPL leads that are already paid are not in the divisor, so CR in practice describes CPA leads.
- The period you pick is shared with Dashboard, Transactions and Team.

## How to …

**Compare countries.** Keep **Group by** on **Country** and read the **Paid** and **EPL** columns.

**Find a weak traffic source.** Choose **Source**. A source with many Sold leads and a low CR is approved less often by partners.

**Download the table.** Click **Export CSV**. The file is named performance.csv and holds the rows and columns you see. The button is disabled when the table is empty.

**See the leads behind a number.** Click the **Leads sent** card, then filter by country or vertical on My leads.

## Rules and limits

- The page needs the right **See performance**. People without it cannot open it.
- You see only your own leads. In a team, you see the leads of your team and the teams below.
- Numbers about partner decisions change when partners set statuses. A CPA lead can go from Waiting to Approved or Rejected later.

## Questions

**Why does a country have Sold but Paid is $0.00?** The leads are CPA and still waiting, or the partner rejected them. Look at Waiting and Waiting $.

**Why is CR a dash?** No lead of that row has been approved, rejected or left waiting yet.

**Why do the numbers differ from My leads?** Performance counts by the day the lead came in. My leads filters by the day the lead was sold, or the day it came in if it was not sold.

**Is a rejected lead paid?** Not while it stays rejected.

**Do test leads count?** No.
