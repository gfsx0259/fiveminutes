---
role: admin
page: /orders
title: Orders
---
# Orders

Orders show what partners have asked the platform to deliver. Use this page to watch day orders fill up, spot the ones that are at risk, open an order for a partner, and pause, resume or finish orders.

## What you see

The page has two views, switched by tabs at the top: **Tree** (opens first) and **Table**.

### Tree view

The tree shows day orders only. Stock orders never appear in it.

- **Today / Tomorrow** switch: picks the service day of the orders. The day is counted in your browser's time zone.
- **Active / All** switch: **Active** shows orders that are in progress. **All** also shows paused and finished orders.
- Five cards on top, counted for the chosen day and status only:
  - **Attention**: under 1 hour to close and fill below 50%.
  - **Watch**: live and under half full, or under 3 hours left and fill below 70%.
  - **On track**: fill at least 70%, or at least 8 hours left, or the call window has not opened yet.
  - **Live now**: orders inside their call-center window right now. The note shows how many are waiting.
  - **Fill**: supplied leads divided by ordered leads for all orders in view, with the order count.
- Click **Attention**, **Watch**, **On track** or **Live now** to show only those orders. Click again to clear. Paused and finished orders have no traffic light.
- Numbered chips show the rotation axes (set in **Settings**). **Expand** and **Collapse** open or close all folders.
- Each folder shows **Filled** (supplied/ordered), **Offers** (how well approved offers cover the open seats; green from 90%, yellow above 50% and below 90%, red at 50% or less) and a fill meter. The folder border takes the worst traffic light of the orders inside.
- Each order card shows its ID (like OR-1A2B3), a state chip (**Live**, **Wait**, **Paused**, **Finished**), a traffic-light chip, the preset, **Fill**, **Window** (opens and closes in the order's time zone) and **Partner**.
- Each card has the buttons that fit its state: **Pause** on a live order, **Resume** on a paused one, **Finish** on any order that is not finished.

**Live** means the day order is inside its call window on its service day. **Wait** means it is scheduled but outside the window.

### Table view

Filters: **Order ID**, **Scope** (Active, Past, All), **Partner**, **Country**, **Payment model**, and under **More filters** also **Vertical**, **Traffic source** and **Type** (Live or Stock). A date range picker sets the day of the order. The default is the last 7 days. You can choose future days or all time. **Reset** clears everything.

Columns: Order ID, Partner, Vertical, Country, Traffic source, Payment model, Type, Date, Supplied, Order cost, Status, and a row menu. The table menu has **Show live columns**, which adds **Live scheduled** (in-stock leads scheduled into the order) and **Next live sale** (time of the next one).

Row menu: **Copy order UUID**, **Edit quantity and hours**, **Pause**, **Resume**, **Finish**.

## How the numbers are counted

- **Supplied** is the number of leads already delivered into the order. The bar compares it with the ordered quantity.
- **Order cost** adds up what the partner paid for the leads already sold into the order, after any partner discount. It shows a dash until a lead is sold. For stock orders it is the sum of per-lead prices, with stock age discounts.
- The status **Stopped: the partner's balance is empty** appears when the order was paused because the partner's balance ran out.

## How to ...

### Open an order for a partner
1. Click **Create**.
2. Pick the **Partner company**.
3. Choose **Vertical**, **Country** and **Traffic source**. Only combinations that exist as an active preset are offered.
4. Set **Quantity**, **Price (per lead)** and, if needed, **Meta**.
5. Under **Schedule** choose **Today**, **Tomorrow** or **Custom**, the **Opens** and **Closes** hours and the time zone.
6. Click **Create order**.

### Pause, resume or finish
Use the buttons on the order card in the tree, or the row menu in the table. A paused order takes no leads. **Resume** works only if the partner account is active, the day is not over and the balance covers the next lead. **Finish** cannot be undone.

## Rules and limits

- Opening an order for a partner needs the **accounts** manager role. Pausing, resuming, finishing and editing work for any manager.
- The price must be a whole number of dollars, at least the preset's base price. The quantity must be at least 1.
- The order day must be today or tomorrow. The order cannot be opened if that day is already over in the chosen time zone. Closing time must be after opening time.
- The partner pays the catalog price minus their personal discount. The platform fee is taken from that amount when the affiliate is paid. The default fee is 10%, unless set differently in **Settings** or for the affiliate.
- The partner's balance must cover the order, and the team budget must fit too. An order opened for a partner whose account is not active starts paused.
- Quantity and hours are edited from the table row menu (**Edit quantity and hours**), day orders only. You cannot lower the quantity below what was already delivered. Raising it needs enough balance. If the new quantity equals what was delivered, the order finishes.
- Pause, resume and finish by a manager are written to **Activity** (Marketplace). Opening and editing an order are not.

## Questions

**Why do I not see an order in the tree?**
The tree shows day orders for Today or Tomorrow only. Stock orders are in the Table. Paused and finished orders need **All**.

**Can I open a stock order for a partner?**
No. The Create form opens day orders only. Partners buy stock from **Buy leads**.
