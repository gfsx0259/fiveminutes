---
role: admin
page: /leads
title: Leads
---
# Leads

The leads journal lists every lead of your organization: leads in stock, sold leads and expired leads. Use it to find a lead, check who sent it and who bought it, handle the review queue, decide a sold lead on behalf of the partner, and manage leads that wait in stock.

## What you see

Two tabs at the top: **All leads** and **Review**. The Review tab shows a count when something waits there.

**Filters:** **Lead ID** (the short ID like LD-1A2B3, or the full UUID), **Vertical**, **Country**, **Status** (In stock, Sold, Expired) and a date range. The range is the day the lead was sold. For a lead that is not sold yet it is the day the lead arrived. The default is the last 7 days, and you can choose all time. Dates are counted in the time zone you pick in the date picker. **Reset** clears all filters.

**Universal search:** the button opens a panel to add search rules. Pick a field in **Search by**, a **Match** type and a **Value**, then click **Add**. Each rule becomes a chip. Click a chip to remove it.
- Fields: Email, Phone, First name, Last name, Full name, IP, Traffic source, Partner, Affiliate, Client status.
- Match types: **is**, **is not**, **contains**, **starts with**. Not every field has every type. For **is** and **is not** you can enter several values separated by commas or spaces.
- Partner and Affiliate are picked from the lists of your partner and affiliate accounts.
- Rules are combined, so a lead must satisfy all of them.

**Table columns:** Lead ID, Vertical, Country, Traffic source, First name, Last name, Phone, Email, IP, Affiliate, Partner, **Day inject**, **Age**, Status and a row menu. Click a column title to sort on the server.

- **Day inject** shows a lead that was scheduled to be sold into a day order: **Scheduled** with a time, or published or failed. Hover for a hint.
- **Age** appears only for leads in stock. It shows how long the lead has been on the shelf and its colour follows the shelf age zones from **Settings**. The hint says when the lead leaves stock.
- **Status** shows **In stock**, **Sold**, **Expired** or **Test**. Expired means nobody bought the lead in time and it left the stock.

**Row menu:** **View lead**, **Copy lead UUID**, **Copy phone**, **Copy email**, and for sold leads still waiting for a decision **Approve (deposit)** and **Reject…**. In the Review tab the row button is **Create preset**.

If your team role hides contacts, phone and email show **Hidden**.

**Lead details** opens from **View lead**. It has three blocks: **Preset** (vertical, country, traffic source, age, gender, payment model, catalog price), **Lead** (short and long ID, name, phone, email, country, age, gender, IP, vertical, meta) and **Operational** (status, order, affiliate, partner, money, created, updated and sold times). **Copy JSON** copies the lead data. A rejected lead shows the reason.

## How the numbers are counted

For a sold lead the Operational block shows:
- **Partner paid**: the catalog price minus the partner's personal discount.
- **Platform fee**: a percentage of what the partner paid, shown with the percent. It is the affiliate's own fee if set, otherwise the organization default.
- **Affiliate gets** (or **Affiliate received** once paid): partner paid minus platform fee.

The count next to **Review** is the number of leads that are in stock and have no preset. The total under the table counts leads that match the filters.

## How to ...

### Find leads
Use the filters, or open **Universal search** and add rules. The filters are kept in the page address, so you can send someone a link.

### Work the review queue
1. Open **Review**. It lists in-stock leads that match no preset.
2. Click **Create preset** on a row.
3. The vertical, country and traffic source come from the lead. Choose the **Payment model**, **CR, %** and **Base price, USD**.
4. Click **Create preset**. Every Review lead in that vertical gets the preset, and a message tells you how many were stamped.

### Approve or reject for the partner
Open the row menu of a sold lead that has no deposit or rejection yet.
- **Approve (deposit)** asks for confirmation. For a CPA lead it pays the affiliate right away. Do this only when the partner has confirmed the deposit. For a CPL lead the affiliate was already paid when the lead was sold.
- **Reject…** needs a **Reason**. The affiliate sees the reason.
A lead can be decided once.

### Bulk actions
Tick rows, or tick the header box and click **Select all N matching filters**. A bar appears with:
- **Export** to CSV.
- **Cancel inject**: scheduled leads stay in stock and are not sold into the day order.
- **Hide from stock**: in-stock leads become expired, so partners cannot buy them. Scheduled injects are cancelled too. This asks for confirmation.
Bulk actions and export cover at most 2,000 leads at once. Changing a row selection after "select all" drops the all-matching mode.

## Questions

**Where do I see why a lead was rejected?**
Open **View lead**. The reason is shown at the top.

## Rules and limits

- Everyone with a manager account can open the journal and decide sold leads. Bulk actions are for managers only.
- **Create preset** needs the **presets** manager role.
- Creating a preset is written to **Activity** (Marketplace). Approving and rejecting are not listed there; the lead keeps a note with the outcome and the reason.
