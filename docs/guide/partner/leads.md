---
role: partner
page: /leads
title: My leads
---
# My leads

My leads lists every lead you bought, from stock and from your orders. Here you see whether a lead reached your CRM, what your CRM says about it, and here you approve or reject leads.

## What you see

The page says "Leads you purchased, client delivery, and the statuses from your CRM."

Filters:
- **Lead ID**: a short ID like LD-12AB3 or part of the full ID.
- **Vertical** and **Country**.
- **Partner status**: text contained in the status your CRM sent.
- **Deposit**: **Yes** or **No**.
- A period picker with a time zone choice and **All time**. The default is Last 7 days. The period filters by the date you bought the lead.
- **Universal search**: add rules on **Email**, **Phone**, **First name**, **Last name**, **Full name**, **IP** and **Traffic source**. Rules use **is**, **is not**, **contains** or **starts with**, depending on the field.
- **Reset** clears everything.

The table card **My leads** has **Refresh** and a **More** menu with **Export**. Columns: **Lead ID**, **Vertical**, **Country**, **Traffic source**, **First name**, **Last name**, **Phone**, **Email**, **IP**, **Delivery**, **Client status** and **Deposit**.

- **Delivery** is **Delivered** when the lead reached your CRM (or when a CPL lead is charged), **Error** when sending to the CRM failed, or a dash.
- **Client status** is the text your CRM reported, for example Call Back.
- **Deposit** is **Yes** when a deposit is known, **Rejected** when you rejected the lead, **No** when your CRM reported a status without a deposit, or a dash.
- A locked **Hidden** replaces phone and email when you do not have the right to see contacts.

Each row has an eye icon, **View lead**, and a menu: **View lead**, **Copy lead UUID**, **Copy phone**, **Copy email**, **Approve (deposit)**, **Request again** and **Reject…**. Only the actions that fit the lead are shown.

**Lead details** shows three groups. **Offer**: Offer ID, vertical, country, traffic source, age, gender, payment model and catalog price. **Lead**: short and long ID, name, phone, email, country, age, gender, IP, vertical and Meta. **Operational**: delivery, client status, deposit, order, **You paid**, **Discount** when you paid less than the catalog price, and the created, updated and sold times. A rejected lead also shows the reason. **Copy JSON** copies the lead.

## How the numbers are counted

- A lead belongs to the day it was sold to you.
- **You paid** is the price of that lead for you, after your personal discount. The catalog price can be higher.
- Statuses you set feed CR, Approved, Rejected and Waiting on the Dashboard and Reports.

## How to …

**Approve a lead.** Open the row menu, press **Approve (deposit)**. Use it when the client made a deposit. The lead becomes approved. For a CPA lead the affiliate is paid.

**Reject a lead.** Open the row menu, press **Reject…**, write a **Reason** and press **Reject**. The reason is required. The affiliate sees it.

**Take a rejected lead back.** Press **Request again** on a rejected CPA lead and confirm. The lead waits for your decision again. You already paid for it, so nothing is charged twice.

**See the leads of one order.** On **My orders** press the list icon of the order.

**Find a lead.** Type its ID in **Lead ID**, or use **Universal search** by phone or email.

**Export.** Press **More**, then **Export**. You need the right to export CSV.

## Rules and limits

- You need the right **Work with leads** to approve, reject or request again. Without it you only look.
- Phone and email show only with the right **See lead contacts**. Without it the columns say **Hidden** and a search by contacts finds nothing.
- Deciding applies to sold leads that have no decision yet. A lead approved cannot be rejected afterwards.
- **Request again** is for rejected CPA leads only.
- Money: a CPL lead and a CPA lead are both charged when they are sold to you. Approving does not charge you again. Rejecting does not give the money back by itself. Approving a CPA lead is what pays the affiliate.
- If your CRM is connected and can report deposits, a deposit it reports approves the lead by itself. A lead you already rejected is not changed by the CRM. Request it again first.
- A team sees only the leads of its own orders and everything below it.

## Questions

**Why do I see Hidden instead of a phone?** Your role has no right to see lead contacts. Ask the account owner.

**Why is Delivery Error?** Your CRM refused the lead or did not answer, even after a retry a minute later. See the connection log on **Integration**.

**Do I have to set a status on a CPL lead?** No. A CPL lead is charged and paid out when it is sold to you. Statuses matter for CPA leads, because approving one pays the affiliate.

**Why did a lead become approved without me?** Your CRM reported a deposit and the lead was approved automatically.

**Can I change my mind after approving?** No. Approving is final. A rejected lead can be requested again.
