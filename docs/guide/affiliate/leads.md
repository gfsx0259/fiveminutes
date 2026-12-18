---
role: buyer
page: /leads
title: My leads
---
# My leads

My leads lists every lead you sent, with its status. Open a lead to see its details, what the partner paid and what you get.

## What you see

Filters at the top:

- **Lead ID**: type a short ID like LD-1A2B3 or a full UUID.
- **Vertical** and **Country**: pick one or more.
- **Status**: **In stock**, **Sold**, **Expired**.
- **Universal search**: add rules on e-mail, phone, first name, last name, full name, IP, traffic source or client status. Each rule uses "contains", "is", "is not" or "starts with", depending on the field.
- **Date Range**: quick ranges (**All time**, **Today**, **Yesterday**, **Last 7 days**, **Last 30 days**, **This month**, **Custom range**) and a **Timezone**. Days start and end at midnight in that time zone. The default is Last 7 days and your browser's time zone.
- **Reset** clears the filters.

The table has columns **Lead ID**, **Vertical**, **Country**, **Traffic source**, **First name**, **Last name**, **Phone**, **Email**, **IP**, **Age** and **Status**. Pages hold 100, 200 or 500 leads. The toolbar has a refresh button and an export button.

Lead statuses:

- **New**: accepted, not yet placed. It normally lasts a moment.
- **Sold**: matched to a partner order.
- **In stock**: no partner order took it yet. It waits on the shelf.
- **Expired**: nobody bought it in time and it left the stock.
- **Test**: a test lead. It is stored but never sold.

**Age** is filled only for leads in stock. It shows how long the lead has been waiting, in a colour that changes as it gets older. Hover it to see when the lead leaves stock.

Click the eye icon or the three dots, then **View lead**, to open **Lead details**. It has three blocks:

- **Preset**: vertical, country, traffic source, age, gender, payment model and catalog price. For a sold lead these are the values of the order it was sold into.
- **Lead**: IDs, name, phone, e-mail, country, age, gender, IP, vertical and meta.
- **Operational**: **Status** and, for sold leads, **Delivery**, **Client status** and **Deposit** (the partner's side), then **Sold for** (what the partner paid), **Platform fee** and **You get** (**You received** once it is paid), plus **Created**, **Updated** and **Sold** times.

When a partner rejected a lead, a red box shows "Rejected" and the reason the partner wrote. **Copy JSON** copies the lead.

## How the numbers are counted

- The date filter uses the day of the sale for sold leads and the day the lead came in for the rest. Performance and Dashboard count by the day the lead came in, so a lead can sit in different days there.
- A lead paid by CPL shows **Paid** on the Dashboard. A CPA lead is paid only after the partner confirms the deposit, either by approving the lead or through the partner's CRM.
- **You get** is the price the partner paid minus the platform fee.
- Test leads are marked **Test** and are not counted anywhere.

## How to …

**Find one lead.** Paste its short ID or UUID into **Lead ID**, or add a Universal search rule on e-mail or phone.

**Find out why a lead is not paid.** Open it. If **Deposit** is empty and the order is CPA, the partner has not decided. If it says Rejected, read the reason.

**Export leads.** Set the filters, click the export button. A file leads.csv downloads with Lead ID, Vertical, Country, Traffic source, First name, Last name, Phone, Email, IP, Age and Status.

**Copy a phone or e-mail.** Open the three-dot menu on the row and choose **Copy phone** or **Copy email**. There is also **Copy lead UUID**.

## Rules and limits

- You see only leads you sent. In a team you see the leads of your team and the teams below. A lead sent with no team belongs to the whole account.
- Without the right **See lead contacts**, Phone and Email show **Hidden** and cannot be searched or copied.
- Exporting needs the right **Export CSV**. Each export is written to your team's Activity log.
- You cannot approve or reject leads. Only the partner who bought a lead, or the platform team, decides it.
- A lead stays in stock until a partner order takes it. By default it leaves the stock after 48 hours and becomes Expired. The platform can change that time.
- The partner's name is never shown to you.

## Questions

**Why is my lead In stock?** No partner order matched it, or your offer for it has no room left. It may still be bought later.

**Why is my lead Expired?** Nobody bought it before the stock time ran out. It will not be sold or paid.

**Can I delete a lead?** No. There is no delete button.

**Why do I see Hidden instead of the phone?** Your role has no right to see contacts. Ask the account owner.

**Why did the partner reject my lead?** The reason is in Lead details. A rejected lead is not paid while it stays rejected.
