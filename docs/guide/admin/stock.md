---
role: admin
page: /warehouse
title: Stock
---
# Stock

Stock is the shelf of leads that no order took. Partners can buy them, and they get cheaper as they age. This page shows what is on the shelf, lets you hide lots from partners, and lets you remove old leads.

## What you see

The menu item is **Stock** in the **Traffic** group.

**Figure cards** at the top:
- **Leads in stock**: unsold leads younger than the shelf horizon, and the number of lots.
- **Shelf value**: what partners would pay today for every visible lead.
- **Leaving within 6 h**: leads that are about to leave stock unsold, with their shelf value. Click the card to filter the table by them.
- **Hidden**: leads in lots you hid. Click to show only hidden lots.
- **Sold from stock**: leads already sold out of these lots.

**Age of the stock**: one row per age zone with the lead count. Click a row to show only lots that have leads of that age.

**Where the stock is**: the same leads grouped **By** Country, Supplier or Vertical. Click a row to filter the lots below.

**Supplier quality**: for each supplier, the share of their leads in stock that are older than the start of the last age zone. A high share means more of their traffic nobody buys.

A card called "Who could buy the leads leaving soon" is a placeholder. It shows no partners yet.

**Lots** table. A lot is one supplier, one country, one vertical and one payment model (CPL or CPA). Columns: **Lot**, **Supplier**, **Leads**, **Ages and prices on the shelf**, **Sold**, **Shelf value**. Hidden lots carry a **Hidden** tag. Search by supplier, country or vertical. The filter menu has **Country**, **Supplier**, **Vertical**, **Payment model**, **Sale** (Visible or Hidden) and **Age**. The age, sale and supplier filters are kept in the page address.

The row menu offers **Hide from partners** or **Show to partners**, **Remove old leads** and **Open supplier** (opens the affiliate's company card).

## How the numbers are counted

- Only leads that are unsold and younger than the shelf horizon are counted. The horizon is 48 hours. Test leads are not counted.
- A lot's base price is the highest base price of the presets that match the lot's leads by country, vertical and traffic source. The zone price is the base price minus the zone discount.
- By default the age zones are: **Live** 0 to 30 minutes, no discount, not for sale from the shelf; **Fresh** 30 minutes to 2 hours, 10% off; **Aged** 2 to 6 hours, 30% off; **Expired** from 6 hours, 70% off. The **Leaving soon** slice is always the last 6 hours before the horizon. Your organization can change zones and discounts in **Settings**.
- **Shelf value** adds up only leads in zones that are for sale, and only in visible lots. Live leads are not in it, because they wait for day orders first.
- **Sold from stock** counts leads sold after they were already older than the live zone. It is a running total, not a period.
- The page loads the stock when you open it. Reload it to get new leads.

## How to …

**Hide lots from partners**
1. Tick one or more lots, or use a row menu.
2. Click **Hide from partners**. Partners can no longer buy leads of that supplier in that country, vertical and model from stock. Use **Show to partners** to bring them back.

**Remove old leads**
1. Tick lots, or use a row menu, and click **Remove old leads**.
2. Enter **Remove leads older than, hours** as a whole number from 1 to the horizon in hours minus 1, or use a quick choice such as **Leaving soon** or **All Expired**.
3. Read the preview: how many leads go away and their shelf value. Click **Remove N leads**.

The preview is an estimate for lots counted in age zones. The message after the removal shows the real number.

**Find the weakest supplier**
Open **Supplier quality**. The supplier at the top has the highest share of old leads.

## Rules and limits

- Any manager can use this page. No manager role is needed.
- Removal cannot be undone. Removed leads are no longer for sale and do not come back. Leads also leave stock on their own at the horizon.
- Removal only touches leads whose traffic source has a preset for that lot's country, vertical and payment model.
- Hiding, showing and removing are not written to **Activity**.
- Money: a partner pays the zone price. A personal partner discount is taken off that price. The platform fee is then cut from what the partner paid, and the rest goes to the affiliate. The zone discount and the partner discount are different things.

## Questions

**Why is Shelf value smaller than Leads in stock times the price?**
Live leads and hidden lots add nothing to it.

**A lot I hid is still in the table. Why?**
Hidden lots stay visible to you with a **Hidden** tag. Only partners no longer see them.

**Why can't I enter 48 hours in the removal dialog?**
The most you can enter is the horizon minus one hour. Leads at the horizon leave on their own.
